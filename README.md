# Mueblería Liz y Congela — Catálogo Web y Panel Administrativo

Sitio web público de catálogo por cotización vía WhatsApp y panel administrativo para **Mueblería Liz y Congela** (refrigeración comercial, congeladores y muebles para el hogar).

---

## Stack Técnico

- **PHP:** `>= 8.5` (requerido en `composer.json` y Docker `php:8.5-fpm`)
- **Framework:** Laravel `^13.0` (`13.50.0`)
- **Base de datos:** MySQL / MariaDB (en pruebas automatizadas: SQLite `:memory:`)
- **Autenticación y roles:** Laravel Breeze + Spatie Laravel Permission (`^8.0`)
- **Frontend:** Blade, Tailwind CSS `3.4`, Alpine.js `3.17`, Vite `7.3`, SortableJS (Drag & Drop)

---

## Funcionalidades Principales

### Sitio Público
- **Página de inicio (`/`):**
  - Hero configurable y sección informativa.
  - **Tarjetas de Categorías (`home_category_cards`):** cuadrícula adaptable de 2 columnas en escritorio (centrando automáticamente la última tarjeta cuando el total activo es impar) y soporte automático para imágenes horizontales (`isWideImage()`).
  - **Productos destacados:** hasta 6 productos activos ordenados manualmente (`featured_sort_order`).
  - **Llamado a la acción + Google Maps** y botón directo de **WhatsApp**.
- **Catálogo (`/catalogo`):** búsqueda por nombre/SKU/código de barras, filtro por categoría, paginación y filtro opcional para ocultar productos sin imagen (`catalog_only_with_images`).
- **Detalle de producto (`/catalogo/{slug}`):** galería por variante y enlace de cotización directo por WhatsApp.

### Panel Administrativo (`/admin`)
- **Dashboard (`/admin`):** resumen de productos y categorías.
- **Categorías (`/admin/categories`):** CRUD inline, estado activo/inactivo, métricas de productos y reordenamiento por Drag & Drop.
- **Productos (`/admin/products`):** gestión de productos y variantes con múltiples fotografías, ordenamiento por Drag & Drop, orden de destacados, papelera con restauración/borrado definitivo y exportación de productos sin foto (`.txt` / `.json`).
- **Tarjetas de Inicio (`/admin/home-cards`):** CRUD completo (etiqueta, título, degradado o color personalizado, categoría destino o URL personalizada, imagen PNG, estado activo/inactivo, vista previa en vivo y reordenamiento por Drag & Drop).
- **Usuarios y Roles (`/admin/users`):** gestión de cuentas con roles `super-admin`, `admin`, `editor` y `viewer`.
- **Configuración del Sitio (`/admin/settings`):** textos de portada, contacto/horarios, WhatsApp, iframe de Google Maps y visibilidad de productos sin foto.

---

## Roles y Seguridad

| Rol | Capacidades principales |
| --- | --- |
| `super-admin` | Acceso total, incluidos **Usuarios & Roles** y **Configuración del Sitio**. |
| `admin` | Gestión completa de categorías, productos (incl. papelera y destacados) y tarjetas de inicio. |
| `editor` | Ver categorías, crear/editar productos y gestionar tarjetas de inicio (sin eliminar categorías/productos ni acceder a usuarios/configuración). |
| `viewer` | Acceso de solo lectura a listados del panel (`dashboard`, `categories.index`, `products.index`, `home-cards.index`). |

Medidas implementadas:
- Protección por rol y permiso Spatie en rutas administrativas y endpoints AJAX de reordenamiento.
- Aislamiento de IDOR en edición de productos (`delete_media` y `delete_variants` validados contra el producto actual).
- Validación de lista blanca de claves y sanitización estricta de `google_maps_iframe` (solo embeds HTTPS de Google Maps) en `SettingController`.
- Validación de URLs (`/` o `http(s)://`) y colores CSS en `HomeCategoryCardController`.
- Cabeceras de seguridad HTTP mediante `App\Http\Middleware\SecurityHeaders` (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`).
- Rate limiting en login y recuperación de contraseña (`throttle:6,1`).

---

## Optimizaciones para Hosting Compartido

- **Caché de consultas frecuentes:** `site_settings`, `public_featured_products`, `public_home_cards` (incluyendo estado `isWideImage()`), `public_active_categories` y verificación de variantes cacheadas con invalidación automática al guardar, eliminar o reordenar desde el panel.
- **Índices en base de datos:** índices compuestos en `home_category_cards`, `products` y `categories`.
- **Apache (`public/.htaccess`):** compresión `mod_deflate` y expiración en navegador (`mod_expires`) para imágenes, CSS y JS.

---

## Instalación Local / Docker

```bash
cd src
cp .env.example .env
composer install --no-interaction --prefer-dist --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder
npm install && npm run build
php artisan storage:link
php artisan optimize
```

---

## Pruebas Automatizadas

`phpunit.xml` aísla los archivos de caché (`APP_CONFIG_CACHE`, `APP_ROUTES_CACHE`, etc.) y `tests/TestCase.php` verifica que las pruebas corran exclusivamente en SQLite `:memory:`, protegiendo la base de datos de producción aunque `php artisan optimize` esté activo.

```bash
php artisan test tests/Feature/SecurityAuditTest.php tests/Feature/HomeCategoryCardsTest.php tests/Feature/TrustProxiesConfigTest.php tests/Feature/ProfileTest.php tests/Unit/ExampleTest.php
```

---

## Despliegue en Hosting Compartido (Neubox / cPanel)

1. **Versión de PHP:** en cPanel (*Select PHP Version* / *MultiPHP Manager*), seleccionar **PHP 8.5** **antes** de subir `vendor/` compilado en PHP 8.5 (Symfony 8 requiere PHP `>= 8.4`). Extensiones recomendadas: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `gd`, `intl`, `zip` (`json` viene integrado en PHP 8+).
2. **Base de datos:** crear base de datos y usuario MySQL en cPanel e importar el respaldo `.sql` (o correr migraciones con `php artisan migrate --force`).
3. **Archivos y DocumentRoot:**
   - Subir el contenido de `src/` (con `vendor/` instalado con `--no-dev --optimize-autoloader` y `public/build/` ya compilado) fuera de `public_html` (por ejemplo `~/congela/`) y apuntar el dominio/subdominio a `~/congela/public`, **o** enlazar `public_html` hacia `~/congela/public`.
   - Verificar que `storage/` y `bootstrap/cache/` tengan permisos de escritura (`775`).
   - Recrear el enlace simbólico de imágenes públicas si tienes consola (`php artisan storage:link`), **o sin symlinks** colocar las imágenes dentro de `public_html/storage/` usando `FILESYSTEM_PUBLIC_ROOT` en `.env`.
4. **Variables `.env` recomendadas en Neubox:**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://tudominio.com
   APP_LOCALE=es
   APP_TIMEZONE=America/Mexico_City

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=tu_bd_neubox
   DB_USERNAME=tu_usuario_neubox
   DB_PASSWORD=tu_password

   CACHE_STORE=file
   SESSION_DRIVER=file
   QUEUE_CONNECTION=sync

   # Opcional en hosting compartido sin symlinks (apuntando directo a public_html/storage):
   FILESYSTEM_DISK=public
   FILESYSTEM_PUBLIC_ROOT=/home/tu_usuario/domains/tudominio.com/public_html/storage
   ```
5. **Caché final:**
   ```bash
   php artisan optimize:clear
   php artisan optimize
   ```
