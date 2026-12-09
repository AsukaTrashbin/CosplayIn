<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentStoreRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\Payment\Tls\TlsPaymentException;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function show(Booking $booking, PaymentService $paymentService): View
    {
        $this->authorize('view', $booking);

        $booking->load(['costume.images', 'tenant', 'payments']);

        $latestPayment = $booking->payments()->latest()->first();
        $methodsError = null;

        try {
            $methods = $paymentService->availableMethods();
        } catch (TlsPaymentException $exception) {
            // Tetap tampilkan halaman dengan daftar metode cadangan.
            $methods = (array) config('cosplayin.payment.tls.fallback_methods', []);
            $methodsError = $exception->getMessage();
        }

        return view('pembayaran.show', [
            'booking' => $booking,
            'latestPayment' => $latestPayment,
            'methods' => $methods,
            'methodsError' => $methodsError,
            'bankAccounts' => config('cosplayin.bank_accounts'),
            'allowMockSuccess' => (bool) config('cosplayin.payment.mock.allow_mock_success'),
            'allowSimulation' => (bool) config('cosplayin.payment.tls.allow_simulate') && $paymentService->supportsSimulation(),
        ]);
    }

    public function store(PaymentStoreRequest $request, Booking $booking, PaymentService $paymentService): RedirectResponse
    {
        $this->authorize('view', $booking);

        if ($booking->customer_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $payment = $paymentService->createForBooking($booking, $request->validated()['metode']);
        } catch (TlsPaymentException $exception) {
            return back()
                ->withInput()
                ->withErrors(['metode' => $exception->getMessage()]);
        }

        return redirect()
            ->route('payment.show', $booking)
            ->with('success', 'Instruksi pembayaran dibuat. ID transaksi: '.$payment->external_id);
    }

    /**
     * Cek status terbaru ke payment gateway (tombol "Cek status").
     */
    public function refresh(Booking $booking, PaymentService $paymentService): RedirectResponse
    {
        $this->authorize('view', $booking);

        $payment = $booking->payments()->latest()->first();

        if (! $payment) {
            return back()->withErrors(['payment' => 'Belum ada tagihan pembayaran untuk pesanan ini.']);
        }

        try {
            $paymentService->refreshPayment($payment);
        } catch (TlsPaymentException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return back()->with('success', 'Status pembayaran diperbarui: '.$payment->fresh()->statusLabel().'.');
    }

    /**
     * Simulasi status pembayaran untuk demo.
     */
    public function simulate(Request $request, Booking $booking, PaymentService $paymentService): RedirectResponse
    {
        $this->authorize('view', $booking);

        abort_unless(
            (bool) config('cosplayin.payment.tls.allow_simulate') && $paymentService->supportsSimulation(),
            403
        );

        $data = $request->validate([
            'status' => ['required', 'in:paid,failed,expired'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = $booking->payments()->where('status', Payment::STATUS_PENDING)->latest()->first();

        if (! $payment) {
            return back()->withErrors(['payment' => 'Tidak ada tagihan pending yang bisa disimulasikan.']);
        }

        try {
            $paymentService->simulatePayment($payment, $data['status'], $data['reason'] ?? null);
        } catch (TlsPaymentException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return back()->with('success', 'Simulasi pembayaran diproses. Status tagihan: '.$payment->fresh()->statusLabel().'.');
    }

    /**
     * Batalkan tagihan yang masih pending.
     */
    public function cancel(Booking $booking, PaymentService $paymentService): RedirectResponse
    {
        $this->authorize('view', $booking);

        $payment = $booking->payments()->where('status', Payment::STATUS_PENDING)->latest()->first();

        if (! $payment) {
            return back()->withErrors(['payment' => 'Tidak ada tagihan pending yang bisa dibatalkan.']);
        }

        try {
            $paymentService->cancelPayment($payment);
        } catch (TlsPaymentException|ValidationException) {
            // Tagihan mock/lama mungkin tidak dikenal gateway; batalkan secara lokal.
            $paymentService->markFailed($payment, Payment::STATUS_CANCELLED);

            return back()->with('success', 'Tagihan dibatalkan. Silakan pilih metode pembayaran baru.');
        }

        return back()->with('success', 'Tagihan berhasil dibatalkan.');
    }

    /**
     * Endpoint JSON untuk polling status dari halaman pembayaran.
     */
    public function status(Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        $payment = $booking->payments()->latest()->first();

        return response()->json([
            'booking_status' => $booking->status,
            'booking_status_label' => $booking->statusLabel(),
            'payment' => $payment ? [
                'status' => $payment->status,
                'status_label' => $payment->statusLabel(),
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function mockSuccess(Booking $booking, PaymentService $paymentService): RedirectResponse
    {
        $this->authorize('view', $booking);

        abort_unless(config('cosplayin.payment.mock.allow_mock_success'), 403);

        if (! in_array($booking->status, [Booking::STATUS_WAITING_PAYMENT, Booking::STATUS_FAILED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Pesanan tidak dapat dibayar pada status saat ini.',
            ]);
        }

        $payment = $booking->payments()->where('status', Payment::STATUS_PENDING)->latest()->first();

        if (! $payment) {
            $payment = $booking->payments()->create([
                'method' => 'qris',
                'external_id' => 'MOCK-SIM-'.strtoupper(uniqid()),
                'amount' => $booking->total,
                'status' => Payment::STATUS_PENDING,
            ]);
        }

        $paymentService->markSuccess($payment);

        return redirect()
            ->route('orders.show', $booking)
            ->with('success', 'Simulasi pembayaran berhasil. Status pesanan diperbarui.');
    }
}
