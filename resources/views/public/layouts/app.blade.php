<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        @yield('title', 'Catálogo') - Refrigeración y Equipamiento Comercial | Mueblería Liz y Congela
    </title>
    
    @php
        $defaultMetaDesc = 'Especialistas en congeladores, refrigeradores comerciales, neveras y equipamiento para tu negocio y hogar. Envíos y atención personalizada desde Mexticacán, Jalisco.';
        $defaultOgImage = Storage::disk('public')->url('branding/MYLlogo.png');
    @endphp
    <meta name="description" content="@yield('meta_description', $defaultMetaDesc)">
    <meta property="og:site_name" content="Mueblería Liz y Congela">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', View::yieldContent('title', 'Catálogo') . ' | Mueblería Liz y Congela')">
    <meta property="og:description" content="@yield('og_description', View::yieldContent('meta_description', $defaultMetaDesc))">
    <meta property="og:image" content="@yield('og_image', $defaultOgImage)">
    <meta property="og:url" content="@yield('og_url', url()->full())">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', View::yieldContent('title', 'Catálogo') . ' | Mueblería Liz y Congela')">
    <meta name="twitter:description" content="@yield('og_description', View::yieldContent('meta_description', $defaultMetaDesc))">
    <meta name="twitter:image" content="@yield('og_image', $defaultOgImage)">
    
    <link
        rel="icon"
        type="image/jpeg"
        href="{{ Storage::disk('public')->url('branding/MYLlogo.png') }}"
    >
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/public.css') }}?v={{ @filemtime(public_path('css/public.css')) ?: '1' }}">
</head>
<body>
    <header class="site-header" id="siteHeader">
        <div class="container header-inner">
            <a
                href="{{ route('public.home') }}"
                class="brand brand-with-logo"
                aria-label="Mueblería Liz y Congela - Inicio"
            >
                <span class="brand-logo-box">
                    <img class="brand-logo"
                        src="{{ Storage::disk('public')->url('branding/MYLlogo.png') }}"
                        alt="Logo de Mueblería Liz y Congela"
                    >
                </span>

                <span class="brand-text">
                    <strong>Mueblería Liz y Congela ❄</strong>
                    <small>Refrigeración Comercial y Muebles</small>
                </span>
            </a>

            <div class="header-actions-mobile">
                <button type="button"
                        class="mobile-menu-toggle"
                        id="mobileMenuToggle"
                        aria-expanded="false"
                        aria-controls="navWrapper"
                        aria-label="Abrir menú de navegación">
                    <span class="hamburger-bar"></span>
                    <span class="hamburger-bar"></span>
                    <span class="hamburger-bar"></span>
                </button>
            </div>

            <div class="nav-wrapper" id="navWrapper">
                <nav class="main-nav" id="mainNav">
                    <a href="{{ route('public.home') }}"
                       class="{{ request()->routeIs('public.home') ? 'active' : '' }}">
                        <span>Inicio</span>
                    </a>

                    <a href="{{ route('public.catalog') }}"
                       class="{{ request()->routeIs('public.catalog') || request()->routeIs('public.product.show') ? 'active' : '' }}">
                        <span>Catálogo</span>
                    </a>

                    <a href="#contacto">
                        <span>Contacto</span>
                    </a>
                </nav>

                <a href="https://wa.me/{{ $siteSettings['whatsapp_number'] ?? '5213780000000' }}"
                   target="_blank"
                   class="whatsapp-button desktop-whatsapp-btn"
                   rel="noopener noreferrer">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="22" height="22">
                        <path fill="#ffffff" d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/>
                    </svg>
                    <span>Cotizar por WhatsApp</span>
                </a>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer id="contacto" class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a
                        href="{{ route('public.home') }}"
                        class="brand brand-with-logo"
                        aria-label="Mueblería Liz y Congela - Inicio"
                    >
                        <span class="brand-logo-box">
                            <img class="brand-logo"
                                src="{{ Storage::disk('public')->url('branding/MYLlogo.png') }}"
                                alt="Logo de Mueblería Liz y Congela"
                                loading="lazy"
                                decoding="async"
                            >
                        </span>

                        <span class="brand-text">
                            <strong>Mueblería Liz y Congela ❄</strong>
                            <small>Soluciones en Congelación y Equipamiento Comercial</small>
                        </span>
                    </a>

                    <p>
                        {{ $siteSettings['footer_desc'] ?? 'Con más de 10 años de experiencia, brindamos soluciones de calidad en congeladores, refrigeración comercial y mobiliario. Orgullosamente desde Mexticacán, Jalisco, "El Pueblo de los Paleteros".' }}
                    </p>

                    <p>
                        <strong>
                            {{ $siteSettings['footer_slogan'] ?? 'Equipa tu negocio con la mejor tecnología en frío.' }}
                        </strong>
                    </p>
                </div>

                <div>
                    <h3>Contacto y Atención</h3>

                    <ul>
                        <li>Directo: {{ $siteSettings['contact_phone'] ?? '+52 000 000 0000' }}</li>
                        <li>Correo: {{ $siteSettings['contact_email'] ?? 'contacto@lizzycongela.com' }}</li>
                        <li>Ubicación: {{ $siteSettings['contact_address'] ?? 'Mexticacán, Jalisco, México' }}</li>
                    </ul>
                </div>

                <div>
                    <h3>Horario de Atención</h3>

                    <ul>
                        <li>Lunes a viernes: {{ $siteSettings['schedule_weekdays'] ?? '9:00 AM - 6:00 PM' }}</li>
                        <li>Sábado: {{ $siteSettings['schedule_saturday'] ?? '9:00 AM - 2:00 PM' }}</li>
                        <li>Domingo: {{ $siteSettings['schedule_sunday'] ?? 'Cerrado' }}</li>
                    </ul>
                </div>
            </div>    

            <div class="footer-bottom">
                <span>
                    © {{ date('Y') }} Mueblería Liz y Congela. Todos los derechos reservados.
                </span>

                <span>
                    ❄ Especialistas en Refrigeración Comercial y Congeladores
                </span>
            </div>
        </div>
    </footer>

    <!-- Barra flotante de Lista Compartible -->
    <div id="shareListBar" class="share-list-floating is-hidden" role="region" aria-label="Lista de productos para compartir">
        <div class="share-list-floating-inner">
            <div class="share-list-header">
                <div class="share-list-info">
                    <span class="share-list-badge" id="shareListCount">0</span>
                    <span class="share-list-label" id="shareListLabel">productos listos para compartir</span>
                </div>
                <button type="button" id="shareListClearBtn" class="share-list-btn share-list-btn--clear" title="Vaciar lista" aria-label="Vaciar lista">
                    ✕
                </button>
            </div>
            <div class="share-list-actions">
                <button type="button" id="shareListWhatsappBtn" class="share-list-btn share-list-btn--whatsapp" aria-label="Enviar lista por WhatsApp">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="15" height="15" aria-hidden="true">
                        <path fill="currentColor" d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/>
                    </svg>
                    <span>WhatsApp</span>
                </button>
                <button type="button" id="shareListCopyBtn" class="share-list-btn share-list-btn--copy" aria-label="Compartir enlace de la lista">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="18" cy="5" r="3"></circle>
                        <circle cx="6" cy="12" r="3"></circle>
                        <circle cx="18" cy="19" r="3"></circle>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                    </svg>
                    <span>Compartir</span>
                </button>
                <a href="{{ route('public.catalog') }}" id="shareListViewLink" class="share-list-btn share-list-btn--view">
                    Ver selección
                </a>
            </div>
        </div>
    </div>

    <script>
        window.CongelaShare = (() => {
            const STORAGE_KEY = 'congela_share_list_v1';
            const CATALOG_BASE_URL = @json(route('public.catalog'));

            const getList = () => {
                try {
                    const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                    return Array.isArray(parsed) ? parsed : [];
                } catch {
                    return [];
                }
            };

            const saveList = (items) => {
                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(items.slice(0, 30)));
                } catch {}
            };

            const buildListUrl = (items) => {
                const ids = items.map(i => i.id).filter(Boolean);
                return ids.length ? `${CATALOG_BASE_URL}?items=${ids.join(',')}` : CATALOG_BASE_URL;
            };

            const flashButtonFeedback = (buttonEl, successLabel) => {
                if (!buttonEl) return;
                if (!buttonEl.dataset.originalHtml) {
                    buttonEl.dataset.originalHtml = buttonEl.innerHTML;
                }
                buttonEl.textContent = successLabel;
                buttonEl.classList.add('is-copied');
                clearTimeout(buttonEl._flashTimer);
                buttonEl._flashTimer = setTimeout(() => {
                    buttonEl.innerHTML = buttonEl.dataset.originalHtml;
                    buttonEl.classList.remove('is-copied');
                }, 2000);
            };

            const copyText = async (text, buttonEl = null, successLabel = '¡Copiado! ✓') => {
                let copied = false;
                if (navigator.clipboard && window.isSecureContext) {
                    try {
                        await navigator.clipboard.writeText(text);
                        copied = true;
                    } catch {}
                }
                if (!copied) {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try {
                        copied = document.execCommand('copy');
                    } catch {}
                    document.body.removeChild(ta);
                }
                if (copied && buttonEl) {
                    flashButtonFeedback(buttonEl, successLabel);
                }
                return copied;
            };

            const shareWhatsApp = (message) => {
                const url = `https://wa.me/?text=${encodeURIComponent(message)}`;
                window.open(url, '_blank', 'noopener,noreferrer');
            };

            const nativeShare = async ({ title, text, url }) => {
                if (!navigator.share) return false;
                try {
                    await navigator.share({ title, text, url });
                    return true;
                } catch {
                    return false;
                }
            };

            const syncUI = () => {
                const items = getList();
                const ids = new Set(items.map(i => String(i.id)));

                document.querySelectorAll('.js-toggle-share-item').forEach((btn) => {
                    const inList = ids.has(String(btn.dataset.itemId));
                    btn.classList.toggle('is-in-list', inList);
                    const labelEl = btn.querySelector('.js-share-list-label');
                    if (labelEl) {
                        labelEl.textContent = inList ? 'En lista ✓' : '+ Lista';
                    }
                });

                const bar = document.getElementById('shareListBar');
                const countEl = document.getElementById('shareListCount');
                const labelEl = document.getElementById('shareListLabel');
                const viewLink = document.getElementById('shareListViewLink');
                if (bar && countEl && viewLink) {
                    countEl.textContent = String(items.length);
                    if (labelEl) {
                        labelEl.textContent = items.length === 1
                            ? 'producto listo para compartir'
                            : 'productos listos para compartir';
                    }
                    viewLink.href = buildListUrl(items);
                    bar.classList.toggle('is-hidden', items.length === 0);
                    document.body.classList.toggle('has-share-list', items.length > 0);
                }
            };

            const toggleItem = (item) => {
                if (!item || !item.id) return;
                const items = getList();
                const idx = items.findIndex(i => String(i.id) === String(item.id));
                if (idx >= 0) {
                    items.splice(idx, 1);
                } else {
                    items.push({ id: String(item.id), name: item.name || 'Producto', url: item.url || window.location.href });
                }
                saveList(items);
                syncUI();
            };

            const shareListWhatsApp = () => {
                const items = getList();
                if (!items.length) return;
                const listUrl = buildListUrl(items);
                const lines = [
                    'Te comparto esta selección de productos en *Mueblería Liz y Congela*:',
                    '',
                    ...items.map((item, idx) => `${idx + 1}. ${item.name}\n   ${item.url}`),
                    '',
                    `Ver todos juntos aquí:\n${listUrl}`,
                ];
                shareWhatsApp(lines.join('\n'));
            };

            const copyListUrl = async (buttonEl) => {
                const items = getList();
                if (!items.length) return;
                const url = buildListUrl(items);
                if (navigator.share) {
                    const shared = await nativeShare({
                        title: 'Selección de productos | Mueblería Liz y Congela',
                        text: `Mira esta selección de ${items.length} producto(s) en Mueblería Liz y Congela`,
                        url,
                    });
                    if (shared) return;
                }
                copyText(url, buttonEl, '¡Enlace copiado! ✓');
            };

            const clearList = () => {
                saveList([]);
                syncUI();
            };

            return {
                copyText,
                shareWhatsApp,
                nativeShare,
                toggleItem,
                shareListWhatsApp,
                copyListUrl,
                clearList,
                syncUI,
            };
        })();

        document.addEventListener('DOMContentLoaded', () => {
            const mobileMenuToggle = document.getElementById('mobileMenuToggle');
            const navWrapper = document.getElementById('navWrapper');
            const siteHeader = document.getElementById('siteHeader');

            if (mobileMenuToggle && navWrapper) {
                mobileMenuToggle.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = navWrapper.classList.toggle('is-open');
                    siteHeader.classList.toggle('menu-open', isOpen);
                    mobileMenuToggle.classList.toggle('is-active', isOpen);
                    mobileMenuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                });

                document.addEventListener('click', (e) => {
                    if (navWrapper.classList.contains('is-open') && !siteHeader.contains(e.target)) {
                        navWrapper.classList.remove('is-open');
                        siteHeader.classList.remove('menu-open');
                        mobileMenuToggle.classList.remove('is-active');
                        mobileMenuToggle.setAttribute('aria-expanded', 'false');
                    }
                });

                navWrapper.querySelectorAll('a').forEach(link => {
                    link.addEventListener('click', () => {
                        navWrapper.classList.remove('is-open');
                        siteHeader.classList.remove('menu-open');
                        mobileMenuToggle.classList.remove('is-active');
                        mobileMenuToggle.setAttribute('aria-expanded', 'false');
                    });
                });
            }

            // Inicializar botones globales de compartir y lista
            document.addEventListener('click', (e) => {
                const copyBtn = e.target.closest('.js-copy-link');
                if (copyBtn) {
                    e.preventDefault();
                    window.CongelaShare.copyText(copyBtn.dataset.url || window.location.href, copyBtn);
                    return;
                }

                const waBtn = e.target.closest('.js-share-whatsapp');
                if (waBtn) {
                    e.preventDefault();
                    const text = waBtn.dataset.message || `Mira esto en Mueblería Liz y Congela: ${waBtn.dataset.url || window.location.href}`;
                    window.CongelaShare.shareWhatsApp(text);
                    return;
                }

                const nativeBtn = e.target.closest('.js-native-share');
                if (nativeBtn) {
                    e.preventDefault();
                    window.CongelaShare.nativeShare({
                        title: nativeBtn.dataset.title || document.title,
                        text: nativeBtn.dataset.text || '',
                        url: nativeBtn.dataset.url || window.location.href,
                    });
                    return;
                }

                const listBtn = e.target.closest('.js-toggle-share-item');
                if (listBtn) {
                    e.preventDefault();
                    window.CongelaShare.toggleItem({
                        id: listBtn.dataset.itemId,
                        name: listBtn.dataset.itemName,
                        url: listBtn.dataset.itemUrl,
                    });
                }
            });

            if (navigator.share) {
                document.querySelectorAll('.js-native-share').forEach((el) => {
                    el.classList.remove('is-hidden');
                });
            }

            document.getElementById('shareListWhatsappBtn')?.addEventListener('click', () => window.CongelaShare.shareListWhatsApp());
            document.getElementById('shareListCopyBtn')?.addEventListener('click', (e) => window.CongelaShare.copyListUrl(e.currentTarget));
            document.getElementById('shareListClearBtn')?.addEventListener('click', () => window.CongelaShare.clearList());

            window.CongelaShare.syncUI();
        });
    </script>

    @stack('scripts')
</body>
</html>