<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Costume;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class TenantOrdersDemoSeeder extends Seeder
{
    public function run(BookingService $bookingService): void
    {
        $ktpContents = File::get(base_path('Revisi/Foto KTP.jpg'));
        $tenant = Tenant::query()
            ->where('store_name', 'Cosplay Kingdom')
            ->firstOrFail();
        $costume = Costume::query()
            ->where('tenant_id', $tenant->id)
            ->where('character_name', 'Naruto Uzumaki')
            ->with('sizes')
            ->firstOrFail();

        $size = $costume->sizes
            ->first(fn ($costumeSize) => $costumeSize->stock > 0)
            ?->size;

        if (! $size) {
            throw new RuntimeException('Cosplay Kingdom tidak memiliki ukuran kostum yang tersedia untuk booking demo.');
        }

        $customer = User::query()->updateOrCreate(
            ['email' => 'orders.demo@cosplayin.test'],
            [
                'name' => 'Customer Demo Pesanan',
                'username' => 'ordersdemo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        $ktpPath = 'ktp/orders-demo-'.$customer->id.'.jpg';
        Storage::disk('local')->put($ktpPath, $ktpContents);
        Setting::put('late_fee_per_day', 50000);
        Setting::put('max_late_fee', 0);

        $booking = Booking::query()
            ->where('customer_id', $customer->id)
            ->where('tenant_id', $tenant->id)
            ->where('ktp_path', $ktpPath)
            ->first();

        if (! $booking) {
            $rentalDate = now()->addDays(30)->startOfDay();
            $returnDate = $rentalDate->copy()->addDays(3);

            $booking = $bookingService->create($customer, $costume, [
                'ukuran' => $size,
                'nama_penyewa' => $customer->name,
                'nomor_identitas' => '3171234567890001',
                'telepon' => '081234567890',
                'alamat' => 'Jl. Demo No. 1, Jakarta',
                'tanggal_mulai' => $rentalDate->toDateString(),
                'tanggal_selesai' => $returnDate->toDateString(),
                'metode_pengiriman' => 'courier',
                'ktp_path' => $ktpPath,
            ]);
        }

        $this->command?->info('Booking demo siap: '.$booking->booking_code.' ('.$customer->email.').');
    }
}
