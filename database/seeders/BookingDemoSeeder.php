<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\ReturnItem;
use App\Models\Review;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BookingDemoSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('store_name', 'Cosplay Kingdom')->firstOrFail();
        $costumes = $tenant->costumes()->orderBy('id')->get();
        $customers = collect([
            ['Nadia Putri', 'nadia@cosplayin.test'],
            ['Raka Pratama', 'raka@cosplayin.test'],
            ['Dina Maharani', 'dina@cosplayin.test'],
            ['Bima Saputra', 'bima@cosplayin.test'],
            ['Alya Permata', 'alya@cosplayin.test'],
        ])->map(fn (array $customer) => User::query()->updateOrCreate(
            ['email' => $customer[1]],
            [
                'name' => $customer[0],
                'username' => str_replace(['@cosplayin.test', '.'], '', $customer[1]),
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        ));

        $records = [
            [Booking::STATUS_WAITING_CONFIRMATION, null, null, 0],
            [Booking::STATUS_WAITING_CONFIRMATION, null, null, 0],
            [Booking::STATUS_WAITING_PAYMENT, 'qris', Payment::STATUS_PENDING, 0],
            [Booking::STATUS_WAITING_PAYMENT, 'transfer', Payment::STATUS_PENDING, 0],
            [Booking::STATUS_WAITING_PAYMENT, 'ewallet', Payment::STATUS_PENDING, 0],
            [Booking::STATUS_PAID, 'transfer', Payment::STATUS_SUCCESS, 0],
            [Booking::STATUS_READY_TO_PROCESS, 'qris', Payment::STATUS_SUCCESS, 1],
            [Booking::STATUS_RENTED, 'ewallet', Payment::STATUS_SUCCESS, 1],
            [Booking::STATUS_RENTED, 'transfer', Payment::STATUS_SUCCESS, 2],
            [Booking::STATUS_COMPLETED, 'qris', Payment::STATUS_SUCCESS, 0],
            [Booking::STATUS_COMPLETED, 'transfer', Payment::STATUS_SUCCESS, 1],
            [Booking::STATUS_COMPLETED, 'ewallet', Payment::STATUS_SUCCESS, 2],
            [Booking::STATUS_COMPLETED, 'qris', Payment::STATUS_SUCCESS, 3],
            [Booking::STATUS_COMPLETED, 'transfer', Payment::STATUS_SUCCESS, 4],
            [Booking::STATUS_REJECTED, null, null, 0],
            [Booking::STATUS_FAILED, 'ewallet', Payment::STATUS_EXPIRED, 0],
        ];

        foreach ($records as $index => [$status, $method, $paymentStatus, $monthsAgo]) {
            $number = $index + 1;
            $customer = $customers[$index % $customers->count()];
            $costume = $costumes[$index % $costumes->count()];
            $duration = 3;
            $rentalDate = in_array($status, [Booking::STATUS_COMPLETED], true)
                ? now()->subMonths($monthsAgo)->subDays(8)
                : now()->addDays(2 + $index);
            $returnDate = $rentalDate->copy()->addDays($duration);
            $total = ($costume->price_per_day * $duration) + $costume->deposit;

            $booking = Booking::query()->updateOrCreate(
                ['booking_code' => sprintf('CK-DEMO-%03d', $number)],
                [
                    'customer_id' => $customer->id,
                    'tenant_id' => $tenant->id,
                    'costume_id' => $costume->id,
                    'size' => 'M',
                    'booker_name' => $customer->name,
                    'identity_number' => '3171234567890001',
                    'phone' => '081234567890',
                    'address' => 'Jl. Melati No. '.($number + 1).', Jakarta',
                    'rental_date' => $rentalDate->toDateString(),
                    'return_date' => $returnDate->toDateString(),
                    'duration_days' => $duration,
                    'rental_price' => $costume->price_per_day * $duration,
                    'deposit' => $costume->deposit,
                    'shipping_fee' => 0,
                    'total' => $total,
                    'status' => $status,
                    'shipping_method' => 'courier',
                    'ktp_path' => 'ktp/demo-customer-'.$customer->id.'.jpg',
                    'rejection_reason' => $status === Booking::STATUS_REJECTED ? 'Jadwal kostum tidak tersedia.' : null,
                ]
            );

            if ($method && $paymentStatus) {
                Payment::query()->updateOrCreate(
                    ['booking_id' => $booking->id],
                    [
                        'method' => $method,
                        'amount' => $total,
                        'status' => $paymentStatus,
                        'paid_at' => $paymentStatus === Payment::STATUS_SUCCESS ? now()->subMonths($monthsAgo)->subDays($number) : null,
                    ]
                );
            }

            if ($status === Booking::STATUS_COMPLETED) {
                $daysLate = $number % 3;
                ReturnItem::query()->updateOrCreate(
                    ['booking_id' => $booking->id],
                    [
                        'actual_return_date' => $returnDate->copy()->addDays($daysLate)->toDateString(),
                        'condition' => ReturnItem::CONDITION_GOOD,
                        'method' => ReturnItem::METHOD_COURIER,
                        'days_late' => $daysLate,
                        'late_fee' => $daysLate * 50000,
                        'deposit_refunded' => $costume->deposit,
                    ]
                );

                Review::query()->updateOrCreate(
                    ['booking_id' => $booking->id, 'reviewer_id' => $customer->id],
                    [
                        'target' => Review::TARGET_TENANT,
                        'rating' => [5, 5, 5, 4, 5][$index % 5],
                        'comment' => 'Kostum bersih dan sesuai deskripsi.',
                    ]
                );
            }
        }
    }
}
