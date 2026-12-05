<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const PERIODS = [
        'bulan_ini' => 'Bulan ini',
        '3_bulan' => '3 bulan terakhir',
        '6_bulan' => '6 bulan terakhir',
        'tahun_ini' => 'Tahun ini',
    ];

    public function index(Request $request): View
    {
        $tenant = $request->user()->tenant;
        $period = $this->resolvePeriod($request->query('periode'));
        [$start, $end] = $this->range($period);

        $commissionPercent = $this->commissionPercent();

        $completed = $this->completedQuery($tenant->id, $start, $end)->get();

        $revenue = (int) $completed->sum('total');
        $commission = (int) round($revenue * ($commissionPercent / 100));

        $monthly = $this->monthlySeries($completed, $start, $end);
        $monthlyMax = max(1, (int) collect($monthly)->max('value'));

        $transactions = $this->completedQuery($tenant->id, $start, $end)
            ->orderByDesc('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Booking $booking) => $this->transactionRow($booking, $commissionPercent));

        return view('tenant.laporan', [
            'period' => $period,
            'periodOptions' => self::PERIODS,
            'revenue' => $revenue,
            'commission' => $commission,
            'earnings' => $revenue - $commission,
            'commissionPercent' => $commissionPercent,
            'completedCount' => $completed->count(),
            'monthly' => $monthly,
            'monthlyMax' => $monthlyMax,
            'transactions' => $transactions,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $tenant = $request->user()->tenant;
        $period = $this->resolvePeriod($request->query('periode'));
        [$start, $end] = $this->range($period);

        $commissionPercent = $this->commissionPercent();
        $completed = $this->completedQuery($tenant->id, $start, $end)
            ->orderByDesc('updated_at')
            ->get();

        $filename = 'laporan-'.$tenant->id.'-'.$period.'.csv';

        return response()->streamDownload(function () use ($completed, $commissionPercent) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Kode', 'Tanggal bayar', 'Kostum', 'Total', 'Komisi', 'Bersih']);

            foreach ($completed as $booking) {
                $row = $this->transactionRow($booking, $commissionPercent);

                fputcsv($handle, [
                    $row['booking']->booking_code,
                    $row['paid_at']->format('d/m/Y H:i'),
                    $row['booking']->costume?->character_name ?? '-',
                    $row['total'],
                    $row['commission'],
                    $row['earnings'],
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function resolvePeriod(?string $period): string
    {
        return $period !== null && array_key_exists($period, self::PERIODS) ? $period : 'bulan_ini';
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(string $period): array
    {
        $now = now();

        return match ($period) {
            '3_bulan' => [$now->copy()->subMonths(2)->startOfMonth(), $now->copy()->endOfMonth()],
            '6_bulan' => [$now->copy()->subMonths(5)->startOfMonth(), $now->copy()->endOfMonth()],
            'tahun_ini' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    private function commissionPercent(): float
    {
        return (float) Setting::get('platform_commission_percent', config('cosplayin.commission_percent', 10));
    }

    private function completedQuery(int $tenantId, Carbon $start, Carbon $end)
    {
        return Booking::query()
            ->where('tenant_id', $tenantId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereBetween('updated_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->with(['costume', 'latestPayment']);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Booking>  $completed
     * @return array<int, array{label: string, value: int}>
     */
    private function monthlySeries($completed, Carbon $start, Carbon $end): array
    {
        $series = [];
        $cursor = $start->copy()->startOfMonth();
        $lastMonth = $end->copy()->startOfMonth();

        while ($cursor->lte($lastMonth)) {
            $monthKey = $cursor->format('Y-m');

            $series[] = [
                'label' => $cursor->copy()->locale('id')->translatedFormat('M'),
                'value' => (int) $completed
                    ->filter(fn (Booking $booking) => $booking->updated_at->format('Y-m') === $monthKey)
                    ->sum('total'),
            ];

            $cursor->addMonth();
        }

        return $series;
    }

    /**
     * @return array{booking: Booking, paid_at: Carbon, total: int, commission: int, earnings: int}
     */
    private function transactionRow(Booking $booking, float $commissionPercent): array
    {
        $total = (int) $booking->total;
        $commission = (int) round($total * ($commissionPercent / 100));

        return [
            'booking' => $booking,
            'paid_at' => $booking->latestPayment?->paid_at ?? $booking->updated_at,
            'total' => $total,
            'commission' => $commission,
            'earnings' => $total - $commission,
        ];
    }
}
