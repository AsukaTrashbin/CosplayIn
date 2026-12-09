<?php

namespace App\Services\Payment;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Implementasi mock untuk pengembangan tanpa kredensial gateway.
 */
class MockPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'mock';
    }

    public function availableMethods(): array
    {
        return [
            'transfer' => ['label' => 'Transfer Bank', 'fee' => 0, 'fee_type' => 'fixed', 'expires_minutes' => null],
            'ewallet' => ['label' => 'E-Wallet', 'fee' => 0, 'fee_type' => 'fixed', 'expires_minutes' => null],
            'qris' => ['label' => 'QRIS', 'fee' => 0, 'fee_type' => 'fixed', 'expires_minutes' => null],
        ];
    }

    public function createTransaction(Booking $booking, string $method): array
    {
        return [
            'external_id' => 'MOCK-'.strtoupper(Str::random(16)),
            'status' => 'pending',
            'instructions' => [
                'booking_code' => $booking->booking_code,
                'method' => $method,
                'message' => 'Pembayaran mock. Gunakan webhook atau tombol simulasi untuk menyelesaikan pembayaran.',
            ],
        ];
    }

    public function getTransaction(string $reference): array
    {
        return ['external_id' => $reference, 'status' => 'pending', 'raw' => []];
    }

    public function simulate(string $reference, string $status, ?string $reason = null): array
    {
        throw ValidationException::withMessages([
            'payment' => 'Simulasi gateway tidak tersedia pada driver mock. Gunakan tombol simulasi pembayaran berhasil.',
        ]);
    }

    public function cancel(string $reference): array
    {
        throw ValidationException::withMessages([
            'payment' => 'Pembatalan tagihan tidak tersedia pada driver mock.',
        ]);
    }

    public function supportsSimulation(): bool
    {
        return false;
    }

    public function verifySignature(Request $request): bool
    {
        $signature = (string) ($request->header('X-Mock-Signature') ?: $request->input('signature', ''));
        $expected = $this->signature(
            (string) $request->input('external_id'),
            (string) $request->input('status')
        );

        return $signature !== '' && hash_equals($expected, $signature);
    }

    public function parseNotification(Request $request): array
    {
        return [
            'external_id' => (string) $request->input('external_id'),
            'status' => (string) $request->input('status'),
            'amount' => $request->input('amount') !== null ? (int) $request->input('amount') : null,
            'raw' => $request->all(),
        ];
    }

    public function signature(string $externalId, string $status): string
    {
        return hash_hmac(
            'sha256',
            $externalId.'|'.$status,
            (string) config('cosplayin.payment.mock.key')
        );
    }
}
