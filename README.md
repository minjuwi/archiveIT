# ArchiveIT (Laravel + Supabase)

Copy these files over a fresh Laravel 11/12 project (they add to it, nothing is overwritten except routes/web.php).

1. `composer create-project laravel/laravel archiveit` then copy this folder's contents into it.
2. In Supabase: Project Settings > Database > Connection string (use the Session pooler, port 5432). Put in `.env`:
```
DB_CONNECTION=pgsql
DB_HOST=aws-0-REGION.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.YOUR_PROJECT_REF
DB_PASSWORD=YOUR_DB_PASSWORD
DB_SSLMODE=require
```
3. PDFs: either keep the default local disk (`php artisan storage:link` is not needed, files are served through the app), or use a Supabase Storage bucket through its S3 API:
`composer require league/flysystem-aws-s3-v3 "^3.0"` and set `FILESYSTEM_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` (Storage > S3 Connection), `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT=https://YOUR_PROJECT_REF.supabase.co/storage/v1/s3`, `AWS_USE_PATH_STYLE_ENDPOINT=true`.
4. In `bootstrap/app.php` add inside `->withMiddleware(function (Middleware $middleware) { ... })`:
`$middleware->alias(['role' => \App\Http\Middleware\RoleMiddleware::class]);`
5. `php artisan migrate --seed` then `php artisan serve`.

Demo logins (password `password`): admin@archiveit.test, faculty@archiveit.test, student@archiveit.test
