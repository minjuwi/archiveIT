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
5. Set `ADMIN_PASSWORD` in `.env` (at least 8 characters, with letters and numbers), then `php artisan migrate --seed` and `php artisan serve`.

The seeder creates the admin account `ADMIN_EMAIL` (default admin@archiveit.test) with `ADMIN_PASSWORD`; there is no default password. To change it later, edit `ADMIN_PASSWORD` and run `php artisan archiveit:admin-password`. Students register themselves; everyone can change their password under **Change password** in the top menu.

## Submissions, reviews and other tools

- After pulling: `composer install` (adds `setasign/fpdi` for PDF watermarks) and `php artisan migrate`.
- **Faculty accounts:** registration only creates students. An admin sets a user's role to *Faculty* under Admin > Users; students then pick that adviser when they submit.
- **Workflow:** student submits (My submissions) → adviser approves, asks for revision or declines (Reviews) → admin publishes approved papers from the review page. Status emails are sent with your `MAIL_*` settings.
- **Saved-search alerts:** run the scheduler (`php artisan schedule:work`, or cron `* * * * * php artisan schedule:run`). Alerts go out daily at 07:00; `php artisan archiveit:search-alerts` sends them now.
- **PDF watermark:** set `ARCHIVEIT_PDF_WATERMARK=true` to stamp the reader's name and date on each page. PDFs the free FPDI parser cannot read are sent unstamped.
- **Bulk import:** Admin > Bulk import takes a CSV plus the PDFs. PHP's `max_file_uploads` (default 20) and `post_max_size` limit how many PDFs fit in one upload, so raise them in `php.ini` for big batches.
- Tests: `php artisan test` (runs on in-memory SQLite).

## Security settings for the live site

Set these in your hosting service's environment variables (the Docker image already defaults the first three):

| Variable | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (never `true` online: error pages would show internal details) |
| `TRUSTED_PROXIES` | `*` behind Render-style hosting, so the real visitor IP and HTTPS are seen |
| `APP_URL` | your `https://` address. Login cookies become HTTPS-only and all links use https |
| `APP_KEY`, `ADMIN_PASSWORD`, `DB_*`, `SUPABASE_STORAGE_*`, `OCRSPACE_API_KEY` | copy from your local `.env` (never commit them) |

- Passwords need 8+ characters with letters and numbers. Anyone who signs in with a weaker one (such as the old default `password`) has to choose a new one before they can continue.
- Every response carries `nosniff`, `X-Frame-Options: SAMEORIGIN`, a referrer policy and a basic Content-Security-Policy, plus HSTS over HTTPS.
- Image search needs a signed-in account (each image goes to the OCR service).
- The `.htaccess` in this folder stops XAMPP's Apache from serving `.env` and the source code; only `public/` is reachable.
