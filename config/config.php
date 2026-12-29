<?php
/**
 * ePolisi — konfigurasi aplikasi.
 * Ubah tetapan pangkalan data di sini jika MySQL anda menggunakan kata laluan.
 */
return [
    'app_name'   => 'e-Polisi MBAS',
    'org_name'   => 'Sistem Pengakuan Polisi Digital',
    'timezone'   => 'Asia/Kuala_Lumpur',

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'epolisi',
        'user' => 'root',
        'pass' => '',
    ],

    // Keselamatan
    'session_idle_seconds' => 1800,          // log keluar automatik selepas 30 minit tidak aktif
    'max_login_attempts'   => 5,             // percubaan gagal sebelum akaun dikunci
    'lock_minutes'         => 15,            // tempoh kunci akaun
    'upload_max_bytes'     => 10 * 1024 * 1024, // had saiz PDF: 10 MB
    'new_policy_days'      => 7,             // polisi dianggap "Baru" dalam tempoh ini
    'notification_keep_days' => 7,           // notifikasi dipadam automatik selepas tempoh ini (0 = simpan selama-lamanya)

    // Bahasa
    'default_locale'   => 'ms',          // ms = Bahasa Melayu, en = English
    'i18n_log_missing' => false,         // true = rekod teks tanpa terjemahan ke storage/i18n_missing.log (untuk pembangunan)

    'declaration' => 'I hereby confirm that I have read, understood and agreed to comply with all the terms, conditions, rules and regulations stated in this policy document.',
    'checkbox_label' => 'I have read, understood and agree to the contents of this document.',
];
