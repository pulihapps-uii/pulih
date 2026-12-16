<?php

return [

    /*
     * Domain email resmi layanan kesehatan yang boleh login sebagai Admin (BR-01).
     * Pisahkan dengan koma. Pencocokan persis: subdomain harus ditulis sendiri.
     * Jika kosong, semua login Admin ditolak.
     */
    'admin_allowed_email_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_ALLOWED_EMAIL_DOMAINS', '')),
    ))),

    /*
     * Login Admin tanpa Google untuk uji di localhost.
     * Hanya berlaku bila APP_ENV=local/testing dan diakses dari komputer itu sendiri.
     */
    'local_oauth_simulator' => (bool) env('PULIH_LOCAL_OAUTH_SIMULATOR', false),

];
