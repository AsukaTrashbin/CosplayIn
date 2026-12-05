@extends('layouts.tenant')

@section('title', 'Pesanan Tenant')

@section('tenant')
<header class="admin-header tenant-header">
    <div>
        <p class="hero-eyebrow mb-3">PESANAN TENANT</p>
        <h1 class="catalog-title mb-3">Pesanan aktif</h1>
        <p class="text-muted-ci mb-0">Pantau pesanan yang sedang berjalan dan yang sudah selesai.</p>
    </div>

    <form method="GET" action="{{ route('tenant.orders.index') }}" class="tenant-filter-form">
        <label for="status" class="visually-hidden">Filter status</label>
        <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
        <select id="status" name="status" class="form-select rounded-pill tenant-filter-select" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach ($statusOptions as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</header>

<div class="row g-4 admin-kpi-row">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Menunggu bayar</p>
            <p class="admin-kpi-value mb-2">{{ number_format($counts['waiting_payment'], 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Belum dibayar customer</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Sedang disewa</p>
            <p class="admin-kpi-value mb-2">{{ number_format($counts['rented'], 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Kostum di tangan customer</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Perlu dikembalikan</p>
            <p class="admin-kpi-value mb-2">{{ number_format($counts['due_return'], 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Jatuh tempo hari ini</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Selesai</p>
            <p class="admin-kpi-value mb-2">{{ number_format($counts['completed'], 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Pesanan tuntas</p>
        </div>
    </div>
</div>

<section class="search-card p-4 p-lg-5">
    <div class="admin-panel-header tenant-table-header">
        <h2 class="section-title fs-4 mb-0">Daftar pesanan</h2>

        <form method="GET" action="{{ route('tenant.orders.index') }}" class="tenant-search-form">
            <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
            <label for="q" class="visually-hidden">Cari pesanan</label>
            <input id="q"
                   name="q"
                   type="search"
                   value="{{ $filters['q'] ?? '' }}"
                   class="form-control rounded-pill"
                   placeholder="Cari kode atau nama customer">
        </form>
    </div>

    @if ($bookings->isEmpty())
        <div class="catalog-empty-state p-5 text-center text-muted-ci">Belum ada pesanan untuk filter ini.</div>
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
                    @foreach ($bookings as $booking)
                        <tr>
                            <td data-label="Kode">#{{ $booking->booking_code }}</td>
                            <td data-label="Customer">{{ $booking->user?->name ?? '-' }}</td>
                            <td data-label="Kostum">{{ $booking->costume?->character_name ?? '-' }}</td>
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

        <div class="d-flex justify-content-center mt-5">
            {{ $bookings->links() }}
        </div>
    @endif
</section>
@endsection
