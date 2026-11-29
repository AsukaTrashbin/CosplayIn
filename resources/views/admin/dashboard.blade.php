@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('admin')
@php
    $maxEarning = max(1, (int) $monthlyEarnings->max('value'));
@endphp

<header class="admin-header">
    <div>
        <p class="hero-eyebrow mb-2">DASHBOARD ADMIN</p>
        <h1 class="catalog-title mb-3">Overview platform</h1>
        <p class="text-muted-ci mb-0">Ringkasan aktivitas COSPLAYIN hari ini.</p>
    </div>

    <form method="GET" action="{{ route('admin.dashboard') }}" class="admin-period-form">
        <label for="bulan" class="visually-hidden">Pilih periode</label>
        <select id="bulan" name="bulan" class="form-select admin-period-select" onchange="this.form.submit()">
            @foreach ($periodOptions as $value => $label)
                <option value="{{ $value }}" @selected($bulan === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</header>

<div class="row g-4 admin-kpi-row">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card">
            <p class="text-muted-ci admin-kpi-label mb-2">Total users</p>
            <p class="admin-kpi-value mb-2">{{ number_format($stats['total_users'], 0, ',', '.') }}</p>
            <p class="admin-kpi-helper {{ $stats['users_growth'] > 0 ? 'admin-kpi-up' : 'text-muted-ci' }} mb-0">
                {{ $stats['users_growth'] < 0 ? '↓' : '↑' }} {{ number_format(abs($stats['users_growth']), 0, ',', '.') }}% dari bulan lalu
            </p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card">
            <p class="text-muted-ci admin-kpi-label mb-2">Total costumes</p>
            <p class="admin-kpi-value mb-2">{{ number_format($stats['total_costumes'], 0, ',', '.') }}</p>
            <p class="admin-kpi-helper text-muted-ci mb-0">Diperbarui hari ini</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card">
            <p class="text-muted-ci admin-kpi-label mb-2">Revenue</p>
            <p class="admin-kpi-value admin-kpi-revenue mb-2">{{ rupiah($stats['revenue']) }}</p>
            <p class="admin-kpi-helper text-muted-ci mb-0">Periode {{ $periodLabel }}</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card">
            <p class="text-muted-ci admin-kpi-label mb-2">Average ratings</p>
            <p class="admin-kpi-value mb-2">{{ number_format($stats['avg_rating'], 1, ',', '.') }} / 5</p>
            <p class="admin-kpi-helper text-muted-ci mb-0">Rata-rata ulasan layanan</p>
        </div>
    </div>
</div>

<section class="search-card admin-panel mb-4">
    <div class="admin-panel-header">
        <h2 class="section-title fs-4 mb-0">Tenant management</h2>
        <a href="{{ route('admin.tenants.index') }}" class="link-arrow">Lihat semua &rarr;</a>
    </div>

    <div class="table-responsive">
        <table class="table-admin">
            <thead>
                <tr>
                    <th scope="col">Tenant</th>
                    <th scope="col">Kota</th>
                    <th scope="col">Kostum</th>
                    <th scope="col">Rating</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tenants as $tenant)
                    <tr>
                        <td data-label="Tenant">{{ $tenant->store_name }}</td>
                        <td data-label="Kota">{{ $tenant->city }}</td>
                        <td data-label="Kostum">{{ $tenant->costumes_count }} kostum</td>
                        <td data-label="Rating">&#9733; {{ number_format((float) $tenant->rating, 1, ',', '.') }}</td>
                        <td data-label="Status">
                            @if ($tenant->isActive())
                                <span class="admin-status-verified">Terverifikasi</span>
                            @else
                                {{ $tenant->statusLabel() }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-muted-ci" data-label="">Belum ada tenant.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="search-card admin-panel mb-4">
    <div class="admin-panel-header">
        <h2 class="section-title fs-4 mb-0">Order overview</h2>
        <a href="{{ route('admin.transactions.index') }}" class="link-arrow">Lihat semua &rarr;</a>
    </div>

    <div class="table-responsive">
        <table class="table-admin">
            <thead>
                <tr>
                    <th scope="col">ID pesanan</th>
                    <th scope="col">Tenant</th>
                    <th scope="col">Penyewa</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentBookings as $booking)
                    <tr>
                        <td data-label="ID pesanan">#{{ $booking->booking_code }}</td>
                        <td data-label="Tenant">{{ $booking->tenant?->store_name }}</td>
                        <td data-label="Penyewa">{{ $booking->customer?->name }}</td>
                        <td data-label="Total">{{ rupiah($booking->total) }}</td>
                        <td data-label="Status">{{ $booking->statusLabel() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-muted-ci" data-label="">Belum ada pesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="search-card admin-panel">
    <h2 class="section-title fs-4 mb-4">Average ratings &amp; earnings</h2>

    <div class="row g-4">
        <div class="col-md-4">
            <p class="text-muted-ci small mb-2">Average ratings</p>
            <p class="pay-total admin-metric-value mb-2">{{ number_format($stats['avg_rating'], 1, ',', '.') }} / 5</p>
            <p class="booking-hint mb-0">&#9733;&#9733;&#9733;&#9733;&#9733; &middot; rata-rata seluruh tenant</p>
        </div>

        <div class="col-md-4">
            <p class="text-muted-ci small mb-2">Earnings (komisi 10%)</p>
            <p class="pay-total admin-metric-value mb-2">{{ rupiah($stats['earnings']) }}</p>
            <p class="booking-hint admin-kpi-up mb-0">↑ 18% dibanding bulan lalu</p>
        </div>

        <div class="col-md-4">
            <div class="admin-chart" role="img" aria-label="Grafik pendapatan enam bulan terakhir">
                @foreach ($monthlyEarnings as $month)
                    <div class="admin-chart-col">
                        <div class="admin-chart-track">
                            <div class="admin-chart-bar {{ $loop->last ? 'is-current' : '' }}"
                                 style="height: {{ max(0, round($month['value'] / $maxEarning * 100)) }}%"></div>
                        </div>
                        <span class="admin-chart-label">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endsection
