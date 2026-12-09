<?php

namespace App\Services\Payment;

use App\Models\Booking;
use App\Services\Payment\Tls\TlsPaymentClient;
use App\Services\Payment\Tls\TlsPaymentException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Adapter API simulasi payment gateway (TLS Agritech) ke kontrak PaymentGateway.
 */
class TlsPaymentGateway implements PaymentGateway
{
    public function __construct(
        private readonly TlsPaymentClient $client,
    ) {
    }

    public function name(): string
    {
        return 'tls';
    }

    public function availableMethods(): array
    {
        $raw = $this->client->paymentMethods();
        $items = is_array($raw['methods'] ?? null) ? $raw['methods'] : $raw;
        $methods = [];

        foreach ($items as $key => $item) {
            // API bisa mengembalikan daftar kode saja: ["va_bca", "qris"].
            if (is_string($item)) {
                $item = ['code' => $item];
            }

            if (! is_array($item)) {
                continue;
            }

            $code = (string) ($item['code'] ?? $item['method'] ?? $item['id'] ?? (is_string($key) ? $key : ''));

            if ($code === '') {
                continue;
            }

            $fee = $item['fee'] ?? $item['fee_amount'] ?? 0;
            $feeType = strtolower((string) ($item['fee_type'] ?? 'fixed'));

            if (isset($item['fee_percent'])) {
                $fee = $item['fee_percent'];
                $feeType = 'percent';
            }

            $expires = $item['expires_minutes']
                ?? $item['expiry_minutes']
                ?? $item['expires_in_minutes']
                ?? $item['expiry']
                ?? null;

            $methods[$code] = [
                'label' => (string) ($item['name'] ?? $item['label'] ?? $item['title'] ?? strtoupper($code)),
                'fee' => is_numeric($fee) ? (float) $fee : 0,
                'fee_type' => in_array($feeType, ['percent', 'percentage'], true) ? 'percent' : 'fixed',
                'expires_minutes' => is_numeric($expires) ? (int) $expires : null,
            ];
        }

        return $methods !== [] ? $methods : $this->fallbackMethods();
    }

    public function createTransaction(Booking $booking, string $method): array
    {
        $customerEmail = $booking->customer?->email;

        if (! is_string($customerEmail) || $customerEmail === '') {
            throw ValidationException::withMessages([
                'metode' => 'Email customer wajib tersedia untuk membuat tagihan pembayaran.',
            ]);
        }

        if ($booking->total < 10000 || $booking->total > 100000000) {
            throw ValidationException::withMessages([
                'metode' => 'Nominal tagihan harus antara Rp10.000 dan Rp100.000.000.',
            ]);
        }

        $phone = $this->normalizePhone($booking->phone ?: $booking->customer?->phone);

        if (str_starts_with($method, 'ewallet_') && $phone === null) {
            throw ValidationException::withMessages([
                'metode' => 'Nomor HP customer wajib diisi untuk pembayaran e-wallet.',
            ]);
        }

        $customer = [
            'name' => $booking->booker_name ?: $booking->customer?->name ?: 'Customer',
            'email' => $customerEmail,
        ];

        // Guide API: field phone cukup dikirim untuk e-wallet (format 08xxxxxxxxxx).
        if ($phone !== null) {
            $customer['phone'] = $phone;
        }

        $orderId = $booking->booking_code.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
        $methodInfo = $this->fallbackMethods()[$method] ?? [];

        $payload = [
            'order_id' => $orderId,
            'amount' => (int) $booking->total,
            'method' => $method,
            'description' => 'Pembayaran sewa kostum '.$booking->booking_code,
            'customer' => $customer,
            'metadata' => [
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
            ],
            'expiry_minutes' => (int) ($methodInfo['expires_minutes'] ?? 60),
        ];

        if ($callbackUrl = $this->callbackUrl()) {
            $payload['callback_url'] = $callbackUrl;
        }

        $data = $this->client->createPayment($payload);
        $reference = (string) ($data['reference'] ?? '');

        if ($reference === '') {
            throw new TlsPaymentException('Payment gateway tidak mengembalikan referensi tagihan.');
        }

        return [
            'external_id' => $reference,
            'status' => 'pending',
            'order_id' => $orderId,
            'method_label' => (string) ($data['method_name'] ?? $methodInfo['label'] ?? $method),
            'amount' => (int) ($data['amount'] ?? $booking->total),
            'fee' => (int) ($data['fee'] ?? 0),
            'total_amount' => (int) ($data['total_amount'] ?? $booking->total),
            'instructions' => (array) ($data['payment_instruction'] ?? []),
            'expires_at' => $data['expires_at'] ?? null,
            'raw' => $data,
        ];
    }

    public function getTransaction(string $reference): array
    {
        return $this->normalizeTransaction($this->client->payment($reference));
    }

    public function simulate(string $reference, string $status, ?string $reason = null): array
    {
        $data = $this->client->simulate($reference, $status, $reason);

        try {
            return $this->getTransaction($reference);
        } catch (TlsPaymentException) {
            return $this->normalizeTransaction($data);
        }
    }

    public function cancel(string $reference): array
    {
        $data = $this->client->cancel($reference);

        try {
            return $this->getTransaction($reference);
        } catch (TlsPaymentException) {
            return $this->normalizeTransaction($data);
        }
    }

    public function supportsSimulation(): bool
    {
        return (bool) config('cosplayin.payment.tls.allow_simulate', true);
    }

    public function verifySignature(Request $request): bool
    {
        $secret = (string) config('cosplayin.payment.tls.webhook_secret');

        if ($secret === '') {
            return false;
        }

        $signature = (string) $request->header('X-Signature');
        $timestamp = (string) $request->header('X-Signature-Timestamp');

        if ($signature === '' || $timestamp === '' || ! ctype_digit($timestamp)) {
            return false;
        }

        // Terima timestamp detik maupun milidetik, lalu tolak yang lebih dari 5 menit.
        $seconds = strlen($timestamp) > 10 ? intdiv((int) $timestamp, 1000) : (int) $timestamp;

        if (abs(now()->timestamp - $seconds) > 300) {
            return false;
        }

        $signature = str_starts_with($signature, 'sha256=') ? substr($signature, 7) : $signature;
        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    public function parseNotification(Request $request): array
    {
        $payload = json_decode($request->getContent(), true);
        $payload = is_array($payload) ? $payload : $request->all();

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $event = (string) ($payload['event'] ?? '');
        $status = (string) ($data['status'] ?? '');

        if ($status === '') {
            $status = match ($event) {
                'payment.paid' => 'paid',
                'payment.failed' => 'failed',
                'payment.expired' => 'expired',
                'payment.cancelled', 'payment.canceled' => 'cancelled',
                default => 'pending',
            };
        }

        return [
            'external_id' => (string) ($data['reference'] ?? ''),
            'status' => $this->mapStatus($status),
            'amount' => isset($data['amount']) ? (int) $data['amount'] : null,
            'raw' => $payload,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeTransaction(array $data): array
    {
        return [
            'external_id' => (string) ($data['reference'] ?? ''),
            'status' => $this->mapStatus((string) ($data['status'] ?? 'pending')),
            'amount' => isset($data['amount']) ? (int) $data['amount'] : null,
            'fee' => isset($data['fee']) ? (int) $data['fee'] : null,
            'total_amount' => isset($data['total_amount']) ? (int) $data['total_amount'] : null,
            'instructions' => (array) ($data['payment_instruction'] ?? []),
            'expires_at' => $data['expires_at'] ?? null,
            'raw' => $data,
        ];
    }

    private function mapStatus(string $status): string
    {
        return match (strtolower($status)) {
            'paid', 'success', 'succeeded' => 'success',
            'failed' => 'failed',
            'expired' => 'expired',
            'cancelled', 'canceled' => 'cancelled',
            default => 'pending',
        };
    }

    private function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '8')) {
            return '0'.$digits;
        }

        return $digits;
    }

    /**
     * @return array<string, array{label:string, fee:int|float, fee_type:string, expires_minutes:int|null}>
     */
    private function fallbackMethods(): array
    {
        return (array) config('cosplayin.payment.tls.fallback_methods', []);
    }

    /**
     * Callback webhook harus URL publik. Saat development, isi
     * TLS_PAYMENT_CALLBACK_URL dengan URL tunnel (ngrok/cloudflared).
     */
    private function callbackUrl(): ?string
    {
        $configured = trim((string) config('cosplayin.payment.tls.callback_url'));

        if ($configured !== '') {
            return $configured;
        }

        $url = route('webhook.payment');
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($host === '') {
            return null;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test')) {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }

        return $url;
    }
}
