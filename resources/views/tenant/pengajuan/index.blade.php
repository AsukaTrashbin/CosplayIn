@extends('layouts.tenant')

@section('title', 'Pengajuan Sewa')

@section('tenant')
<header class="admin-header tenant-header">
    <div>
        <p class="hero-eyebrow mb-3">PENGAJUAN SEWA</p>
        <h1 class="catalog-title mb-3">Pengajuan sewa masuk</h1>
        <p class="text-muted-ci mb-0">Setujui atau tolak pengajuan dari customer.</p>
    </div>

    <form method="GET" action="{{ route('tenant.bookings.index') }}" class="tenant-filter-form">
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
            <p class="text-muted-ci admin-kpi-label mb-2">Menunggu persetujuan</p>
            <p class="admin-kpi-value mb-2">{{ number_format($counts['pending_approval'], 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Perlu tindakan</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Menunggu pembayaran</p>
            <p class="admin-kpi-value mb-2">{{ number_format($counts['waiting_payment'], 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Sudah disetujui</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Ditolak</p>
            <p class="admin-kpi-value mb-2">{{ number_format($counts['rejected'], 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Bulan ini</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Total pengajuan</p>
            <p class="admin-kpi-value mb-2">{{ number_format($counts['total'], 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Semua waktu</p>
        </div>
    </div>
</div>

<section class="search-card p-4 p-lg-5">
    <div class="admin-panel-header tenant-table-header">
        <h2 class="section-title fs-4 mb-0">Daftar pengajuan</h2>

        <form method="GET" action="{{ route('tenant.bookings.index') }}" class="tenant-search-form">
            <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
            <label for="q" class="visually-hidden">Cari pengajuan</label>
            <input id="q"
                   name="q"
                   type="search"
                   value="{{ $filters['q'] ?? '' }}"
                   class="form-control rounded-pill"
                   placeholder="Cari kode atau nama customer">
        </form>
    </div>

    @if ($bookings->isEmpty())
        <div class="catalog-empty-state p-5 text-center text-muted-ci">Belum ada pengajuan untuk filter ini.</div>
    @else
        <div class="table-responsive">
            <table class="table-admin tenant-pengajuan-table">
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Kostum</th>
                        <th scope="col">Tanggal sewa</th>
                        <th scope="col">Ukuran</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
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
                            <td data-label="Ukuran">{{ $booking->size }}</td>
                            <td data-label="Total">{{ rupiah($booking->total) }}</td>
                            <td data-label="Status">{{ $booking->statusLabel() }}</td>
                            <td data-label="Aksi">
                                @if ($booking->status === \App\Models\Booking::STATUS_WAITING_CONFIRMATION)
                                    <div class="d-flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('tenant.bookings.approve', $booking) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-primary rounded-pill btn-sm">Setujui</button>
                                        </form>

                                        <form method="POST" action="{{ route('tenant.bookings.reject', $booking) }}"
                                              onsubmit="return confirm('Tolak pengajuan ini?')">
                                            @csrf
                                            <input type="hidden" name="alasan_penolakan" value="Ditolak oleh tenant.">
                                            <button type="submit" class="btn btn-outline-secondary rounded-pill btn-sm">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <a href="{{ route('tenant.orders.show', $booking) }}" class="link-arrow">Detail</a>
                                @endif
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
