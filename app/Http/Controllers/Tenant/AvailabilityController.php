<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\AvailabilityBlockRequest;
use App\Models\AvailabilityBlock;
use App\Models\Booking;
use App\Models\Costume;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AvailabilityController extends Controller
{
    public function index(Request $request, Costume $costume): View
    {
        $this->authorize('update', $costume);

        $costume->load('sizes');

        $month = $this->resolveMonth($request->query('bulan'));
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $bookings = $costume->bookings()
            ->with('user')
            ->whereNotIn('status', [Booking::STATUS_REJECTED, Booking::STATUS_FAILED])
            ->whereDate('rental_date', '<=', $monthEnd->toDateString())
            ->whereDate('return_date', '>=', $monthStart->toDateString())
            ->orderBy('rental_date')
            ->get();

        $bookedDates = [];
        $returnDates = [];

        foreach ($bookings as $booking) {
            $cursor = $booking->rental_date->copy()->startOfDay();
            $end = $booking->return_date->copy()->startOfDay();

            while ($cursor->lte($end)) {
                $bookedDates[$cursor->toDateString()] = true;
                $cursor->addDay();
            }

            $returnDates[$booking->return_date->toDateString()] = true;
        }

        $days = $this->buildCalendar($monthStart, $monthEnd, $bookedDates, $returnDates);

        $blocks = $costume->availabilityBlocks()
            ->where('date', '>=', now()->startOfDay())
            ->orderBy('date')
            ->orderBy('size')
            ->get();

        return view('tenant.kostum.jadwal', [
            'costume' => $costume,
            'blocks' => $blocks,
            'bookings' => $bookings,
            'days' => $days,
            'month' => $monthStart,
            'monthOptions' => $this->monthOptions($monthStart),
            'selectedMonth' => $monthStart->format('Y-m'),
        ]);
    }

    public function store(AvailabilityBlockRequest $request, Costume $costume): RedirectResponse
    {
        $this->authorize('update', $costume);

        $data = $request->validated();

        $exists = $costume->availabilityBlocks()
            ->where('size', $data['ukuran'])
            ->whereDate('date', $data['tanggal'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tanggal tersebut sudah diblokir atau sudah ada booking untuk ukuran ini.',
            ]);
        }

        $costume->availabilityBlocks()->create([
            'size' => $data['ukuran'],
            'date' => $data['tanggal'],
            'type' => AvailabilityBlock::TYPE_MAINTENANCE,
            'notes' => $data['catatan'] ?? null,
            'booking_id' => null,
        ]);

        return back()->with('success', 'Jadwal maintenance berhasil diblokir untuk ukuran '.$data['ukuran'].' pada '.$data['tanggal'].'.');
    }

    public function destroy(Costume $costume, AvailabilityBlock $block): RedirectResponse
    {
        $this->authorize('update', $costume);

        abort_unless($block->costume_id === $costume->id, 404);
        abort_unless($block->type === AvailabilityBlock::TYPE_MAINTENANCE, 403, 'Blokir booking tidak dapat dihapus manual.');

        $block->delete();

        return back()->with('success', 'Blokir jadwal maintenance berhasil dihapus.');
    }

    private function resolveMonth(?string $value): Carbon
    {
        if ($value) {
            try {
                return Carbon::createFromFormat('Y-m', $value)->startOfMonth();
            } catch (\Exception) {
                // Abaikan nilai tidak valid dan pakai bulan berjalan.
            }
        }

        return now()->startOfMonth();
    }

    /**
     * @param  array<string, bool>  $bookedDates
     * @param  array<string, bool>  $returnDates
     * @return array<int, array<string, mixed>>
     */
    private function buildCalendar(Carbon $monthStart, Carbon $monthEnd, array $bookedDates, array $returnDates): array
    {
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
        $today = now()->startOfDay();

        $days = [];

        for ($date = $gridStart->copy(); $date->lte($gridEnd); $date->addDay()) {
            $key = $date->toDateString();

            $days[] = [
                'date' => $date->copy(),
                'day' => (int) $date->day,
                'in_month' => $date->month === $monthStart->month && $date->year === $monthStart->year,
                'booked' => isset($bookedDates[$key]),
                'returns' => isset($returnDates[$key]),
                'is_today' => $date->isSameDay($today),
            ];
        }

        return $days;
    }

    /**
     * @return array<string, string>
     */
    private function monthOptions(Carbon $selected): array
    {
        $options = [];

        for ($offset = -6; $offset <= 6; $offset++) {
            $month = now()->startOfMonth()->addMonths($offset);
            $options[$month->format('Y-m')] = $month->copy()->locale('id')->translatedFormat('F Y');
        }

        $options[$selected->format('Y-m')] = $selected->copy()->locale('id')->translatedFormat('F Y');

        ksort($options);

        return $options;
    }
}
