<?php

return [
    'campus' => 'Pampanga State University – Sto. Tomas Campus',
    // Logo beside "ArchiveIT" in the top bar, relative to public/. Unset = public/images/campus-logo.(svg|png|webp|jpg).
    'campus_logo' => env('ARCHIVEIT_CAMPUS_LOGO'),
    // Student submissions + adviser review (My submissions, Reviews). Off: admins add papers themselves.
    'submissions' => (bool) env('ARCHIVEIT_SUBMISSIONS', false),
    // Full PDFs need an account (abstracts stay public). Set ARCHIVEIT_PDF_REQUIRES_LOGIN=false to open them to everyone.
    'pdf_requires_login' => env('ARCHIVEIT_PDF_REQUIRES_LOGIN', true),
    // 'local' keeps PDFs private on this server; 'supabase' keeps them in a private Supabase Storage bucket
    // (survives redeploys). Either way they are served only through the site, so the access rules apply.
    // Do not use 'public': files there can be opened directly at /storage/... without signing in.
    // Unset = Supabase once SUPABASE_STORAGE_KEY is filled in, otherwise local.
    'pdf_disk' => env('ARCHIVEIT_PDF_DISK', env('SUPABASE_STORAGE_KEY') ? 'supabase' : 'local'),
    // Stamp the signed-in reader's name and the date on every page of a PDF they open (needs setasign/fpdi).
    'watermark' => env('ARCHIVEIT_PDF_WATERMARK', false),
    // Secret for POST /cron/search-alerts (the daily GitHub Actions job). Empty = that URL is switched off.
    'cron_secret' => env('CRON_SECRET'),
    // Proxies allowed to report the visitor's IP/HTTPS: "*" on Render-style hosting, empty when run directly.
    'trusted_proxies' => env('TRUSTED_PROXIES'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@archiveit.test'),
    'admin_password' => env('ADMIN_PASSWORD'),
    // Faculty accounts created by `php artisan db:seed`
    'teachers' => [
        ['name' => 'Thesis Teacher', 'department' => 'Thesis', 'email' => env('THESIS_TEACHER_EMAIL', 'thesis@archiveit.test'), 'password' => env('THESIS_TEACHER_PASSWORD')],
        ['name' => 'Capstone Teacher', 'department' => 'Capstone', 'email' => env('CAPSTONE_TEACHER_EMAIL', 'capstone@archiveit.test'), 'password' => env('CAPSTONE_TEACHER_PASSWORD')],
    ],

    // Image-to-text for the search bar. Pick ONE driver:
    //  tesseract = free program installed on the server/PC | ocrspace = online service (needs a free API key)
    'ocr' => [
        'driver' => env('OCR_DRIVER', 'tesseract'),
        'lang' => env('OCR_LANG', 'eng'),
        'tesseract_path' => env('TESSERACT_PATH'),
        'ocrspace_key' => env('OCRSPACE_API_KEY'),
    ],
];
