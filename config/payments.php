<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas waktu pembayaran (menit)
    |--------------------------------------------------------------------------
    | Dipakai oleh web, API mobile, Midtrans, dan scheduler agar countdown
    | serta proses kedaluwarsa selalu memakai angka yang sama.
    */
    // Booking: Midtrans 15 menit, Cash 30 menit.
    'booking_midtrans_ttl_minutes' => (int) env('PAYMENT_BOOKING_MIDTRANS_TTL', 15),
    'booking_cash_ttl_minutes' => (int) env('PAYMENT_BOOKING_CASH_TTL', 30),

    // Perpanjangan: 10 menit untuk semua metode pembayaran.
    'extension_ttl_minutes' => (int) env('PAYMENT_EXTENSION_TTL', 10),

    // Backward compat (jangan dipakai untuk logic baru).
    'midtrans_ttl_minutes' => (int) env('PAYMENT_MIDTRANS_TTL', 15),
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
