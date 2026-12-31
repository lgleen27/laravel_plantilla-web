<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HomeCategoryCard extends Model
{
    use HasFactory;

    public const COLOR_OPTIONS = [
        'sky' => 'Azul Cielo (Gradiente)',
        'emerald' => 'Verde Esmeralda (Gradiente)',
        'orange' => 'Naranja (Gradiente)',
        'purple' => 'Púrpura / Violeta (Gradiente)',
        'rose' => 'Rosa / Carmín (Gradiente)',
        'navy' => 'Azul Marino / Profundo (Gradiente)',
        'teal' => 'Turquesa (Gradiente)',
        'amber' => 'Ámbar / Dorado (Gradiente)',
        'custom' => 'Color Personalizado (Hex o Gradiente CSS)',
    ];

    public const LEGACY_DEFAULT_IMAGES = [
        'categories/destacada.png',
        'categories/secundaria-1.png',
        'categories/secundaria-2.png',
        'categories/secundaria-3.png',
    ];

    protected $fillable = [
        'tag',
        'title',
        'color',
        'custom_color',
        'category_id',
        'custom_url',
        'image_path',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (HomeCategoryCard $card): void {
            if ($card->sort_order === null || $card->sort_order === 0) {
                $card->sort_order = ((int) static::max('sort_order')) + 1;
            }
        });

        static::saved(function (): void {
            static::clearPublicCache();
        });

        static::deleted(function (): void {
            static::recompactSortOrders();
            static::clearPublicCache();
        });
    }

    public static function clearPublicCache(): void
    {
        Cache::forget('public_home_cards');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Recompacta consecutivamente (1, 2, 3...) el orden de las tarjetas.
     */
    public static function recompactSortOrders(): void
    {
        $cards = static::ordered()->get(['id', 'sort_order']);
        $expectedOrder = 1;

        foreach ($cards as $card) {
            if ((int) $card->sort_order !== $expectedOrder) {
                DB::table('home_category_cards')
                    ->where('id', $card->id)
                    ->update(['sort_order' => $expectedOrder]);
            }
            $expectedOrder++;
        }
    }

    /**
     * Resuelve la URL de destino (URL personalizada o filtro por categoría).
     */
    public function resolveLink(): string
    {
        if (filled($this->custom_url)) {
            return $this->custom_url;
        }

        if ($this->category_id) {
            return route('public.catalog', ['category' => $this->category_id]);
        }

        return route('public.catalog');
    }

    /**
     * Resuelve la URL pública de la imagen de la tarjeta.
     */
    public function resolveImageUrl(): ?string
    {
        if (filled($this->image_path) && Storage::disk('public')->exists($this->image_path)) {
            return Storage::disk('public')->url($this->image_path);
        }

        return null;
    }

    public ?bool $wideImageCached = null;

    /** @var array{url: ?string, is_fallback: bool, is_wide: bool}|null */
    public ?array $publicImageCached = null;

    /**
     * Resuelve la imagen para la vista pública (propia, o miniatura de un producto de su categoría).
     *
     * @return array{url: ?string, is_fallback: bool, is_wide: bool}
     */
    public function resolvePublicImage(): array
    {
        if ($this->publicImageCached !== null) {
            return $this->publicImageCached;
        }

        $ownUrl = $this->resolveImageUrl();
        if ($ownUrl !== null) {
            return $this->publicImageCached = [
                'url' => $ownUrl,
                'is_fallback' => false,
                'is_wide' => $this->isWideImage(),
            ];
        }

        if ($this->category_id) {
            $product = Product::where('status', '!=', 'draft')
                ->where('is_quotable', true)
                ->whereHas('categories', function ($q): void {
                    $q->where('categories.id', $this->category_id);
                })
                ->where(function ($q): void {
                    $q->whereHas('variants.media', function ($mq): void {
                        $mq->where('collection', 'gallery');
                    })->orWhereHas('media', function ($mq): void {
                        $mq->where('collection', 'gallery');
                    });
                })
                ->with([
                    'media' => function ($mq): void {
                        $mq->where('collection', 'gallery')->orderBy('sort_order')->orderBy('id');
                    },
                    'variants' => function ($vq): void {
                        $vq->where('status', 'active')
                            ->orderBy('sort_order')
                            ->with([
                                'media' => function ($mq): void {
                                    $mq->where('collection', 'gallery')->orderBy('sort_order')->orderBy('id');
                                },
                            ]);
                    },
                ])
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            if ($product) {
                $media = $product->variants
                    ->flatMap(fn ($v) => $v->media)
                    ->first() ?? $product->media->first();

                if ($media && Storage::disk($media->disk)->exists($media->path)) {
                    return $this->publicImageCached = [
                        'url' => Storage::disk($media->disk)->url($media->path),
                        'is_fallback' => true,
                        'is_wide' => false,
                    ];
                }
            }
        }

        return $this->publicImageCached = [
            'url' => null,
            'is_fallback' => false,
            'is_wide' => false,
        ];
    }

    /**
     * Determina si la imagen es horizontal/ancha para darle mayor amplitud visual en la tarjeta.
     */
    public function isWideImage(): bool
    {
        if ($this->wideImageCached !== null) {
            return $this->wideImageCached;
        }

        if (blank($this->image_path) || ! Storage::disk('public')->exists($this->image_path)) {
            return $this->wideImageCached = false;
        }

        $dimensions = @getimagesize(Storage::disk('public')->path($this->image_path));
        if (! is_array($dimensions) || empty($dimensions[0]) || empty($dimensions[1])) {
            return $this->wideImageCached = false;
        }

        return $this->wideImageCached = ($dimensions[0] / $dimensions[1]) >= 1.35;
    }

    /**
     * Determina la clase CSS de fondo de la tarjeta.
     */
    public function resolveColorClass(): string
    {
        if ($this->color === 'custom' && filled($this->custom_color)) {
            return '';
        }

        $preset = is_string($this->color) && array_key_exists($this->color, self::COLOR_OPTIONS) && $this->color !== 'custom'
            ? $this->color
            : 'sky';

        return 'bento-gradient-' . $preset;
    }

    /**
     * Determina el estilo inline si usa color personalizado.
     */
    public function resolveCustomStyle(): string
    {
        if ($this->color === 'custom' && filled($this->custom_color)) {
            return 'background: ' . $this->custom_color . ';';
        }

        return '';
    }
}
