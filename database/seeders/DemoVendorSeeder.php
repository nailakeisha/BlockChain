<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoVendorSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo vendors can only be seeded in local or testing environments.');
        }

        $vendors = [
            [
                'user_name' => 'Vendor Demo Satu',
                'user_email' => 'vendor.demo1@example.test',
                'business_name' => 'Kopi Nusantara Supply',
                'business_category' => 'Bahan Baku',
                'business_address' => 'Jakarta, Indonesia',
                'nib' => '1234567890123',
                'products' => [
                    ['name' => 'Biji Kopi Arabika', 'sku' => 'KOPI-ARA-001', 'category' => 'Bahan Baku', 'unit_price' => 125000, 'stock' => 50, 'status' => 'active'],
                    ['name' => 'Biji Kopi Robusta', 'sku' => 'KOPI-ROB-001', 'category' => 'Bahan Baku', 'unit_price' => 95000, 'stock' => 80, 'status' => 'active'],
                ],
            ],
            [
                'user_name' => 'Vendor Demo Dua',
                'user_email' => 'vendor.demo2@example.test',
                'business_name' => 'Bumi Kemasan Indonesia',
                'business_category' => 'Kemasan',
                'business_address' => 'Bandung, Indonesia',
                'nib' => '1234567890124',
                'products' => [
                    ['name' => 'Kemasan Standing Pouch', 'sku' => 'KEM-SP-001', 'category' => 'Kemasan', 'unit_price' => 3500, 'stock' => 5000, 'status' => 'active'],
                    ['name' => 'Dus Karton Makanan', 'sku' => 'KEM-DUS-001', 'category' => 'Kemasan', 'unit_price' => '5500', 'stock' => 2000, 'status' => 'active'],
                ],
            ],
        ];

        foreach ($vendors as $vendor) {
            $products = $vendor['products'];
            unset($vendor['products']);

            $user = User::updateOrCreate(
                ['user_email' => $vendor['user_email']],
                [
                    ...$vendor,
                    'password' => Hash::make('Password123!'),
                    'role' => 'vendor',
                    'verification_status' => 'verified',
                ],
            );

            if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
                foreach ($products as $product) {
                    Product::updateOrCreate(
                        ['vendor_id' => $user->user_id, 'sku' => $product['sku']],
                        $product,
                    );
                }
            }
        }
    }
}
