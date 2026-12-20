<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fitur opsional
    |--------------------------------------------------------------------------
    | Neraca saldo dan laporan laba rugi (SHU) tidak termasuk lingkup proposal,
    | sehingga disembunyikan dari menu, dashboard, URL, dan ekspor. Logika
    | perhitungannya tetap ada di AccountingService; aktifkan lewat .env bila
    | kelak dibutuhkan, lalu jalankan `php artisan optimize:clear`.
    */
    'fitur' => [
        'neraca_saldo' => (bool) env('FITUR_NERACA_SALDO', false),
        'laba_rugi' => (bool) env('FITUR_LABA_RUGI', false),
    ],
];
