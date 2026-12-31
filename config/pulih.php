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
     * Pengecualian per alamat: akun tertentu boleh menjadi Admin walau domainnya email umum
     * (mis. akun proyek). Pisahkan dengan koma. Pencocokan persis satu alamat, bukan domain,
     * jadi email lain di domain yang sama tetap ditolak.
     */
    'admin_allowed_emails' => array_values(array_filter(array_map(
        fn (string $email) => strtolower(trim($email)),
        explode(',', (string) env('ADMIN_ALLOWED_EMAILS', '')),
    ))),

    /*
     * Login Admin tanpa Google untuk uji di localhost.
     * Hanya berlaku bila APP_ENV=local/testing dan diakses dari komputer itu sendiri.
     */
    'local_oauth_simulator' => (bool) env('PULIH_LOCAL_OAUTH_SIMULATOR', false),

    // Identitas faskes yang tercantum di email reminder.
    'faskes' => [
        'nama' => env('PULIH_FASKES_NAMA', 'Puskesmas PULIH'),
        'alamat' => env('PULIH_FASKES_ALAMAT'),
        'telepon' => env('PULIH_FASKES_TELEPON'),
        'jam' => env('PULIH_FASKES_JAM'),
    ],

    // Pilihan Poli/Layanan pada jadwal, supaya penulisannya seragam.
    'poli' => [
        'Poli Umum',
        'Poli Penyakit Dalam',
        'Poli Jantung',
        'Kontrol PTM',
        'Cek Tensi',
    ],

    // Jadwal kontrol paling jauh sekian bulan dari hari ini.
    'maks_bulan_kontrol' => 6,

    /*
     * Template cepat untuk form reminder (FR-05). Sengaja tanpa poli atau diagnosis (BR-06).
     * Tanggal dan jam jadwal ditambahkan otomatis oleh template email.
     */
    'reminder_templates' => [
        [
            'label' => 'Pengingat kontrol',
            'subjek' => 'Pengingat Jadwal Kontrol',
            'isi_pesan' => 'Kami mengingatkan jadwal kontrol Anda. Mohon datang 15 menit lebih awal dan membawa buku kontrol.',
        ],
        [
            'label' => 'Bawa sisa obat',
            'subjek' => 'Pengingat Kontrol dan Obat',
            'isi_pesan' => 'Kami mengingatkan jadwal kontrol Anda. Mohon membawa sisa obat dan buku kontrol.',
        ],
        [
            'label' => 'Jadwal berubah',
            'subjek' => 'Perubahan Jadwal Kontrol',
            'isi_pesan' => 'Jadwal kontrol Anda berubah. Mohon perhatikan tanggal dan jam yang baru.',
        ],
    ],

];
