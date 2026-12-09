<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = $request->user()->tenant;

        $totalUsers = Booking::query()
            ->where('tenant_id', $tenant->id)
            ->distinct('customer_id')
            ->count('customer_id');

        $totalCostumes = $tenant->costumes()->count();

        $revenue = Payment::query()
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereHas('booking', fn ($q) => $q->where('tenant_id', $tenant->id))
            ->sum('amount');

        $commissionPercent = (float) Setting::get('platform_commission_percent', config('cosplayin.commission_percent', 10));
        $earnings = (int) round($revenue * (1 - ($commissionPercent / 100)));

        $averageRating = Review::query()
            ->where('target', Review::TARGET_TENANT)
            ->whereHas('booking', fn ($q) => $q->where('tenant_id', $tenant->id))
            ->avg('rating');

        $pendingRequests = Booking::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', Booking::STATUS_WAITING_CONFIRMATION)
            ->count();

        $totalBookings = $tenant->bookings()->count();

        $waitingPayments = Payment::query()
            ->where('status', Payment::STATUS_PENDING)
            ->whereHas('booking', fn ($query) => $query->where('tenant_id', $tenant->id))
            ->count();

        $monthStart = now()->subMonths(5)->startOfMonth();
        $monthlyPayments = Payment::query()
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $monthStart)
            ->whereHas('booking', fn ($query) => $query->where('tenant_id', $tenant->id))
            ->get(['amount', 'paid_at'])
            ->groupBy(fn (Payment $payment) => $payment->paid_at->format('Y-m'))
            ->map(fn ($payments) => (int) $payments->sum('amount'));

        $monthlySales = collect(range(0, 5))->map(function (int $offset) use ($monthStart, $monthlyPayments) {
            $month = $monthStart->copy()->addMonths($offset);

            return [
                'label' => ucfirst($month->locale('id')->translatedFormat('M')),
                'amount' => $monthlyPayments->get($month->format('Y-m'), 0),
            ];
        });

        $maxMonthlySales = max(1, (int) $monthlySales->max('amount'));
        $monthlySales = $monthlySales->map(function (array $month) use ($maxMonthlySales) {
            $month['height'] = max(8, (int) round(($month['amount'] / $maxMonthlySales) * 100));

            return $month;
        });

        $recentBookings = $tenant->bookings()
            ->with(['customer', 'costume'])
            ->latest()
            ->take(5)
            ->get();

        return view('tenant.dashboard', [
            'tenant' => $tenant,
            'totalUsers' => $totalUsers,
            'totalCostumes' => $totalCostumes,
            'revenue' => (int) $revenue,
            'earnings' => $earnings,
            'averageRating' => $averageRating ? round((float) $averageRating, 1) : 0,
            'pendingRequests' => $pendingRequests,
            'totalBookings' => $totalBookings,
            'waitingPayments' => $waitingPayments,
            'monthlySales' => $monthlySales,
            'recentBookings' => $recentBookings,
            'commissionPercent' => $commissionPercent,
        ]);
    }
}
