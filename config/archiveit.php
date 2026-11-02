<?php

return [
    'campus' => 'Pampanga State University – Sto. Tomas Campus',
    // Full PDFs need an account (abstracts stay public). Set ARCHIVEIT_PDF_REQUIRES_LOGIN=false to open them to everyone.
    'pdf_requires_login' => env('ARCHIVEIT_PDF_REQUIRES_LOGIN', true),
    // 'local' keeps PDFs private (served only through the site, so the lock works); 's3' for Supabase Storage.
    // Do not use 'public': files there can be opened directly at /storage/... without signing in.
    'pdf_disk' => env('ARCHIVEIT_PDF_DISK', 'local'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@archiveit.test'),
    'admin_password' => env('ADMIN_PASSWORD'),

    // Image-to-text for the search bar. Pick ONE driver:
    //  tesseract = free program installed on the server/PC | ocrspace = online service (needs a free API key)
    'ocr' => [
        'driver' => env('OCR_DRIVER', 'tesseract'),
        'lang' => env('OCR_LANG', 'eng'),
        'tesseract_path' => env('TESSERACT_PATH'),
        'ocrspace_key' => env('OCRSPACE_API_KEY'),
    ],
];
