<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * Cara menambah tenant baru dengan cepat:
         * Copy salah satu blok [ ... ], di bawah lalu paste di dalam array $tenants.
         * Ubah email, username, store_name, dan datanya (email & username wajib unik).
         * Setelah disimpan, jalankan: php artisan db:seed
         */
        $tenants = [
            [
                'email' => 'tenant@cosplayin.test',
                'name' => 'Budi Tenant',
                'username' => 'tenant',
                'password' => 'password',
                'store_name' => 'Cosplay Kingdom',
                'city' => 'Jakarta',
                'address' => 'Jl. Cosplay Raya No. 10, Jakarta Selatan',
                'legal_name' => 'Budi Santoso',
                'legal_id_number' => '3171234567890001',
                'phone' => '081234567890',
            ],
            [
                'email' => 'caca@cosplayin.test',
                'name' => 'Caca Tenant',
                'username' => 'caca',
                'password' => 'password',
                'store_name' => 'Cosplay Caca',
                'city' => 'Bekasi',
                'address' => 'Jl. Cosplay Raya No. 10, Bekasi Selatan',
                'legal_name' => 'Caca Yuliana',
                'legal_id_number' => '3171234678890001',
                'phone' => '081234567891',
            ],
            [
                'email' => 'Ryo@cosplay',
                'name' => 'Ryo Tenant',
                'username' => 'Ryo',
                'password' => 'password',
                'store_name' => 'Ryo Cosplay',
                'city' => 'Bandung',
                'address' => 'Jl. Cosplay Raya No. 10, Bandung Selatan',
                'legal_name' => 'Ryo Santoso',
                'legal_id_number' => '3171234678890002',
                'phone' => '081234567892',
            ],
            [
                'email' => 'Nana@cosplay',
                'name' => 'Nana Tenant',
                'username' => 'Nana',
                'password' => 'password',
                'store_name' => 'Nana Chan',
                'city' => 'Surabaya',
                'address' => 'Jl. Cosplay Raya No. 10, Surabaya Selatan',
                'legal_name' => 'Nana Santoso',
                'legal_id_number' => '3171234678890003',
                'phone' => '081234567893',
            ],
            [
                'email' => 'MeiMei@cosplay',
                'name' => 'Mei Mei Tenant',
                'username' => 'MeiMei',
                'password' => 'password',
                'store_name' => 'Mei Mei kun',
                'city' => 'Medan',
                'address' => 'Jl. Cosplay Raya No. 10, Medan Selatan',
                'legal_name' => 'Mei Mei Santoso',
                'legal_id_number' => '3171234678890004',
                'phone' => '081234567894',
            ],
            [
                'email' => 'Luna@cosplay',
                'name' => 'Luna Tenant',
                'username' => 'Luna',
                'password' => 'password',
                'store_name' => 'Luna Gallery',
                'city' => 'Makassar',
                'address' => 'Jl. Cosplay Raya No. 10, Makassar Selatan',
                'legal_name' => 'Luna Santoso',
                'legal_id_number' => '3171234678890005',
                'phone' => '081234567895',
            ],
            [
                'email' => 'OnlyStar@cosplay',
                'name' => 'Rin Tenant',
                'username' => 'Rin',
                'password' => 'password',
                'store_name' => 'Only Star',
                'city' => 'Yogyakarta',
                'address' => 'Jl. Cosplay Raya No. 10, Yogyakarta Selatan',
                'legal_name' => 'Rin Santoso',
                'legal_id_number' => '3171234678890006',
                'phone' => '081234567896',
            ],
            [
                'email' => 'Kirin@cosplay',
                'name' => 'Kirin Tenant',
                'username' => 'Kirin',
                'password' => 'password',
                'store_name' => 'Kirin Cosplay',
                'city' => 'Semarang',
                'address' => 'Jl. Cosplay Raya No. 10, Semarang Selatan',
                'legal_name' => 'Kirin Kitagawa',
                'legal_id_number' => '3171234678890007',
                'phone' => '081234567897',
            ]
        ];

        foreach ($tenants as $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'password' => Hash::make($data['password'] ?? 'password'),
                    'role' => User::ROLE_TENANT,
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );

            Tenant::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'store_name' => $data['store_name'],
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'legal_name' => $data['legal_name'],
                    'legal_id_number' => $data['legal_id_number'],
                    'phone' => $data['phone'],
                    'status' => Tenant::STATUS_ACTIVE,
                    'approved_at' => now(),
                ]
            );
        }
    }
}
