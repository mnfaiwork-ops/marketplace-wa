# Marketplace WA

Web repeat-order untuk customer Amura dan Reglow. Satu codebase Laravel 13 + PostgreSQL, dua deployment: `BRAND=amura` dan `BRAND=reglow`, masing-masing dengan database sendiri. CTA hanya ke WhatsApp CS.

## Lokal

    composer install
    cp .env.example .env && php artisan key:generate
    php artisan migrate --seed
    php artisan serve
    php artisan test          # butuh database PostgreSQL marketplace_wa_test

## Halaman

`/`, `/paket`, `/paket/{slug}`, `/produk/{slug}`, `/cara-pakai`, `/promo`, `/pilih` (aktif jika `FEATURE_SKIN_QUIZ=true`), `/pesan/{slug}`, `/admin`.

Link per CS: `/?cs=kode`. Link di profil WA bisnis: `/?src=profil`.

## API dan MCP

Token dibuat dan dicabut di `/admin/api`. Server hanya menyimpan hash SHA-256 token, dan token tampil sekali saat dibuat.

- MCP: `POST /mcp` dengan `Authorization: Bearer <token MCP>`. Tool yang tampil mengikuti akses token. `analytics:read`: get-click-stats, get-analytics. `catalog:read`: list-catalog. `catalog:write`: set-featured, set-metrics, update-promo, publish-bundle-story, add-recent-orders. `MCP_TOKEN` di `.env` tetap berlaku dengan akses penuh.
- REST, hanya baca: `GET /api/v1/ringkasan`, `/api/v1/analitik` (`?hari=7|30`), `/api/v1/paket`, `/api/v1/promo` dengan `Authorization: Bearer <token REST>`. Batas 120 panggilan per menit.

Deploy: `docs/DEPLOY.md`.
