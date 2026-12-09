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
        $user = User::query()->updateOrCreate(
            ['email' => 'tenant@cosplayin.test'],
            [
                'name' => 'Budi Tenant',
                'username' => 'tenant',
                'password' => Hash::make('password'),
                'role' => User::ROLE_TENANT,
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        Tenant::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'store_name' => 'Cosplay Kingdom',
                'city' => 'Jakarta',
                'address' => 'Jl. Cosplay Raya No. 10, Jakarta Selatan',
                'description' => 'Penyewaan kostum anime lengkap dengan wig dan aksesori.',
                'legal_name' => 'Budi Santoso',
                'legal_id_number' => '3171234567890001',
                'phone' => '081234567890',
                'email' => 'cosplaykingdom@cosplayin.test',
                'whatsapp' => '081234567890',
                'instagram' => '@cosplaykingdom.id',
                'operating_hours' => '09.00 - 21.00',
                'bank_account' => 'BCA ••••••7890',
                'joined_at' => '2017-01-01',
                'status' => Tenant::STATUS_ACTIVE,
                'approved_at' => now(),
            ]
        );
    }
}
