<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Costume;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $bulan = $request->string('bulan')->toString();

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $period = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $periodStart = $period->copy()->startOfMonth();
        $periodEnd = $period->copy()->endOfMonth();
        $previousStart = $period->copy()->subMonthNoOverflow()->startOfMonth();
        $previousEnd = $period->copy()->subMonthNoOverflow()->endOfMonth();

        $currentUsers = User::query()
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->count();
        $previousUsers = User::query()
            ->whereBetween('created_at', [$previousStart, $previousEnd])
            ->count();

        $usersGrowth = $previousUsers > 0
            ? round((($currentUsers - $previousUsers) / $previousUsers) * 100, 1)
            : ($currentUsers > 0 ? 100.0 : 0.0);

        $revenue = (int) Payment::query()
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereBetween('paid_at', [$periodStart, $periodEnd])
            ->sum('amount');

        $commissionPercent = (float) Setting::get('platform_commission_percent', config('cosplayin.commission_percent', 10));
        $earnings = (int) round($revenue * ($commissionPercent / 100));

        $stats = [
            'total_users' => User::query()->count(),
            'users_growth' => $usersGrowth,
            'total_costumes' => Costume::query()->count(),
            'revenue' => $revenue,
            'avg_rating' => (float) (Review::query()->avg('rating') ?? 0),
            'earnings' => $earnings,
        ];

        $periodLabel = $period->copy()->locale('id')->translatedFormat('F Y');

        $periodOptions = Payment::query()
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereNotNull('paid_at')
            ->pluck('paid_at')
            ->merge(Booking::query()->pluck('created_at'))
            ->filter()
            ->map(fn ($date) => Carbon::parse($date)->format('Y-m'))
            ->push(now()->format('Y-m'))
            ->push($bulan)
            ->unique()
            ->sortDesc()
            ->mapWithKeys(fn (string $value) => [
                $value => Carbon::createFromFormat('Y-m', $value)->locale('id')->translatedFormat('F Y'),
            ]);

        $tenants = Tenant::query()
            ->withCount('costumes')
            ->addSelect(['rating' => Review::query()
                ->selectRaw('coalesce(avg(reviews.rating), 0)')
                ->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
                ->whereColumn('bookings.tenant_id', 'tenants.id')
                ->where('reviews.target', Review::TARGET_TENANT),
            ])
            ->latest()
            ->take(3)
            ->get();

        $recentBookings = Booking::query()
            ->with(['customer', 'tenant', 'costume.tenant'])
            ->latest()
            ->take(3)
            ->get();

        $monthsStart = $period->copy()->subMonths(5)->startOfMonth();
        $successfulPayments = Payment::query()
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereBetween('paid_at', [$monthsStart, $periodEnd])
            ->get(['amount', 'paid_at']);

        $monthlyEarnings = collect(range(0, 5))->map(function (int $offset) use ($monthsStart, $commissionPercent, $successfulPayments): array {
            $month = $monthsStart->copy()->addMonths($offset);

            $monthRevenue = $successfulPayments
                ->filter(fn (Payment $payment) => $payment->paid_at && $payment->paid_at->isSameMonth($month))
                ->sum('amount');

            return [
                'label' => str_replace('Agt', 'Agu', $month->copy()->locale('id')->translatedFormat('M')),
                'value' => (int) round($monthRevenue * ($commissionPercent / 100)),
            ];
        });

        return view('admin.dashboard', compact(
            'stats',
            'periodLabel',
            'periodOptions',
            'tenants',
            'recentBookings',
            'monthlyEarnings',
            'bulan',
        ));
    }
}
