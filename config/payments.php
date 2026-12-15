<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas waktu pembayaran (menit)
    |--------------------------------------------------------------------------
    | Dipakai oleh web, API mobile, Midtrans, dan scheduler agar countdown
    | serta proses kedaluwarsa selalu memakai angka yang sama.
    */
    'midtrans_ttl_minutes' => (int) env('PAYMENT_MIDTRANS_TTL', 10),
    'cash_ttl_minutes' => (int) env('PAYMENT_CASH_TTL', 30),

    // Status pembayaran yang dianggap masih menunggu dan boleh kedaluwarsa.
    'pending_statuses' => [
        'menunggu',
        'pending',
        'menunggu pembayaran',
        'menunggu konfirmasi',
        'unpaid',
    ],

    // Status pembayaran yang dianggap sudah lunas (tidak boleh diubah).
    'paid_statuses' => [
        'lunas',
        'selesai',
        'settlement',
        'capture',
        'success',
        'paid',
        'gratis',
    ],
];
