<?php

namespace App\Services\Payment\Tls;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Client HTTP untuk API simulasi payment gateway.
 *
 * Tanggung jawab:
 * - login dan menyimpan Bearer token di cache;
 * - otomatis login ulang satu kali bila menerima 401;
 * - membungkus seluruh endpoint payment gateway.
 */
class TlsPaymentClient
{
    private string $baseUrl;

    private ?string $email;

    private ?string $password;

    private string $deviceName;

    private int $timeout;

    /**
     * @param  array<string, mixed>|null  $config
     */
    public function __construct(?array $config = null)
    {
        $config ??= config('cosplayin.payment.tls', []);

        // Base URL diakhiri "/" agar path relatif tetap mempertahankan /webapi/api.
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/').'/';
        $this->email = $config['email'] ?? null;
        $this->password = $config['password'] ?? null;
        $this->deviceName = (string) ($config['device_name'] ?? 'cosplayin');
        $this->timeout = (int) ($config['timeout'] ?? 15);
    }

    /**
     * Ambil token dari cache, atau login bila belum ada/kedaluwarsa.
     */
    public function token(bool $force = false): string
    {
        $cacheKey = $this->tokenCacheKey();

        if (! $force && is_string($cached = Cache::get($cacheKey)) && $cached !== '') {
            return $cached;
        }

        $data = $this->login();
        $token = $data['access_token'] ?? null;

        if (! is_string($token) || $token === '') {
            throw new TlsPaymentException('Respons login payment gateway tidak berisi access token.');
        }

        $expiresAt = isset($data['expires_at'])
            ? Carbon::parse($data['expires_at'])->subMinute()
            : now()->addMinutes(55);

        if ($expiresAt->isPast()) {
            $expiresAt = now()->addMinute();
        }

        Cache::put($cacheKey, $token, $expiresAt);

        return $token;
    }

    /**
     * @return array<string, mixed>
     */
    public function login(): array
    {
        $this->assertConfigured();

        return $this->send('POST', 'login', [
            'email' => $this->email,
            'password' => $this->password,
            'device_name' => $this->deviceName,
        ], authenticated: false);
    }

    /**
     * @return array<string, mixed>
     */
    public function me(): array
    {
        return $this->send('GET', 'me');
    }

    public function logout(): void
    {
        try {
            $this->send('POST', 'logout');
        } finally {
            $this->forgetToken();
        }
    }

    /**
     * @return array<int|string, mixed>
     */
    public function paymentMethods(): array
    {
        return $this->send('GET', 'payment-methods');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createPayment(array $payload): array
    {
        return $this->send('POST', 'payments', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function payment(string $reference): array
    {
        return $this->send('GET', 'payments/'.rawurlencode($reference));
    }

    /**
     * @param  array{status?:string, per_page?:int}  $filters
     * @return array<string, mixed>
     */
    public function payments(array $filters = []): array
    {
        return $this->send('GET', 'payments', array_filter($filters, fn ($value) => $value !== null && $value !== ''));
    }

    /**
     * @return array<string, mixed>
     */
    public function simulate(string $reference, string $status, ?string $reason = null): array
    {
        $payload = ['status' => $status];

        if ($reason !== null && $reason !== '') {
            $payload['reason'] = $reason;
        }

        return $this->send('POST', 'payments/'.rawurlencode($reference).'/simulate', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(string $reference): array
    {
        return $this->send('POST', 'payments/'.rawurlencode($reference).'/cancel');
    }

    public function forgetToken(): void
    {
        Cache::forget($this->tokenCacheKey());
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '/'
            && is_string($this->email) && $this->email !== ''
            && is_string($this->password) && $this->password !== '';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function send(
        string $method,
        string $path,
        array $data = [],
        bool $authenticated = true,
        bool $retryOnUnauthorized = true,
    ): array {
        $retried = false;

        while (true) {
            try {
                $request = Http::baseUrl($this->baseUrl)
                    ->acceptJson()
                    ->asJson()
                    ->timeout($this->timeout);

                if ($authenticated) {
                    $request = $request->withToken($this->token());
                }

                $response = strtoupper($method) === 'GET'
                    ? $request->get($path, $data)
                    : $request->send($method, $path, ['json' => $data]);
            } catch (ConnectionException $exception) {
                throw new TlsPaymentException(
                    'Tidak dapat terhubung ke payment gateway. Periksa koneksi internet lalu coba lagi.',
                    previous: $exception
                );
            }

            // Token bisa saja dicabut/diganti: login ulang satu kali.
            if ($authenticated && $response->status() === 401 && $retryOnUnauthorized && ! $retried) {
                $retried = true;
                $this->forgetToken();

                continue;
            }

            if ($response->successful()) {
                $json = $response->json();

                if (! is_array($json)) {
                    return [];
                }

                return array_key_exists('data', $json) && is_array($json['data']) ? $json['data'] : $json;
            }

            throw TlsPaymentException::fromResponse($response);
        }
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new TlsPaymentException('Kredensial payment gateway belum diisi. Lengkapi TLS_PAYMENT_EMAIL dan TLS_PAYMENT_PASSWORD di .env.');
        }
    }

    private function tokenCacheKey(): string
    {
        return 'tls-payment-token:'.sha1($this->baseUrl.'|'.$this->email.'|'.$this->deviceName);
    }
}
