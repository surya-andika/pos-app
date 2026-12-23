<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Barang contoh umum. Ganti dengan barang toko yang sebenarnya.
        $products = [
            [
                'sku' => 'MKN-001', 'name' => 'Beras Premium', 'category' => 'Makanan',
                'description' => 'Dijual per kilogram, boleh pecahan.',
                'price' => 16000, 'cost_price' => 13500,
                'unit' => 'kg', 'unit_type' => 'decimal', 'stock' => 60, 'min_stock' => 15,
            ],
            [
                'sku' => 'MNM-001', 'name' => 'Kopi Bubuk 200 gram', 'category' => 'Minuman',
                'description' => 'Kopi robusta, kemasan 200 gram.',
                'price' => 28000, 'cost_price' => 21000,
                'unit' => 'pcs', 'unit_type' => 'integer', 'stock' => 6, 'min_stock' => 10,
            ],
            [
                'sku' => 'PKN-001', 'name' => 'Kaus Polos', 'category' => 'Pakaian',
                'description' => 'Katun, ukuran L.',
                'price' => 65000, 'cost_price' => 42000,
                'unit' => 'pcs', 'unit_type' => 'integer', 'stock' => 25, 'min_stock' => 5,
            ],
            [
                'sku' => 'RMH-001', 'name' => 'Tali Serbaguna', 'category' => 'Perlengkapan Rumah',
                'description' => 'Dijual per meter, boleh pecahan.',
                'price' => 4000, 'cost_price' => 2500,
                'unit' => 'meter', 'unit_type' => 'decimal', 'stock' => 80, 'min_stock' => 20,
            ],
        ];

        foreach ($products as $p) {
            Product::updateOrCreate(['sku' => $p['sku']], $p);
        }
    }
}
