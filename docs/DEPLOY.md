# Deploy (Tim IT)

Satu VPS, dua deployment. Contoh di bawah untuk Amura; ulangi untuk Reglow dengan `reglow`.

## Kebutuhan

PHP 8.4+ (fpm; pdo_pgsql, mbstring, xml, curl, intl, bcmath), Composer 2, PostgreSQL 15+, nginx atau Caddy dengan HTTPS. Tidak perlu Node atau build aset.

## Database

Satu role dan satu database per brand, supaya brand tidak bisa saling membaca.

    CREATE ROLE wa_amura LOGIN PASSWORD '...';
    CREATE DATABASE marketplace_wa_amura OWNER wa_amura;
    REVOKE CONNECT ON DATABASE marketplace_wa_amura FROM PUBLIC;

## Aplikasi

Letakkan kode di `/var/www/wa-amura`, lalu:

    composer install --no-dev --optimize-autoloader
    cp .env.example .env
    php artisan key:generate

Isi `.env`:

    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://amura.DOMAIN
    DB_HOST=127.0.0.1
    DB_DATABASE=marketplace_wa_amura
    DB_USERNAME=wa_amura
    DB_PASSWORD=...
    SESSION_SECURE_COOKIE=true
    BRAND=amura
    WA_NUMBER=628...
    MCP_TOKEN=(openssl rand -hex 32)

Lalu:

    php artisan migrate --seed --force
    php artisan admin:create EMAIL_ADMIN
    php artisan optimize

`storage/` dan `bootstrap/cache/` harus bisa ditulis user php-fpm.

Cron (hapus data klik lebih dari 180 hari):

    * * * * * cd /var/www/wa-amura && php artisan schedule:run >/dev/null 2>&1

## Web server

`deploy/nginx.conf`. Document root wajib `public/`.

## Update rilis

    composer install --no-dev --optimize-autoloader
    php artisan migrate --seed --force
    php artisan optimize

Seeder hanya menambah data yang belum ada, jadi perubahan dari admin tidak tertimpa.

## Cek setelah deploy

1. `https://amura.DOMAIN/up` status 200.
2. Tombol WhatsApp membuka nomor yang benar.
3. `/.env` tidak bisa diakses.
4. `/mcp` dan `/api/v1/paket` tanpa token menolak (401).
5. Token API dan MCP hanya dikirim lewat HTTPS. Buat token di `/admin/api` setelah domain HTTPS aktif.
