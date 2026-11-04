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
- **Librarian accounts:** library staff who look after the collection: they add, edit and publish papers and manage programs, keywords and authors. Deleting papers, user roles and the audit log stay with admins. `php artisan db:seed` creates `LIBRARIAN_EMAIL` with `LIBRARIAN_PASSWORD`; admins can also make anyone a Librarian under Admin > Users.
- **Accounts** sign in with their email address; registering asks for name, email, program and password (no student ID number).
- **Student submissions are off.** Only `ARCHIVEIT_SUBMISSIONS=true` in the server's `.env` turns them on (Admin > Settings has no switch for them). Then a student submits (My submissions), a librarian or admin approves it, asks for revision or declines it (Admin > Submissions), then publishes approved papers. Status emails use your `MAIL_*` settings.
- **Saved-search alerts:** run the scheduler (`php artisan schedule:work`, or cron `* * * * * php artisan schedule:run`). Alerts go out daily at 07:00; `php artisan archiveit:search-alerts` sends them now.
- **PDF watermark:** set `ARCHIVEIT_PDF_WATERMARK=true` to stamp the reader's name and date on each page. PDFs the free FPDI parser cannot read are sent unstamped.
- Tests: `php artisan test` (runs on in-memory SQLite).

## Deploying on Render (free)

`render.yaml` describes the whole service (Docker, free plan, Frankfurt next to the Supabase database). `docker/start.sh` runs new migrations and caches the config on every start.

1. Push this repository to GitHub.
2. On [render.com](https://render.com), sign in with GitHub, then **New > Blueprint** and pick this repository.
3. Render asks for 9 values. Copy each from your local `.env`: `APP_KEY`, `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `SUPABASE_STORAGE_KEY`, `SUPABASE_STORAGE_SECRET`, `SUPABASE_STORAGE_ENDPOINT`, `OCRSPACE_API_KEY`, `ADMIN_PASSWORD`. Then **Apply**. The first build takes several minutes.
4. Open the address Render shows (for example `https://archiveit.onrender.com`) and sign in.
5. Daily alert emails: in GitHub, **Settings > Secrets and variables > Actions**, add `ARCHIVEIT_URL` (the Render address, no slash at the end) and `ARCHIVEIT_CRON_SECRET` (the `CRON_SECRET` value from Render's **Environment** tab). Test it from **Actions > Daily search alerts > Run workflow**.

Good to know:
- The free site sleeps after 15 minutes without visitors; the next visit takes about a minute. Open it early before a demo.
- A free Supabase project pauses after about a week without activity. Resume it from the Supabase dashboard.
- Emails are only written to the log until you set `MAIL_MAILER=smtp` with `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS` in Render.
- Every push to GitHub redeploys the site automatically.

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
