@extends('layouts.tenant')

@section('title', 'Laporan Pendapatan')

@section('tenant')
<header class="admin-header tenant-header">
    <div>
        <p class="hero-eyebrow mb-3">LAPORAN PENDAPATAN</p>
        <h1 class="catalog-title mb-3">Laporan pendapatan</h1>
        <p class="text-muted-ci mb-0">Pantau pendapatan dan pesanan selesai tokomu.</p>
    </div>

    <div class="d-flex flex-wrap gap-2 align-items-center tenant-report-actions">
        <form method="GET" action="{{ route('tenant.reports') }}" class="tenant-filter-form">
            <label for="periode" class="visually-hidden">Pilih periode</label>
            <select id="periode" name="periode" class="form-select rounded-pill tenant-filter-select" onchange="this.form.submit()">
                @foreach ($periodOptions as $value => $label)
                    <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </form>

        <a href="{{ route('tenant.reports.export', ['periode' => $period]) }}"
           class="btn btn-outline-secondary rounded-pill">Unduh CSV</a>
    </div>
</header>

<div class="row g-4 admin-kpi-row">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Total pendapatan</p>
            <p class="admin-kpi-value admin-kpi-revenue mb-2">{{ rupiah($revenue) }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Periode terpilih</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Komisi platform</p>
            <p class="admin-kpi-value admin-kpi-revenue mb-2">{{ rupiah($commission) }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">{{ $commissionPercent }}%</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Pendapatan bersih</p>
            <p class="admin-kpi-value admin-kpi-revenue mb-2">{{ rupiah($earnings) }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Setelah komisi</p>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="search-card admin-kpi-card h-100">
            <p class="text-muted-ci admin-kpi-label mb-2">Pesanan selesai</p>
            <p class="admin-kpi-value mb-2">{{ number_format($completedCount, 0, ',', '.') }}</p>
            <p class="text-muted-ci admin-kpi-helper mb-0">Periode terpilih</p>
        </div>
    </div>
</div>

<section class="search-card p-4 p-lg-5 mb-4">
    <h2 class="section-title fs-4 mb-4">Pendapatan per bulan</h2>

    <div class="tenant-chart">
        @foreach ($monthly as $index => $row)
            @php
                $height = $monthlyMax > 0 ? max(2, (int) round($row['value'] / $monthlyMax * 100)) : 0;
                $isCurrent = $index === count($monthly) - 1;
            @endphp

            <div class="tenant-chart-col">
                <div class="tenant-chart-track">
                    <div class="tenant-chart-bar {{ $isCurrent ? 'is-current' : '' }}"
                         style="height: {{ $row['value'] > 0 ? $height : 0 }}%;"></div>
                </div>
                <span class="tenant-chart-label">{{ $row['label'] }}</span>
            </div>
        @endforeach
    </div>
</section>

<section class="search-card p-4 p-lg-5">
    <div class="admin-panel-header">
        <h2 class="section-title fs-4 mb-0">Rincian transaksi</h2>
    </div>

    @if ($transactions->isEmpty())
        <div class="catalog-empty-state p-5 text-center text-muted-ci">Belum ada transaksi di periode ini.</div>
    @else
        <div class="table-responsive">
            <table class="table-admin tenant-report-table">
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Tanggal bayar</th>
                        <th scope="col">Kostum</th>
                        <th scope="col">Total</th>
                        <th scope="col">Komisi</th>
                        <th scope="col">Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $row)
                        <tr>
                            <td data-label="Kode">
                                <a href="{{ route('tenant.orders.show', $row['booking']) }}" class="link-arrow">
                                    #{{ $row['booking']->booking_code }}
                                </a>
                            </td>
                            <td data-label="Tanggal bayar">{{ $row['paid_at']->translatedFormat('d M Y, H:i') }}</td>
                            <td data-label="Kostum">{{ $row['booking']->costume?->character_name ?? '-' }}</td>
                            <td data-label="Total">{{ rupiah($row['total']) }}</td>
                            <td data-label="Komisi">{{ rupiah($row['commission']) }}</td>
                            <td data-label="Bersih">{{ rupiah($row['earnings']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-5">
            {{ $transactions->links() }}
        </div>
    @endif
</section>
@endsection
