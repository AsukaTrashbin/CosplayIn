@extends('layouts.tenant')

@section('title', 'Dashboard Tenant')

@section('tenant')
<header class="admin-header tenant-header">
    <div>
        <p class="hero-eyebrow mb-3">DASHBOARD TENANT</p>
        <h1 class="catalog-title mb-3">{{ $tenant->store_name }}</h1>
        <p class="text-muted-ci mb-0">{{ $tenant->city }} &middot; Status tenant: {{ $tenant->statusLabel() }}</p>
    </div>

    <a href="{{ route('tenant.costumes.create') }}" class="btn btn-primary rounded-pill tenant-cta">
        Tambah kostum baru &rarr;
    </a>
</header>

<div class="row g-4 admin-kpi-row">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Total customer</p>
            <p class="admin-kpi-value mb-2">{{ number_format($totalUsers, 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Pernah booking di tokomu</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Total kostum</p>
            <p class="admin-kpi-value mb-2">{{ number_format($totalCostumes, 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Kostum terdaftar</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Pendapatan</p>
            <p class="admin-kpi-value admin-kpi-revenue mb-2">{{ rupiah($revenue) }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Pembayaran sukses</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Pendapatan bersih</p>
            <p class="admin-kpi-value admin-kpi-revenue mb-2">{{ rupiah($earnings) }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Setelah komisi {{ $commissionPercent }}%</p>
        </div>
    </div>
</div>

<div class="row g-4 admin-kpi-row">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Rating rata-rata</p>
            <p class="admin-kpi-value mb-2">
                {{ $averageRating > 0 ? number_format($averageRating, 1, ',', '.') . ' / 5' : 'Belum ada rating' }}
            </p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Rata-rata ulasan layanan</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <div class="d-flex align-items-center gap-2 mb-2">
                <p class="text-muted-ci admin-kpi-label mb-0">Pengajuan menunggu</p>
                @if ($pendingRequests > 0)
                    <span class="badge-available">Perlu tindakan</span>
                @endif
            </div>
            <p class="admin-kpi-value mb-2">{{ number_format($pendingRequests, 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Perlu konfirmasi</p>
        </div>
    </div>
</div>

<section class="search-card p-4 p-lg-5 mb-4">
    <h2 class="section-title fs-4 mb-4">Akses cepat</h2>

    <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-3">
            <a href="{{ route('tenant.bookings.index') }}"
               class="search-card catalog-card h-100 d-flex flex-column text-decoration-none text-reset">
                <p class="fw-semibold mb-1">Lihat pengajuan sewa ({{ $pendingRequests }})</p>
                <p class="text-muted-ci small mb-0">Tinjau dan konfirmasi pengajuan.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <a href="{{ route('tenant.costumes.create') }}"
               class="search-card catalog-card h-100 d-flex flex-column text-decoration-none text-reset">
                <p class="fw-semibold mb-1">Tambah kostum baru</p>
                <p class="text-muted-ci small mb-0">Publikasikan kostum ke katalog.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <a href="{{ route('tenant.orders.index') }}"
               class="search-card catalog-card h-100 d-flex flex-column text-decoration-none text-reset">
                <p class="fw-semibold mb-1">Kelola pesanan aktif</p>
                <p class="text-muted-ci small mb-0">Pantau pesanan yang berjalan.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <a href="{{ route('tenant.reports') }}"
               class="search-card catalog-card h-100 d-flex flex-column text-decoration-none text-reset">
                <p class="fw-semibold mb-1">Lihat laporan pendapatan</p>
                <p class="text-muted-ci small mb-0">Cek performa dan pendapatan toko.</p>
            </a>
        </div>
    </div>
</section>

<section class="search-card p-4 p-lg-5">
    <div class="admin-panel-header">
        <h2 class="section-title fs-4 mb-0">Pengajuan terbaru</h2>
        <a href="{{ route('tenant.bookings.index') }}" class="link-arrow">Lihat semua &rarr;</a>
    </div>

    @if ($recentBookings->isEmpty())
        <div class="catalog-empty-state p-5 text-center text-muted-ci">Belum ada pesanan.</div>
    @else
        <div class="table-responsive">
            <table class="table-admin tenant-table">
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Kostum</th>
                        <th scope="col">Tanggal sewa</th>
                        <th scope="col">Status</th>
                        <th scope="col">Total</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentBookings as $booking)
                        <tr>
                            <td data-label="Kode">#{{ $booking->booking_code }}</td>
                            <td data-label="Customer">{{ $booking->customer?->name }}</td>
                            <td data-label="Kostum">{{ $booking->costume?->character_name }}</td>
                            <td data-label="Tanggal sewa">
                                {{ tanggal_indonesia($booking->rental_date) }} - {{ tanggal_indonesia($booking->return_date) }}
                            </td>
                            <td data-label="Status">{{ $booking->statusLabel() }}</td>
                            <td data-label="Total">{{ rupiah($booking->total) }}</td>
                            <td data-label="Aksi">
                                <a href="{{ route('tenant.orders.show', $booking) }}" class="link-arrow">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
