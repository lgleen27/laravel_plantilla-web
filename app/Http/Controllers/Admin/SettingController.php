<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public const ALLOWED_KEYS = [
        'whatsapp_number',
        'contact_phone',
        'contact_email',
        'contact_address',
        'schedule_weekdays',
        'schedule_saturday',
        'schedule_sunday',
        'catalog_only_with_images',
        'google_maps_iframe',
        'hero_badge',
        'hero_title',
        'hero_highlight',
        'hero_description',
        'bento_section_title',
        'bento_section_subtitle',
        'footer_desc',
        'footer_slogan',
        'cta_title',
        'cta_description',
    ];

    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'schedule_weekdays' => ['nullable', 'string', 'max:120'],
            'schedule_saturday' => ['nullable', 'string', 'max:120'],
            'schedule_sunday' => ['nullable', 'string', 'max:120'],
            'catalog_only_with_images' => ['nullable', 'in:0,1'],
            'google_maps_iframe' => ['nullable', 'string', 'max:2000'],
            'hero_badge' => ['nullable', 'string', 'max:255'],
            'hero_title' => ['nullable', 'string', 'max:255'],
            'hero_highlight' => ['nullable', 'string', 'max:255'],
            'hero_description' => ['nullable', 'string', 'max:1000'],
            'bento_section_title' => ['nullable', 'string', 'max:255'],
            'bento_section_subtitle' => ['nullable', 'string', 'max:1000'],
            'footer_desc' => ['nullable', 'string', 'max:1000'],
            'footer_slogan' => ['nullable', 'string', 'max:255'],
            'cta_title' => ['nullable', 'string', 'max:255'],
            'cta_description' => ['nullable', 'string', 'max:1000'],
        ]);

        if (array_key_exists('whatsapp_number', $validated) && filled($validated['whatsapp_number'])) {
            $validated['whatsapp_number'] = preg_replace('/\D+/', '', $validated['whatsapp_number']);
        }

        if (array_key_exists('google_maps_iframe', $validated)) {
            $sanitizedIframe = $this->sanitizeGoogleMapsIframe($validated['google_maps_iframe']);
            if (filled($validated['google_maps_iframe']) && $sanitizedIframe === null) {
                return back()
                    ->withInput()
                    ->withErrors(['google_maps_iframe' => 'El iframe debe corresponder a una URL válida de Google Maps (https://www.google.com/maps/embed...).']);
            }
            $validated['google_maps_iframe'] = $sanitizedIframe;
        }

        foreach ($validated as $key => $value) {
            if (! in_array($key, self::ALLOWED_KEYS, true)) {
                continue;
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        Product::clearPublicCache();

        return back()->with('success', 'Configuración del sitio actualizada correctamente.');
    }

    /**
     * Extrae únicamente una URL HTTPS válida de Google Maps y reconstruye un iframe seguro.
     */
    protected function sanitizeGoogleMapsIframe(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        $src = null;
        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $raw, $matches)) {
            $src = trim($matches[1]);
        } elseif (filter_var($raw, FILTER_VALIDATE_URL)) {
            $src = $raw;
        }

        if (! $src || ! filter_var($src, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($src);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        $allowedHosts = ['www.google.com', 'maps.google.com', 'www.google.com.mx'];
        if ($scheme !== 'https' || ! in_array($host, $allowedHosts, true) || ! str_starts_with($path, '/maps')) {
            return null;
        }

        return '<iframe src="' . e($src) . '" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
    }
}
