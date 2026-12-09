<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $tenantId = $request->user()->tenant->id;
        $showAll = $request->boolean('all');

        $payments = Payment::query()
            ->whereHas('booking', fn ($query) => $query->where('tenant_id', $tenantId))
            ->with(['booking.customer', 'booking.costume'])
            ->when(! $showAll, fn ($query) => $query->where('status', Payment::STATUS_PENDING))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $base = Payment::query()->whereHas('booking', fn ($query) => $query->where('tenant_id', $tenantId));

        return view('tenant.pembayaran.index', [
            'payments' => $payments,
            'showAll' => $showAll,
            'counts' => [
                'pending' => (clone $base)->where('status', Payment::STATUS_PENDING)->count(),
                'paid' => (clone $base)->where('status', Payment::STATUS_SUCCESS)->count(),
                'failed' => (clone $base)->whereIn('status', [Payment::STATUS_FAILED, Payment::STATUS_EXPIRED])->count(),
            ],
        ]);
    }
}
