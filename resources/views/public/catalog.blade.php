@extends('public.layouts.app')

@php
    $catalogTitle = 'Catálogo de Refrigeración y Productos';
    $catalogDesc = 'Explora congeladores, refrigeradores comerciales, neveras y mobiliario en Mueblería Liz y Congela.';
    $shareListTitle = 'nuestro catálogo completo';

    if (!empty($isSharedList)) {
        $catalogTitle = 'Selección compartida de productos';
        $catalogDesc = 'Revisa esta selección especial de productos en Mueblería Liz y Congela.';
        $shareListTitle = 'esta selección de productos';
    } elseif (!empty($activeCategory) && request('search')) {
        $catalogTitle = $activeCategory->name . ' — "' . request('search') . '"';
        $catalogDesc = 'Productos de ' . $activeCategory->name . ' relacionados con "' . request('search') . '" en Mueblería Liz y Congela.';
        $shareListTitle = $activeCategory->name . ' (' . request('search') . ')';
    } elseif (!empty($activeCategory)) {
        $catalogTitle = $activeCategory->name . ' — Catálogo';
        $catalogDesc = 'Explora nuestra línea de ' . $activeCategory->name . ' en Mueblería Liz y Congela.';
        $shareListTitle = 'la categoría ' . $activeCategory->name;
    } elseif (request('search')) {
        $catalogTitle = 'Búsqueda: ' . request('search');
        $catalogDesc = 'Resultados para "' . request('search') . '" en Mueblería Liz y Congela.';
        $shareListTitle = 'estos resultados de "' . request('search') . '"';
    }

    $currentCatalogUrl = url()->full();
    $catalogShareMessage = "Te comparto {$shareListTitle} en *Mueblería Liz y Congela*:\n{$currentCatalogUrl}";
@endphp

@section('title', $catalogTitle)
@section('meta_description', $catalogDesc)
@section('og_title', $catalogTitle . ' | Mueblería Liz y Congela')
@section('og_description', $catalogDesc)

@section('content')
    <section class="page-banner">
        <div class="container">
            <h1>Catálogo de Productos ❄</h1>

            <p>
                Encuentra congeladores, refrigeradores comerciales, neveras y mobiliario 
                para equipar tu negocio con la máxima eficiencia.
            </p>
        </div>
    </section>

    <section class="section section-soft">
        <div class="container">
            <div class="filter-box">
                <form action="{{ route('public.catalog') }}"
                      method="GET"
                      class="filter-form">

                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Buscar producto o modelo..."
                           class="form-control">

                    <select name="category" class="form-control">
                        <option value="">Todas las categorías</option>

                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                {{ request('category') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" class="filter-button">
                        Buscar
                    </button>

                    @if(request('search') || request('category') || !empty($isSharedList))
                        <a href="{{ route('public.catalog') }}"
                           class="clear-button">
                            Limpiar
                        </a>
                    @endif
                </form>
            </div>

            @if(!empty($isSharedList))
                <div class="shared-list-banner">
                    <div>
                        <strong>Selección compartida</strong>
                        <span>Estás viendo una lista personalizada de {{ $products->total() }} producto(s).</span>
                    </div>
                    <a href="{{ route('public.catalog') }}" class="clear-button">Ver todo el catálogo</a>
                </div>
            @endif

            @if($products->count())
                <div class="catalog-results-bar">
                    <p class="results-count">
                        Mostrando <strong>{{ $products->total() }}</strong> productos disponibles
                    </p>

                    <div class="catalog-share-bar">
                        <button
                            type="button"
                            class="share-btn share-btn--whatsapp js-share-whatsapp"
                            data-message="{{ $catalogShareMessage }}"
                        >
                            <span>Enviar lista por WhatsApp</span>
                        </button>

                        <button
                            type="button"
                            class="share-btn share-btn--copy js-copy-link"
                            data-url="{{ $currentCatalogUrl }}"
                        >
                            <span>Copiar enlace</span>
                        </button>

                        <button
                            type="button"
                            class="share-btn share-btn--native js-native-share is-hidden"
                            data-title="{{ $catalogTitle }}"
                            data-text="Mira {{ $shareListTitle }} en Mueblería Liz y Congela"
                            data-url="{{ $currentCatalogUrl }}"
                        >
                            <span>Compartir</span>
                        </button>
                    </div>
                </div>

                <div class="product-grid">
                    @foreach($products as $variant)
                        @php
                            $product = $variant->product;
                            if (!$product) continue;

                            // Foto de la variante (o fallback a fotos del producto/otra variante)
                            $variantImage = $variant->media?->first();
                            if (!$variantImage && !empty($product->variants)) {
                                $fallbackVariant = $product->variants->first(fn ($v) => !empty($v->media) && $v->media->isNotEmpty());
                                $variantImage = $fallbackVariant?->media?->first();
                            }
                            if (!$variantImage && !empty($product->media)) {
                                $variantImage = $product->media?->first();
                            }

                            $imageUrl = $variantImage
                                ? \Storage::disk($variantImage->disk)->url($variantImage->path)
                                : 'https://via.placeholder.com/600x450/e0f2fe/0369a1?text=Sin+Imagen';

                            $price = $variant->price ?? $product->price;
                            $hasPrice = $price !== null && $price > 0;
                            $isAvailable = $variant->isAvailable() && $product->status === 'active';

                            // Título limpio y descriptivo
                            $variantName = trim($variant->name ?? '');
                            $isUniqueVariant = blank($variantName)
                                || in_array(mb_strtolower($variantName), ['única', 'unica', 'estándar', 'estandar', 'default'])
                                || (($product->variants?->count() ?? 0) <= 1);

                            $displayName = $isUniqueVariant
                                ? $product->name
                                : (str_contains(mb_strtolower($product->name), mb_strtolower($variantName))
                                    ? $product->name
                                    : "{$product->name} - {$variantName}");

                            $displaySku = $variant->sku ?: $product->sku;
                        @endphp

                        @php
                            $productShareUrl = route('public.product.show', ['product' => $product->slug, 'variant' => $variant->id]);
                            $productShareMsg = "Mira este producto en *Mueblería Liz y Congela*:\n*{$displayName}*\n{$productShareUrl}";
                        @endphp

                        <article class="product-card">
                            <a href="{{ $productShareUrl }}">
                                <div class="product-image">
                                    <img src="{{ $imageUrl }}" alt="{{ $displayName }}" loading="lazy" decoding="async">

                                    @if($product->is_featured)
                                        <span class="product-badge">❄ Destacado</span>
                                    @endif

                                    @if(!$isAvailable)
                                        <span class="product-badge badge-danger">Agotado</span>
                                    @endif
                                </div>

                                <div class="product-body">
                                    <p class="product-category">
                                        {{ $product->primaryCategory?->name ?? 'Refrigeración' }}
                                    </p>

                                    <h2 class="product-title">
                                        {{ $displayName }}
                                    </h2>

                                    <p class="product-description">
                                        {{ $product->short_description ?: \Illuminate\Support\Str::limit(strip_tags($product->description), 90, '...') }}
                                    </p>

                                    <div class="product-footer">
                                        <div>
                                            <span class="price-label">
                                                {{ $hasPrice ? 'Precio' : 'Disponibilidad' }}
                                            </span>

                                            @if($hasPrice)
                                                <span class="price">
                                                    ${{ number_format($price, 2) }}
                                                </span>
                                            @else
                                                <span class="quote-price">Cotizar</span>
                                            @endif
                                        </div>

                                        <div>
                                            <span class="status-label">Estado</span>

                                            <span class="status {{ $isAvailable ? 'available' : 'unavailable' }}">
                                                {{ $isAvailable ? '✓ Disponible' : '✕ Agotado' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </a>

                            <div class="product-card-share-row">
                                <button
                                    type="button"
                                    class="card-share-btn card-share-btn--wa js-share-whatsapp"
                                    data-message="{{ $productShareMsg }}"
                                    title="Enviar este producto por WhatsApp"
                                >
                                    WhatsApp
                                </button>
                                <button
                                    type="button"
                                    class="card-share-btn js-copy-link"
                                    data-url="{{ $productShareUrl }}"
                                    title="Copiar enlace del producto"
                                >
                                    Copiar link
                                </button>
                                <button
                                    type="button"
                                    class="card-share-btn card-share-btn--list js-toggle-share-item"
                                    data-item-id="{{ $variant->id }}"
                                    data-item-name="{{ $displayName }}"
                                    data-item-url="{{ $productShareUrl }}"
                                    title="Agregar a lista para compartir varios productos"
                                >
                                    <span class="js-share-list-label">+ Lista</span>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($products->hasPages())
                    @php
                        $current = $products->currentPage();
                        $last = $products->lastPage();
                        $delta = 2; // Rango de páginas a mostrar a los lados de la actual
                        $left = $current - $delta;
                        $right = $current + $delta + 1;
                        $range = [];
                        $pagesWithDots = [];
                        $prev = null;

                        for ($i = 1; $i <= $last; $i++) {
                            if ($i == 1 || $i == $last || ($i >= $left && $i < $right)) {
                                $range[] = $i;
                            }
                        }

                        foreach ($range as $i) {
                            if ($prev) {
                                if ($i - $prev === 2) {
                                    $pagesWithDots[] = $prev + 1;
                                } elseif ($i - $prev !== 1) {
                                    $pagesWithDots[] = '...';
                                }
                            }
                            $pagesWithDots[] = $i;
                            $prev = $i;
                        }
                    @endphp

                    <div class="pagination">
                        @if(!$products->onFirstPage())
                            <a href="{{ $products->previousPageUrl() }}" class="pagination-prev" rel="prev">
                                ← Anterior
                            </a>
                        @endif

                        @foreach($pagesWithDots as $page)
                            @if($page === '...')
                                <span class="pagination-dots">...</span>
                            @elseif($page == $current)
                                <span class="active">{{ $page }}</span>
                            @else
                                <a href="{{ $products->url($page) }}">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if($products->hasMorePages())
                            <a href="{{ $products->nextPageUrl() }}" class="pagination-next" rel="next">
                                Siguiente →
                            </a>
                        @endif
                    </div>
                @endif
                @if(!empty($isSharedList) || request('category') || request('search'))
                    <div class="catalog-more-box">
                        <div>
                            <h3>{{ !empty($isSharedList) ? '¿Buscas más opciones?' : 'Explora todo nuestro catálogo' }}</h3>
                            <p>
                                {{ !empty($isSharedList)
                                    ? 'Esta es una selección personalizada. Descubre todos nuestros congeladores, refrigeradores y muebles disponibles.'
                                    : '¿No encontraste exactamente lo que buscabas? Mira todos los artículos disponibles en la tienda.' }}
                            </p>
                        </div>
                        <a href="{{ route('public.catalog') }}" class="primary-button">
                            Ver más artículos →
                        </a>
                    </div>
                @endif
            @else
                <div class="section-heading" style="padding: 40px 0;">
                    <h2>No encontramos resultados ❄</h2>
                    <p>
                        Intenta con otro término de búsqueda o selecciona una categoría diferente.
                    </p>

                    <br>

                    <a href="{{ route('public.catalog') }}" class="primary-button">
                        Ver todos los productos
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection