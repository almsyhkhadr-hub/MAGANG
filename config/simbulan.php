<?php

/*
| Konfigurasi khusus aplikasi SI-MBULAN.
| Selalu baca lewat config('simbulan.xxx'), jangan env() langsung di kode:
| di produksi config di-cache (`php artisan config:cache`) dan env() akan bernilai null.
*/

return [

    'instansi' => env('SIMBULAN_INSTANSI', 'BBPPMHKP Surabaya I'),

    // Akun admin awal yang dibuat oleh `php artisan db:seed`.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
