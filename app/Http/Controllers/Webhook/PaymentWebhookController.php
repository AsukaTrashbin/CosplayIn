<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payment\PaymentGateway;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentWebhookController extends Controller
{
    public function handle(
        Request $request,
        PaymentGateway $gateway,
        PaymentService $paymentService
    ): JsonResponse {
        // 1. Wajib verifikasi signature dan timestamp (anti replay).
        if (! $gateway->verifySignature($request)) {
            return response()->json(['message' => 'Signature tidak valid atau kedaluwarsa.'], 401);
        }

        $notification = $gateway->parseNotification($request);

        if ($notification['external_id'] === '') {
            return response()->json(['message' => 'Referensi pembayaran tidak ditemukan pada payload.'], 422);
        }

        $payment = Payment::query()
            ->where('external_id', $notification['external_id'])
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'Pembayaran tidak ditemukan.'], 404);
        }

        try {
            if ($notification['status'] === Payment::STATUS_SUCCESS) {
                $paymentService->markSuccess($payment, $notification['amount']);
            } elseif (in_array($notification['status'], [
                Payment::STATUS_FAILED,
                Payment::STATUS_EXPIRED,
                Payment::STATUS_CANCELLED,
            ], true)) {
                $paymentService->markFailed($payment, $notification['status']);
            }
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'Notifikasi tidak dapat diproses.',
                'errors' => $exception->errors(),
            ], 422);
        }

        // Simpan payload terakhir untuk audit.
        $payment->update([
            'gateway_response' => array_merge($payment->gateway_response ?? [], [
                'last_webhook' => $notification['raw'],
                'last_webhook_at' => now()->toIso8601String(),
            ]),
        ]);

        return response()->json([
            'message' => 'Notifikasi pembayaran diterima.',
            'payment_status' => $payment->fresh()->status,
        ]);
    }
}
