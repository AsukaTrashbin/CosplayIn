@extends('layouts.tenant')

@section('title', 'Pembayaran Tenant')

@section('tenant')
<header class="tenant-header">
    <p class="hero-eyebrow mb-2">DASHBOARD TENANT</p>
    <h1 class="catalog-title mb-0">Pembayaran</h1>
</header>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4"><section class="search-card p-3 h-100"><p class="text-muted-ci mb-1">Menunggu</p><p class="admin-kpi-value mb-0">{{ $counts['pending'] }}</p></section></div>
    <div class="col-12 col-md-4"><section class="search-card p-3 h-100"><p class="text-muted-ci mb-1">Terbayar</p><p class="admin-kpi-value mb-0">{{ $counts['paid'] }}</p></section></div>
    <div class="col-12 col-md-4"><section class="search-card p-3 h-100"><p class="text-muted-ci mb-1">Gagal / Expired</p><p class="admin-kpi-value mb-0">{{ $counts['failed'] }}</p></section></div>
</div>

<section class="search-card p-3 p-lg-4">
    <div class="admin-panel-header mb-3">
        <h2 class="section-title fs-5 mb-0">Status pembayaran</h2>
        @if ($showAll)
            <a href="{{ route('tenant.payments.index') }}" class="link-arrow">Tampilkan yang menunggu</a>
        @else
            <a href="{{ route('tenant.payments.index', ['all' => 1]) }}" class="link-arrow">Lihat semua</a>
        @endif
    </div>

    @if ($payments->isEmpty())
        <div class="catalog-empty-state p-5 text-center text-muted-ci">Belum ada pembayaran{{ $showAll ? '.' : ' yang menunggu.' }}</div>
    @else
        <div class="table-responsive">
            <table class="table-admin tenant-table">
                <thead><tr><th>ID pesanan</th><th>Penyewa / Kostum</th><th>Metode pembayaran</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td data-label="ID pesanan"><a href="{{ route('tenant.orders.show', $payment->booking) }}">#{{ $payment->booking->booking_code }}</a></td>
                            <td data-label="Penyewa / Kostum">{{ $payment->booking->customer?->name }} &middot; {{ $payment->booking->costume?->character_name }}</td>
                            <td data-label="Metode pembayaran">{{ $payment->methodLabel() }}</td>
                            <td data-label="Total">{{ rupiah($payment->amount) }}</td>
                            <td data-label="Status">{{ $payment->statusLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-4">{{ $payments->links() }}</div>
    @endif
</section>
@endsection