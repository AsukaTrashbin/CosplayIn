@extends('layouts.tenant')

@section('title', 'Jadwal Kostum '.$costume->character_name)

@section('tenant')
<a href="{{ route('tenant.costumes.index') }}" class="link-arrow d-inline-block mb-4">&larr; Kembali ke daftar kostum</a>

<header class="admin-header tenant-header">
    <div>
        <p class="hero-eyebrow mb-3">JADWAL SEWA</p>
        <h1 class="catalog-title mb-3">{{ $costume->character_name }}</h1>
        <p class="text-muted-ci mb-0">Lihat tanggal yang sudah dipesan dan atur ketersediaan.</p>
    </div>

    <form method="GET" action="{{ route('tenant.costumes.schedule', $costume) }}" class="tenant-filter-form">
        <label for="bulan" class="visually-hidden">Pilih bulan</label>
        <select id="bulan" name="bulan" class="form-select rounded-pill tenant-filter-select" onchange="this.form.submit()">
            @foreach ($monthOptions as $value => $label)
                <option value="{{ $value }}" @selected($selectedMonth === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</header>

<section class="search-card p-4 p-lg-5">
    <div class="tenant-calendar">
        <div class="tenant-calendar-head">Senin</div>
        <div class="tenant-calendar-head">Selasa</div>
        <div class="tenant-calendar-head">Rabu</div>
        <div class="tenant-calendar-head">Kamis</div>
        <div class="tenant-calendar-head">Jumat</div>
        <div class="tenant-calendar-head">Sabtu</div>
        <div class="tenant-calendar-head">Minggu</div>

        @foreach ($days as $day)
            <div class="tenant-calendar-day
                        {{ $day['in_month'] ? '' : 'is-out' }}
                        {{ $day['booked'] ? 'is-booked' : '' }}
                        {{ $day['returns'] ? 'is-return' : '' }}
                        {{ $day['is_today'] ? 'is-today' : '' }}">
                <span>{{ $day['day'] }}</span>
            </div>
        @endforeach
    </div>

    <div class="d-flex flex-wrap gap-4 mt-4 text-muted-ci small">
        <span class="d-inline-flex align-items-center gap-2"><span class="tenant-legend is-booked"></span> Sudah dipesan</span>
        <span class="d-inline-flex align-items-center gap-2"><span class="tenant-legend is-return"></span> Jatuh tempo kembali</span>
        <span class="d-inline-flex align-items-center gap-2"><span class="tenant-legend is-today"></span> Hari ini</span>
    </div>
</section>

<section class="search-card p-4 p-lg-5 mt-4">
    <h2 class="section-title fs-4 mb-4">Pesanan di bulan ini</h2>

    @forelse ($bookings as $bookingItem)
        <div class="booking-summary-row">
            <span class="label">
                #{{ $bookingItem->booking_code }} &middot; {{ $bookingItem->user?->name ?? '-' }}
            </span>
            <span class="value text-end">
                {{ tanggal_indonesia($bookingItem->rental_date) }} - {{ tanggal_indonesia($bookingItem->return_date) }}
                <span class="d-block booking-hint">{{ $bookingItem->statusLabel() }}</span>
            </span>
        </div>
    @empty
        <p class="text-muted-ci mb-0">Belum ada pesanan di bulan ini.</p>
    @endforelse
</section>

<section class="search-card p-4 p-lg-5 mt-4">
    <h2 class="section-title fs-4 mb-2">Jadwal maintenance</h2>
    <p class="text-muted-ci mb-4">Blokir tanggal agar kostum tidak dapat dipesan pada ukuran tertentu.</p>

    <form method="POST" action="{{ route('tenant.costumes.schedule.store', $costume) }}" class="row g-3 align-items-end mb-4">
        @csrf

        <div class="col-12 col-md-3">
            <label for="ukuran" class="form-label auth-label">Ukuran</label>
            <select id="ukuran" name="ukuran" class="form-select auth-input @error('ukuran') is-invalid @enderror" required>
                @foreach (\App\Models\Costume::SIZES as $size)
                    <option value="{{ $size }}" @selected(old('ukuran') === $size)>{{ $size }}</option>
                @endforeach
            </select>
            @error('ukuran')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12 col-md-3">
            <label for="tanggal" class="form-label auth-label">Tanggal</label>
            <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal') }}"
                   class="form-control auth-input @error('tanggal') is-invalid @enderror" required>
            @error('tanggal')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12 col-md-4">
            <label for="catatan" class="form-label auth-label">Catatan</label>
            <input id="catatan" name="catatan" type="text" value="{{ old('catatan') }}"
                   class="form-control auth-input @error('catatan') is-invalid @enderror"
                   placeholder="Contoh: perbaikan jahitan">
            @error('catatan')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12 col-md-2">
            <button type="submit" class="btn btn-primary rounded-pill w-100">Blokir</button>
        </div>
    </form>

    @if ($blocks->isEmpty())
        <p class="text-muted-ci mb-0">Belum ada tanggal yang diblokir.</p>
    @else
        @foreach ($blocks as $block)
            <div class="booking-summary-row align-items-center">
                <span class="label">{{ tanggal_indonesia($block->date) }} &middot; Ukuran {{ $block->size }}</span>
                <span class="value text-end d-flex align-items-center justify-content-end gap-2">
                    @if ($block->notes)
                        <span class="booking-hint">{{ $block->notes }}</span>
                    @endif

                    @if ($block->type === \App\Models\AvailabilityBlock::TYPE_MAINTENANCE)
                        <form method="POST" action="{{ route('tenant.costumes.schedule.destroy', [$costume, $block]) }}"
                              onsubmit="return confirm('Hapus blokir jadwal ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-secondary rounded-pill btn-sm">Hapus</button>
                        </form>
                    @endif
                </span>
            </div>
        @endforeach
    @endif
</section>
@endsection
