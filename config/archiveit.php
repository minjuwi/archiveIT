<?php

return [
    'campus' => 'Pampanga State University – Sto. Tomas Campus',
    // 'public' for local dev; 's3' to use Supabase Storage (see README).
    // true = only signed-in users can open/download PDFs (abstracts stay public)
    'pdf_requires_login' => env('ARCHIVEIT_PDF_REQUIRES_LOGIN', false),
    'pdf_disk' => env('ARCHIVEIT_PDF_DISK', 'public'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@archiveit.test'),
    'admin_password' => env('ADMIN_PASSWORD'),
];
