<?php

return [
    'api_key' => env('RAJAONGKIR_API_KEY'),
    'base_url' => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),
    'timeout' => (int) env('RAJAONGKIR_TIMEOUT', 15),

    // ID tujuan RajaOngkir untuk kota asal. Kosong = dicari otomatis dari shipping.origin_city.
    'origin_id' => env('RAJAONGKIR_ORIGIN_ID'),

    // Kunci = kode kurir di config/shipping.php; nilai = kode kurir RajaOngkir.
    'couriers' => [
        'jne-reg' => 'jne',
        'jne-yes' => 'jne',
        'jnt-ez' => 'jnt',
        'sicepat-reg' => 'sicepat',
        'anteraja-reg' => 'anteraja',
    ],

    // Layanan yang dipakai untuk tiap kurir (kalau tidak ada, dipakai tarif termurah kurir itu).
    'services' => [
        'jne-reg' => 'REG',
        'jne-yes' => 'YES',
        'jnt-ez' => 'EZ',
        'sicepat-reg' => 'REG',
        'anteraja-reg' => 'REG',
    ],

    'tracking_couriers' => [
        'jne' => 'JNE',
        'jnt' => 'J&T Express',
        'sicepat' => 'SiCepat',
        'anteraja' => 'AnterAja',
    ],

    // Resi buatan sistem (simulasi) diperbarui dari waktu, bukan dari kurir.
    'simulated_prefixes' => ['SIM'],
];
