<?php

return [
    'campus' => 'Pampanga State University – Sto. Tomas Campus',
    // 'public' for local dev; 's3' to use Supabase Storage (see README).
    'pdf_disk' => env('ARCHIVEIT_PDF_DISK', 'public'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@archiveit.test'),
    'admin_password' => env('ADMIN_PASSWORD'),
];
