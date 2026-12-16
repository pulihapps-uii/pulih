<?php

use App\Models\Admin;
use App\Models\Patient;

// Digabung dengan konfigurasi bawaan Laravel; hanya berisi guard milik PULIH.
return [

    'guards' => [
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
        'patient' => [
            'driver' => 'session',
            'provider' => 'patients',
        ],
    ],

    'providers' => [
        'admins' => [
            'driver' => 'eloquent',
            'model' => Admin::class,
        ],
        'patients' => [
            'driver' => 'eloquent',
            'model' => Patient::class,
        ],
    ],

];
