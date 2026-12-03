<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/** Tabel konversi pembelian -> suara (PRD 3.4). Harga contoh, bukan harga resmi by.U. */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['kartu', 'kartu-perdana', 'Kartu Perdana by.U', 15000, 2, '3 GB', 30, ['Pilih nomor cantikmu', 'Langsung aktif dengan 3 GB'], false, 1],
            ['kartu', 'kartu-perdana-plus', 'Kartu Perdana + Kuota 20GB', 45000, 2, '20 GB', 30, ['Nomor baru + 20 GB', 'Cukup untuk sebulan streaming'], true, 2],
            ['paket', 'paket-10gb', 'Paket Kuota 10GB', 25000, 2, '10 GB', 30, ['10 GB untuk semua aplikasi', 'Pas untuk dukungan harian'], false, 1],
            ['paket', 'paket-60gb', 'Paket Kuota 60GB', 100000, 10, '60 GB', 30, ['60 GB + bonus 10 GB malam', 'Badge "Pendukung Setia" di feed'], true, 2],
            ['paket', 'paket-25gb', 'Paket Kuota 25GB', 50000, 5, '25 GB', 30, ['25 GB untuk semua aplikasi', 'Suara 2× lebih banyak dari 10GB'], false, 3],
            ['ballot', 'ballot-starter', 'Ballot Starter', 2000, 2, null, null, ['2 suara langsung', 'Tanpa kuota'], false, 1],
            ['ballot', 'ballot-fan', 'Ballot Fan', 9000, 10, null, null, ['10 suara langsung', 'Hemat 10%'], true, 2],
            ['ballot', 'ballot-super-fan', 'Ballot Super Fan', 40000, 50, null, null, ['50 suara langsung', 'Hemat 20%'], false, 3],
            ['ballot', 'ballot-ultimate', 'Ballot Ultimate', 75000, 100, null, null, ['100 suara langsung', 'Hemat 25%'], false, 4],
        ];

        foreach ($products as [$type, $slug, $name, $price, $reward, $quota, $days, $features, $featured, $sort]) {
            Product::updateOrCreate(['slug' => $slug], [
                'type' => $type, 'name' => $name, 'price' => $price, 'vote_reward' => max(2, $reward),
                'quota_label' => $quota, 'validity_days' => $days, 'features' => $features,
                'is_featured' => $featured, 'sort' => $sort,
            ]);
        }
    }
}
