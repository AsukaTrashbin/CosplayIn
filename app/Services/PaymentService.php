<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Payment\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly NotificationService $notifications,
    ) {
    }

    public function createForBooking(Booking $booking, string $method): Payment
    {
        $methods = $this->gateway->availableMethods();

        if (! array_key_exists($method, $methods)) {
            throw ValidationException::withMessages([
                'metode' => 'Metode pembayaran tidak dikenali oleh payment gateway.',
            ]);
        }

        $payment = DB::transaction(function () use ($booking, $method) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($locked->status, [Booking::STATUS_WAITING_PAYMENT, Booking::STATUS_FAILED], true)) {
                throw ValidationException::withMessages([
                    'metode' => 'Pembayaran belum dapat dilakukan pada status pesanan saat ini.',
                ]);
            }

            $pending = $locked->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->latest()
                ->first();

            if ($pending) {
                if ($pending->method === $method) {
                    return $pending;
                }

                throw ValidationException::withMessages([
                    'metode' => 'Masih ada tagihan pending dengan metode '.$pending->methodLabel().'. Selesaikan atau batalkan tagihan tersebut terlebih dahulu.',
                ]);
            }

            $transaction = $this->gateway->createTransaction($locked, $method);

            return Payment::query()->create([
                'booking_id' => $locked->id,
                'method' => $method,
                'external_id' => $transaction['external_id'],
                'amount' => $locked->total,
                'status' => Payment::STATUS_PENDING,
                'gateway_response' => $transaction,
            ]);
        });

        return $payment;
    }

    /**
     * @return array<string, array{label:string, fee:int|float, fee_type:string, expires_minutes:int|null}>
     */
    public function availableMethods(): array
    {
        return $this->gateway->availableMethods();
    }

    public function supportsSimulation(): bool
    {
        return $this->gateway->supportsSimulation();
    }

    /**
     * Ambil status terbaru dari gateway lalu sinkronkan ke database.
     */
    public function refreshPayment(Payment $payment): void
    {
        $this->applyGatewayData($payment, $this->gateway->getTransaction($payment->external_id));
    }

    /**
     * Simulasi perubahan status (khusus demo).
     */
    public function simulatePayment(Payment $payment, string $status, ?string $reason = null): void
    {
        if (! $this->gateway->supportsSimulation()) {
            throw ValidationException::withMessages([
                'payment' => 'Simulasi status tidak didukung oleh gateway yang aktif.',
            ]);
        }

        $this->applyGatewayData($payment, $this->gateway->simulate($payment->external_id, $status, $reason));
    }

    public function cancelPayment(Payment $payment): void
    {
        $this->applyGatewayData($payment, $this->gateway->cancel($payment->external_id));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyGatewayData(Payment $payment, array $data): void
    {
        $payment->refresh();

        $payment->update([
            'gateway_response' => array_merge($payment->gateway_response ?? [], [
                'status_raw' => $data['status'] ?? null,
                'fee' => (int) ($data['fee'] ?? $payment->gateway_response['fee'] ?? 0),
                'total_amount' => (int) ($data['total_amount'] ?? $payment->gateway_response['total_amount'] ?? $payment->amount),
                'instructions' => $data['instructions'] ?? $payment->gateway_response['instructions'] ?? [],
                'expires_at' => $data['expires_at'] ?? $payment->gateway_response['expires_at'] ?? null,
                'last_synced_at' => now()->toIso8601String(),
                'gateway_detail' => $data['raw'] ?? [],
            ]),
        ]);

        $status = $this->mapGatewayStatus($data['status'] ?? null);
        $amount = isset($data['amount']) ? (int) $data['amount'] : null;

        match ($status) {
            Payment::STATUS_SUCCESS => $this->markSuccess($payment, $amount),
            Payment::STATUS_FAILED, Payment::STATUS_EXPIRED, Payment::STATUS_CANCELLED => $this->markFailed($payment, $status),
            default => null,
        };
    }

    private function mapGatewayStatus(?string $status): ?string
    {
        return match (strtolower((string) $status)) {
            'paid', 'success', 'succeeded' => Payment::STATUS_SUCCESS,
            'failed' => Payment::STATUS_FAILED,
            'expired' => Payment::STATUS_EXPIRED,
            'cancelled', 'canceled' => Payment::STATUS_CANCELLED,
            'pending' => Payment::STATUS_PENDING,
            default => null,
        };
    }

    public function markSuccess(Payment $payment, ?int $amount = null): void
    {
        $booking = DB::transaction(function () use ($payment, $amount) {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->status === Payment::STATUS_SUCCESS) {
                return null;
            }

            if (in_array($lockedPayment->status, [Payment::STATUS_EXPIRED, Payment::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Tagihan sudah berstatus final ('.$lockedPayment->statusLabel().') dan tidak dapat dibayar.',
                ]);
            }

            if ($amount !== null && (int) $amount !== $lockedPayment->amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran tidak sesuai dengan tagihan.',
                ]);
            }

            $lockedPayment->update([
                'status' => Payment::STATUS_SUCCESS,
                'paid_at' => now(),
            ]);

            $booking = Booking::query()->lockForUpdate()->findOrFail($lockedPayment->booking_id);

            if (! in_array($booking->status, [Booking::STATUS_WAITING_PAYMENT, Booking::STATUS_FAILED], true)
                && $booking->status !== Booking::STATUS_PAID) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan tidak berada pada status yang dapat dibayar.',
                ]);
            }

            if ($booking->status !== Booking::STATUS_PAID) {
                $booking->update(['status' => Booking::STATUS_PAID]);
            }

            return $booking->fresh(['customer', 'tenant.user', 'costume']);
        });

        if ($booking) {
            $this->notifications->send(
                $booking->customer,
                'Pembayaran Berhasil',
                "Pembayaran untuk pesanan {$booking->booking_code} berhasil. Pesanan siap diproses oleh tenant.",
                route('orders.show', $booking)
            );

            $this->notifications->send(
                $booking->tenant->user,
                'Pembayaran Diterima',
                "Pembayaran pesanan {$booking->booking_code} telah diterima. Siapkan kostum untuk disewa.",
                route('tenant.orders.index')
            );
        }
    }

    public function markFailed(Payment $payment, string $status = Payment::STATUS_FAILED): void
    {
        $booking = DB::transaction(function () use ($payment, $status) {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            // Hanya proses transisi dari pending agar notifikasi tidak terkirim ganda.
            if ($lockedPayment->status !== Payment::STATUS_PENDING) {
                return null;
            }

            $finalStatus = in_array($status, [Payment::STATUS_FAILED, Payment::STATUS_EXPIRED, Payment::STATUS_CANCELLED], true)
                ? $status
                : Payment::STATUS_FAILED;

            $lockedPayment->update(['status' => $finalStatus]);

            $booking = Booking::query()->lockForUpdate()->findOrFail($lockedPayment->booking_id);

            if ($booking->status === Booking::STATUS_WAITING_PAYMENT) {
                $booking->update(['status' => Booking::STATUS_FAILED]);
            }

            return $booking->fresh(['customer', 'tenant.user']);
        });

        if ($booking) {
            $this->notifications->send(
                $booking->customer,
                'Pembayaran Gagal',
                "Pembayaran untuk pesanan {$booking->booking_code} gagal atau kedaluwarsa. Silakan coba lagi.",
                route('payment.show', $booking)
            );

            $this->notifications->send(
                $booking->tenant->user,
                'Pembayaran Pesanan Gagal',
                "Pembayaran pesanan {$booking->booking_code} gagal. Menunggu pembayaran ulang dari customer.",
                route('tenant.orders.index')
            );
        }
    }

    public function markSuccessManually(Booking $booking, ?string $note = null): Payment
    {
        $payment = DB::transaction(function () use ($booking, $note) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($locked->status, [Booking::STATUS_WAITING_PAYMENT, Booking::STATUS_FAILED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran hanya dapat diverifikasi pada pesanan yang menunggu pembayaran atau gagal.',
                ]);
            }

            $payment = $locked->payments()->where('status', Payment::STATUS_SUCCESS)->first();

            if (! $payment) {
                $payment = $locked->payments()->latest()->first();

                if ($payment) {
                    $payment->update([
                        'status' => Payment::STATUS_SUCCESS,
                        'paid_at' => now(),
                        'gateway_response' => array_merge($payment->gateway_response ?? [], [
                            'manual_verification' => true,
                            'note' => $note,
                        ]),
                    ]);
                } else {
                    $payment = Payment::query()->create([
                        'booking_id' => $locked->id,
                        'method' => 'transfer',
                        'external_id' => 'MANUAL-'.now()->format('YmdHis').'-'.$locked->id,
                        'amount' => $locked->total,
                        'status' => Payment::STATUS_SUCCESS,
                        'paid_at' => now(),
                        'gateway_response' => [
                            'manual_verification' => true,
                            'note' => $note,
                        ],
                    ]);
                }
            }

            $locked->update(['status' => Booking::STATUS_PAID]);

            return $payment;
        });

        $booking->refresh()->loadMissing(['customer', 'tenant.user']);
        $this->notifications->send(
            $booking->customer,
            'Pembayaran Diverifikasi Admin',
            "Pembayaran pesanan {$booking->booking_code} telah diverifikasi secara manual oleh admin.",
            route('orders.show', $booking)
        );
        $this->notifications->send(
            $booking->tenant->user,
            'Pembayaran Diverifikasi Admin',
            "Pembayaran pesanan {$booking->booking_code} telah diverifikasi. Siapkan kostum.",
            route('tenant.orders.index')
        );

        return $payment;
    }

    public function notifyPreparing(Booking $booking): void
    {
        $this->notifications->send(
            $booking->customer,
            'Kostum Sedang Disiapkan',
            "Tenant sedang menyiapkan kostum untuk pesanan {$booking->booking_code}.",
            route('orders.show', $booking)
        );

        Log::info('Tenant preparing booking', ['booking_id' => $booking->id]);
    }

    public function platformCommissionPercent(): float
    {
        return (float) Setting::get('platform_commission_percent', config('cosplayin.commission_percent', 10));
    }
}
