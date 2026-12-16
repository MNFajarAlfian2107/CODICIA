<?php

return [
    'origin_city' => 'Surabaya',
    'default' => 'jne-reg',

    // Tarif tetap (dipakai bila API RajaOngkir belum aktif atau sedang gagal).
    'couriers' => [
        'jne-reg' => [
            'name' => 'JNE Reguler',
            'cost' => 15000,
            'eta' => '2-3 hari kerja',
            'prefix' => 'SIMJNE',
            'digits' => 6,
        ],
        'jnt-ez' => [
            'name' => 'J&T Express EZ',
            'cost' => 14000,
            'eta' => '2-4 hari kerja',
            'prefix' => 'SIMJNT',
            'digits' => 6,
        ],
        'sicepat-reg' => [
            'name' => 'SiCepat REG',
            'cost' => 13000,
            'eta' => '2-3 hari kerja',
            'prefix' => 'SIMSCP',
            'digits' => 6,
        ],
        'anteraja-reg' => [
            'name' => 'AnterAja Reguler',
            'cost' => 15000,
            'eta' => '2-3 hari kerja',
            'prefix' => 'SIMANT',
            'digits' => 6,
        ],
        'jne-yes' => [
            'name' => 'JNE YES',
            'cost' => 28000,
            'eta' => '1 hari kerja',
            'prefix' => 'SIMJYES',
            'digits' => 6,
        ],
    ],

    'steps' => [
        'pickup' => ['Paket diambil kurir', 'Paket telah diambil dari gudang CODICIA.'],
        'hub_origin' => ['Tiba di hub asal', 'Paket tiba di hub kota asal.'],
        'transit' => ['Dalam perjalanan', 'Paket sedang menuju kota tujuan.'],
        'hub_dest' => ['Tiba di hub tujuan', 'Paket tiba di hub kota tujuan.'],
        'out_for_delivery' => ['Sedang diantar', 'Kurir sedang mengantar paket.'],
        'delivered' => ['Paket diterima', 'Paket telah diterima pembeli.'],
    ],

    // Pembaruan otomatis untuk resi simulasi (SIM...).
    // Menit setelah paket dikirim ketika setiap langkah terjadi.
    'simulation' => [
        'enabled' => (bool) env('SHIPPING_SIMULATION', true),
        'minutes' => [
            'pickup' => 30,
            'hub_origin' => 180,
            'transit' => 360,
            'hub_dest' => 1200,
            'out_for_delivery' => 1800,
            'delivered' => 2160,
        ],
    ],
];
