@extends('layouts.tenant')

@section('title', 'Dashboard Tenant')

@section('tenant')
<header class="tenant-header">
    <p class="hero-eyebrow mb-2">DASHBOARD TENANT</p>
    <h1 class="catalog-title mb-1">Halo, {{ $tenant->store_name }}.</h1>
    <p class="text-muted-ci mb-0">Pantau penyewaan dan tumbuhkan bisnis cosplaymu.</p>
</header>

<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <section class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-1">Total pesanan</p>
            <p class="admin-kpi-value mb-1">{{ number_format($totalBookings, 0, ',', '.') }} pesanan</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">{{ $pendingRequests }} permintaan menunggu persetujuan</p>
        </section>
    </div>
    <div class="col-12 col-lg-6">
        <a href="{{ route('tenant.orders.index', ['status' => \App\Models\Booking::STATUS_WAITING_PAYMENT]) }}"
           class="search-card admin-kpi-card h-100 d-block text-decoration-none text-reset">
            <p class="text-muted-ci admin-kpi-label mb-1">Status pembayaran</p>
            <p class="admin-kpi-value mb-1">{{ number_format($waitingPayments, 0, ',', '.') }} menunggu</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Pembayaran belum diselesaikan penyewa</p>
        </a>
    </div>
</div>

<section class="search-card p-3 p-lg-4 mb-3">
    <div class="admin-panel-header mb-3">
        <h2 class="section-title fs-5 mb-0">Riwayat pesanan</h2>
        <a href="{{ route('tenant.orders.index') }}" class="link-arrow">Lihat semua</a>
    </div>

    @if ($recentBookings->isEmpty())
        <div class="catalog-empty-state p-5 text-center text-muted-ci">Belum ada pesanan.</div>
    @else
        <div class="table-responsive">
            <table class="table-admin tenant-table">
                <thead>
                    <tr>
                        <th scope="col">ID pesanan</th>
                        <th scope="col">Penyewa / Kostum</th>
                        <th scope="col">Tanggal sewa</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentBookings as $booking)
                        <tr role="link" tabindex="0" onclick="window.location='{{ route('tenant.orders.show', $booking) }}'">
                            <td data-label="ID pesanan"><a href="{{ route('tenant.orders.show', $booking) }}">#{{ $booking->booking_code }}</a></td>
                            <td data-label="Penyewa / Kostum">{{ $booking->customer?->name }} &middot; {{ $booking->costume?->character_name }}</td>
                            <td data-label="Tanggal sewa">
                                {{ tanggal_indonesia($booking->rental_date) }} - {{ tanggal_indonesia($booking->return_date) }}
                            </td>
                            <td data-label="Total">{{ rupiah($booking->total) }}</td>
                            <td data-label="Status">{{ $booking->statusLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="search-card p-3 p-lg-4">
    <div class="admin-panel-header mb-4">
        <h2 class="section-title fs-5 mb-0">Performa tenant</h2>
    </div>
    <div class="row g-4 align-items-center">
        <div class="col-12 col-md-4">
            <p class="text-muted-ci mb-1">Average ratings</p>
            <p class="admin-kpi-value tenant-performance-value mb-1">{{ number_format($averageRating, 1, ',', '.') }} / 5</p>
            <p class="text-muted-ci small mb-0">{{ number_format($totalUsers, 0, ',', '.') }} penyewa</p>
        </div>
        <div class="col-12 col-md-4">
            <p class="text-muted-ci mb-1">Pendapatan bersih</p>
            <p class="admin-kpi-value tenant-performance-value mb-1">{{ rupiah($earnings) }}</p>
            <p class="text-muted-ci small mb-0">Dari {{ rupiah($revenue) }} transaksi sukses</p>
        </div>
        <div class="col-12 col-md-4">
            <div class="tenant-sales-chart" aria-label="Grafik pendapatan enam bulan terakhir">
                @foreach ($monthlySales as $month)
                    <div class="tenant-sales-column">
                        <span class="tenant-sales-bar {{ $loop->last ? 'is-current' : '' }}" style="height: {{ $month['height'] }}%" title="{{ $month['label'] }}: {{ rupiah($month['amount']) }}"></span>
                        <span class="tenant-sales-label">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endsection
