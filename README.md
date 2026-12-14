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

## MCP

`POST /mcp` dengan `Authorization: Bearer $MCP_TOKEN`. Tool: list-catalog, set-featured, set-metrics, update-promo, publish-bundle-story, get-click-stats, add-recent-orders.

Deploy: `docs/DEPLOY.md`.
