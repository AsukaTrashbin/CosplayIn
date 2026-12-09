<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\Tls\TlsPaymentClient;
use App\Services\Payment\Tls\TlsPaymentException;
use App\Services\Payment\TlsPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesCosplayData;
use Tests\TestCase;

class TlsPaymentIntegrationTest extends TestCase
{
    use CreatesCosplayData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cosplayin.payment.gateway' => 'tls',
            'cosplayin.payment.tls.base_url' => 'https://payment.test/webapi/api',
            'cosplayin.payment.tls.email' => 'merchant@example.test',
            'cosplayin.payment.tls.password' => 'secret',
            'cosplayin.payment.tls.device_name' => 'cosplayin-test',
            'cosplayin.payment.tls.callback_url' => 'https://app.example.test/webhook/payment',
            'cosplayin.payment.tls.webhook_secret' => 'webhook-secret-test',
            'cosplayin.payment.tls.allow_simulate' => true,
        ]);
    }

    public function test_client_logs_in_and_creates_payment_with_unique_order_id(): void
    {
        $this->fakeGateway(function (Request $request) {
            if (str_ends_with($request->url(), '/login')) {
                return Http::response(['data' => [
                    'access_token' => 'token-abc',
                    'expires_at' => now()->addDay()->toIso8601String(),
                ]]);
            }

            if (str_ends_with($request->url(), '/payments')) {
                return Http::response(['data' => [
                    'reference' => 'REF-001',
                    'status' => 'pending',
                    'amount' => 425000,
                    'fee' => 4000,
                    'total_amount' => 429000,
                    'payment_instruction' => ['va_number' => '1234567890'],
                    'expires_at' => now()->addDay()->toIso8601String(),
                ]], 201);
            }

            return Http::response(['message' => 'Not found'], 404);
        });

        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $booking = $this->createBooking($customer, $tenant, $this->createCostume($tenant));

        $transaction = app(PaymentGateway::class)->createTransaction($booking, 'va_bca');

        $this->assertSame('REF-001', $transaction['external_id']);
        $this->assertSame(425000, $transaction['amount']);
        $this->assertSame(429000, $transaction['total_amount']);

        Http::assertSent(function (Request $request) use ($booking) {
            if (! str_ends_with($request->url(), '/payments')) {
                return false;
            }

            return $request['amount'] === $booking->total
                && str_starts_with($request['order_id'], $booking->booking_code)
                && $request['method'] === 'va_bca'
                && $request['callback_url'] === 'https://app.example.test/webhook/payment';
        });
    }

    public function test_client_relogins_once_when_token_is_rejected(): void
    {
        $loginCount = 0;
        $paymentCount = 0;

        $this->fakeGateway(function (Request $request) use (&$loginCount, &$paymentCount) {
            if (str_ends_with($request->url(), '/login')) {
                $loginCount++;

                return Http::response(['data' => [
                    'access_token' => 'token-'.$loginCount,
                    'expires_at' => now()->addDay()->toIso8601String(),
                ]]);
            }

            if (str_ends_with($request->url(), '/payments')) {
                $paymentCount++;

                if ($paymentCount === 1) {
                    return Http::response(['message' => 'Unauthenticated'], 401);
                }

                return Http::response(['data' => ['reference' => 'REF-RETRY', 'status' => 'pending', 'amount' => 10000]], 201);
            }

            return Http::response([], 404);
        });

        $client = new TlsPaymentClient(config('cosplayin.payment.tls'));
        $result = $client->createPayment(['order_id' => 'INV-1', 'amount' => 10000, 'method' => 'qris']);

        $this->assertSame('REF-RETRY', $result['reference']);
        $this->assertSame(2, $loginCount);
        $this->assertSame(2, $paymentCount);
    }

    public function test_gateway_maps_error_codes_to_user_friendly_messages(): void
    {
        $this->fakeGateway(fn (Request $request) => str_ends_with($request->url(), '/login')
            ? Http::response(['data' => ['access_token' => 'token', 'expires_at' => now()->addDay()->toIso8601String()]])
            : Http::response(['message' => 'Duplicate order_id'], 409));

        $client = new TlsPaymentClient(config('cosplayin.payment.tls'));

        try {
            $client->createPayment(['order_id' => 'INV-DUP', 'amount' => 10000, 'method' => 'qris']);
            $this->fail('Exception seharusnya dilempar.');
        } catch (TlsPaymentException $exception) {
            $this->assertSame(409, $exception->status);
            $this->assertStringContainsString('Order ID', $exception->getMessage());
        }
    }

    public function test_webhook_with_valid_signature_marks_booking_as_paid(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $booking = $this->createBooking($customer, $tenant, $this->createCostume($tenant));

        $payment = Payment::query()->create([
            'booking_id' => $booking->id,
            'method' => 'va_bca',
            'external_id' => 'REF-WEBHOOK',
            'amount' => $booking->total,
            'status' => Payment::STATUS_PENDING,
        ]);

        $payload = [
            'event' => 'payment.paid',
            'data' => [
                'reference' => 'REF-WEBHOOK',
                'status' => 'paid',
                'amount' => $booking->total,
                'total_amount' => $booking->total + 4000,
            ],
            'sent_at' => now()->toIso8601String(),
        ];

        $body = json_encode($payload);
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'webhook-secret-test');

        $this->call('POST', route('webhook.payment'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => $signature,
            'HTTP_X_SIGNATURE_TIMESTAMP' => $timestamp,
        ], $body)->assertOk()->assertJson(['payment_status' => Payment::STATUS_SUCCESS]);

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->fresh()->status);
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
    }

    public function test_webhook_rejects_stale_timestamp(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $booking = $this->createBooking($customer, $tenant, $this->createCostume($tenant));

        Payment::query()->create([
            'booking_id' => $booking->id,
            'method' => 'va_bca',
            'external_id' => 'REF-STALE',
            'amount' => $booking->total,
            'status' => Payment::STATUS_PENDING,
        ]);

        $payload = ['event' => 'payment.paid', 'data' => ['reference' => 'REF-STALE', 'status' => 'paid', 'amount' => $booking->total]];
        $body = json_encode($payload);
        $timestamp = (string) now()->subMinutes(10)->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'webhook-secret-test');

        $this->call('POST', route('webhook.payment'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => $signature,
            'HTTP_X_SIGNATURE_TIMESTAMP' => $timestamp,
        ], $body)->assertStatus(401);

        $this->assertSame(Booking::STATUS_WAITING_PAYMENT, $booking->fresh()->status);
    }

    public function test_payment_methods_are_normalized(): void
    {
        $this->fakeGateway(fn (Request $request) => str_ends_with($request->url(), '/login')
            ? Http::response(['data' => ['access_token' => 'token', 'expires_at' => now()->addDay()->toIso8601String()]])
            : Http::response(['data' => [
                ['code' => 'va_bca', 'name' => 'BCA Virtual Account', 'fee' => 4000, 'fee_type' => 'fixed', 'expires_minutes' => 1440],
                ['code' => 'qris', 'name' => 'QRIS', 'fee' => 0.7, 'fee_type' => 'percent', 'expires_minutes' => 15],
            ]]));

        $gateway = app(PaymentGateway::class);
        $this->assertInstanceOf(TlsPaymentGateway::class, $gateway);

        $methods = $gateway->availableMethods();

        $this->assertSame('BCA Virtual Account', $methods['va_bca']['label']);
        $this->assertSame('percent', $methods['qris']['fee_type']);
        $this->assertSame(15, $methods['qris']['expires_minutes']);
    }

    private function fakeGateway(callable $handler): void
    {
        Http::fake($handler);
    }
}
