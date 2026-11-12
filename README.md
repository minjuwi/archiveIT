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
4. Set `ADMIN_PASSWORD` in `.env` (at least 8 characters, with letters and numbers), then `php artisan migrate --seed` and `php artisan serve`.

The seeder creates the admin account `ADMIN_EMAIL` (default admin@archiveit.test) with `ADMIN_PASSWORD`; there is no default password. To change it later, edit `ADMIN_PASSWORD` and run `php artisan archiveit:admin-password`. Students register themselves; everyone can change their password under **Change password** in the top menu.

## Librarians and other tools

- After pulling: `composer install` and `php artisan migrate`.
- **Librarian accounts:** library staff who look after the collection: they add, edit and publish papers and manage programs. Deleting papers, user accounts and the audit log stay with admins. `php artisan db:seed` creates `LIBRARIAN_EMAIL` with `LIBRARIAN_PASSWORD`.
- **Adding staff:** an admin uses **Add staff** in Admin > Users: name, email and role (**Librarian** or **Admin**), confirmed with the admin's own password (at most 10 tries a minute). It creates the account with a temporary password shown once; they choose their own password at first sign-in. An email that already has an account is refused.
- **Deleting accounts:** in Admin > Users, student and librarian rows have **Delete**: a small pop-up asks for the admin's own password, then the account and its saved papers, notes, folders, saved searches and recently viewed list are deleted for good. Papers are not affected, including the ones a librarian added. Admin accounts can only be deactivated. The Audit log keeps the person's name, so their past actions don't turn into "System". (If a record from ArchiveIT's first version still points at the account, the pop-up says it can't be deleted and nothing changes; deactivate it instead.)
- **Roles of existing accounts can't be changed on the website** (Admin > Users only shows them). To change one (for example, to make an existing account an admin), run `php artisan archiveit:role their@email.com librarian` (or `admin`, or `student`) in the `archiveIT` folder. It changes the database your `.env` points to, writes to the audit log, and refuses to remove the last admin.
- **Accounts** sign in with their email address; registering asks for name, email, program and password (no student ID number).
- **Papers are added by library staff** (Admin > Papers). Students do not submit papers; the earlier submission and review pages were removed. Their old database table (`paper_reviews`) and the `submitted_by` column on papers are kept but no longer used; papers that were still in a review step (submitted, revision, approved, declined) became drafts when you ran `php artisan migrate`.
- **Keywords are picked automatically:** whenever a paper is saved, ArchiveIT picks its 5 keywords from the title and abstract (title words count more; words most papers have count less). Staff don't type them and there is no Keywords page in the admin; to change a paper's keywords, change its title or abstract. When this version first starts (`php artisan migrate`, which Render runs on every start), every existing paper gets automatic keywords in place of the typed ones; download a backup from Admin > Backup first if you want to keep those.
- **Authors:** the public Authors page shows each published paper's authors together (its thesis or capstone group), newest first; each name opens that author's own page. There is no Authors page in the admin: to fix a wrong author name, edit the paper and correct the name in its Authors box.
- **ID numbers:** registering no longer asks for one, so Admin > Users doesn't show the column. Numbers stored on older accounts stay in the database.
- **Saved searches:** a signed-in user saves a search from the results page, and My library shows how many new papers match it since they last opened it. There are no email alerts: the free hosting cannot send email, so saved searches don't ask for them (the daily `archiveit:search-alerts` job has nobody to email).
- Tests: `php artisan test` (runs on in-memory SQLite).

## Deploying on Render (free)

`render.yaml` describes the whole service (Docker, free plan, Frankfurt next to the Supabase database). `docker/start.sh` runs new migrations and caches the config on every start.

1. Push this repository to GitHub.
2. On [render.com](https://render.com), sign in with GitHub, then **New > Blueprint** and pick this repository.
3. Render asks for 9 values. Copy each from your local `.env`: `APP_KEY`, `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `SUPABASE_STORAGE_KEY`, `SUPABASE_STORAGE_SECRET`, `SUPABASE_STORAGE_ENDPOINT`, `OCRSPACE_API_KEY`, `ADMIN_PASSWORD`. Then **Apply**. The first build takes several minutes.
4. Open the address Render shows (for example `https://archiveit.onrender.com`) and sign in.
5. (Not needed now: saved searches send no email.) Daily alert emails: in GitHub, **Settings > Secrets and variables > Actions**, add `ARCHIVEIT_URL` (the Render address, no slash at the end) and `ARCHIVEIT_CRON_SECRET` (the `CRON_SECRET` value from Render's **Environment** tab). Test it from **Actions > Daily search alerts > Run workflow**.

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
