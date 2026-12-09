<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingFilterRequest;
use App\Models\Booking;
use App\Models\Setting;
use App\Services\AvailabilityService;
use App\Services\NotificationService;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(BookingFilterRequest $request): View
    {
        $tenant = $request->user()->tenant;
        $filters = $request->validated();

        $bookings = Booking::query()
            ->where('tenant_id', $tenant->id)
            ->with(['user', 'costume'])
            ->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, string $keyword) {
                $query->where(function ($inner) use ($keyword) {
                    $inner->where('booking_code', 'like', '%'.$keyword.'%')
                        ->orWhere('booker_name', 'like', '%'.$keyword.'%')
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$keyword.'%'));
                });
            })
            ->orderByDesc('rental_date')
            ->paginate(15)
            ->withQueryString();

        $selectedBooking = $request->integer('selected') > 0
            ? Booking::query()
                ->where('tenant_id', $tenant->id)
                ->with(['user', 'costume.images', 'costume.category', 'latestPayment', 'returnItem'])
                ->find($request->integer('selected'))
            : null;

        $ktpAvailable = $selectedBooking?->ktp_path
            && Storage::disk('local')->exists($selectedBooking->ktp_path);

        $base = Booking::query()->where('tenant_id', $tenant->id);

        $counts = [
            'waiting_confirmation' => (clone $base)->where('status', Booking::STATUS_WAITING_CONFIRMATION)->count(),
            'waiting_payment' => (clone $base)->where('status', Booking::STATUS_WAITING_PAYMENT)->count(),
            'rented' => (clone $base)->where('status', Booking::STATUS_RENTED)->count(),
            'due_return' => (clone $base)
                ->where('status', Booking::STATUS_RENTED)
                ->whereDate('return_date', '<=', now()->toDateString())
                ->count(),
            'completed' => (clone $base)->where('status', Booking::STATUS_COMPLETED)->count(),
        ];

        return view('tenant.pesanan.index', [
            'bookings' => $bookings,
            'filters' => $filters,
            'counts' => $counts,
            'statusOptions' => Booking::statusOptions(),
            'selectedBooking' => $selectedBooking,
            'ktpAvailable' => $ktpAvailable,
            'lateFeePerDay' => (int) Setting::get('late_fee_per_day', config('cosplayin.late_fee.per_day', 50000)),
        ]);
    }

    public function show(Booking $booking, PaymentService $paymentService): View
    {
        $this->authorize('view', $booking);

        $booking->load([
            'user',
            'costume.images',
            'costume.category',
            'latestPayment',
            'statusHistory',
            'returnItem',
        ]);
        $ktpAvailable = $booking->ktp_path && Storage::disk('local')->exists($booking->ktp_path);

        $isCancelled = in_array($booking->status, [
            Booking::STATUS_REJECTED,
            Booking::STATUS_FAILED,
        ], true);

        $currentStep = match ($booking->status) {
            Booking::STATUS_WAITING_CONFIRMATION => 1,
            Booking::STATUS_WAITING_PAYMENT, Booking::STATUS_FAILED => 3,
            Booking::STATUS_PAID,
            Booking::STATUS_READY_TO_PROCESS,
            Booking::STATUS_RENTED => 4,
            Booking::STATUS_RETURNED,
            Booking::STATUS_COMPLETED => 5,
            default => 1,
        };

        return view('tenant.pesanan.show', compact('booking', 'currentStep', 'isCancelled', 'ktpAvailable'));
    }

    public function markReady(Booking $booking, NotificationService $notifications): RedirectResponse
    {
        $this->authorize('manage', $booking);

        DB::transaction(function () use ($booking) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->status !== Booking::STATUS_PAID) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan harus berstatus dibayar sebelum ditandai siap diproses.',
                ]);
            }

            $locked->update(['status' => Booking::STATUS_READY_TO_PROCESS]);
        });

        $booking->refresh()->loadMissing(['customer']);
        $notifications->send(
            $booking->customer,
            'Kostum Sedang Disiapkan',
            "Tenant sedang menyiapkan kostum untuk pesanan {$booking->booking_code}.",
            route('orders.show', $booking)
        );

        return back()->with('success', 'Pesanan ditandai siap diproses.');
    }

    public function markRented(Booking $booking, NotificationService $notifications): RedirectResponse
    {
        $this->authorize('manage', $booking);

        DB::transaction(function () use ($booking) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($locked->status, [Booking::STATUS_PAID, Booking::STATUS_READY_TO_PROCESS], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan belum dapat ditandai sedang disewa.',
                ]);
            }

            $locked->update(['status' => Booking::STATUS_RENTED]);
        });

        $booking->refresh()->loadMissing(['customer']);
        $notifications->send(
            $booking->customer,
            'Kostum Sedang Disewa',
            "Pesanan {$booking->booking_code} telah diserahkan/dikirim. Selamat menggunakan kostum.",
            route('orders.show', $booking)
        );

        return back()->with('success', 'Pesanan ditandai sedang disewa.');
    }

    public function markReturned(
        Booking $booking,
        AvailabilityService $availability,
        NotificationService $notifications
    ): RedirectResponse {
        $this->authorize('manage', $booking);

        DB::transaction(function () use ($booking, $availability) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($locked->status, [Booking::STATUS_PAID, Booking::STATUS_RENTED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan ini belum dapat ditandai sudah dikembalikan.',
                ]);
            }

            $locked->update(['status' => Booking::STATUS_COMPLETED]);
            $availability->releaseForBooking($locked);
        });

        $booking->refresh()->loadMissing(['customer']);
        $notifications->send(
            $booking->customer,
            'Kostum Sudah Dikembalikan',
            "Tenant menandai pesanan {$booking->booking_code} sudah dikembalikan. Terima kasih sudah menyewa.",
            route('orders.show', $booking)
        );

        return back()->with('success', 'Pesanan ditandai sudah dikembalikan.');
    }
}
