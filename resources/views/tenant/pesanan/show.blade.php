@extends('layouts.tenant')

@section('title', 'Detail Pesanan '.$booking->booking_code)

@section('tenant')
@php
    $costume = $booking->costume;
    $imageUrl = $costume?->primaryImageUrl();
    $hasImage = $imageUrl && ! str_contains($imageUrl, 'placeholder.svg');
@endphp

<a href="{{ route('tenant.orders.index') }}" class="link-arrow d-inline-block mb-4">&larr; Kembali ke daftar pesanan</a>

<header class="tenant-header">
    <p class="hero-eyebrow mb-3">DETAIL PESANAN</p>
    <h1 class="catalog-title mb-3">#{{ $booking->booking_code }}</h1>

    @if ($isCancelled)
        <p class="text-muted-ci mb-0">Pesanan ini {{ strtolower($booking->statusLabel()) }}.</p>
    @else
        <div class="booking-steps mb-0">
            <span class="{{ $currentStep === 1 ? 'step-active' : '' }}">1 Pengajuan</span>
            <span class="step-line"></span>
            <span class="{{ $currentStep === 2 ? 'step-active' : '' }}">2 Persetujuan tenant</span>
            <span class="step-line"></span>
            <span class="{{ $currentStep === 3 ? 'step-active' : '' }}">3 Pembayaran</span>
            <span class="step-line"></span>
            <span class="{{ $currentStep === 4 ? 'step-active' : '' }}">4 Disewa</span>
            <span class="step-line"></span>
            <span class="{{ $currentStep === 5 ? 'step-active' : '' }}">5 Selesai</span>
        </div>
    @endif
</header>

<div class="row g-4 align-items-start">
    <div class="col-lg-7">
        <section class="search-card p-4 p-lg-5">
            <h2 class="section-title fs-4 mb-4">Detail penyewaan</h2>

            <div class="booking-summary-row">
                <span class="label">Customer</span>
                <span class="value">{{ $booking->user?->name ?? '-' }}</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Telepon</span>
                <span class="value">{{ $booking->phone }}</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Alamat</span>
                <span class="value text-end">{{ $booking->address }}</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Tanggal sewa</span>
                <span class="value">{{ tanggal_indonesia($booking->rental_date) }} - {{ tanggal_indonesia($booking->return_date) }}</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Durasi</span>
                <span class="value">{{ $booking->duration_days }} hari</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Ukuran</span>
                <span class="value">{{ $booking->size }}</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Metode pengiriman</span>
                <span class="value">{{ $booking->shipping_method === 'courier' ? 'Kurir / Ekspedisi' : 'COD / Langsung' }}</span>
            </div>

            <hr class="sidebar-divider my-4">

            <h3 class="section-title fs-5 mb-3">Dokumen</h3>
            <div class="d-flex align-items-center justify-content-between gap-3">
                <span class="text-muted-ci">Kartu identitas (KTP)</span>
                @if ($booking->ktp_path)
                    <span class="badge-available">Sudah diunggah</span>
                @else
                    <span class="badge-unavailable">Belum diunggah</span>
                @endif
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="search-card p-4 p-lg-5">
            <h2 class="section-title fs-4 mb-4">Ringkasan pesanan</h2>

            <div class="d-flex gap-3 mb-4">
                <div class="booking-summary-media">
                    @if ($hasImage)
                        <img src="{{ $imageUrl }}" alt="Foto kostum {{ $costume->character_name }}" style="object-fit: cover;">
                    @endif
                </div>
                <div>
                    <p class="fw-semibold mb-1">{{ $costume?->character_name ?? '-' }}</p>
                    <p class="text-muted-ci small mb-0">{{ $costume?->category?->name ?? 'Tanpa kategori' }}</p>
                    <p class="text-muted-ci small mb-0">Ukuran {{ $booking->size }}</p>
                </div>
            </div>

            <div class="booking-summary-row">
                <span class="label">Harga sewa</span>
                <span class="value">{{ rupiah($booking->rental_price) }}</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Deposit (dikembalikan)</span>
                <span class="value">{{ rupiah($booking->deposit) }}</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Ongkir</span>
                <span class="value">{{ rupiah($booking->shipping_fee) }}</span>
            </div>

            <hr class="sidebar-divider my-3">

            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Total</span>
                <span class="pay-total">{{ rupiah($booking->total) }}</span>
            </div>

            @if (in_array($booking->status, [\App\Models\Booking::STATUS_PAID, \App\Models\Booking::STATUS_RENTED], true))
                <form method="POST" action="{{ route('tenant.orders.returned', $booking) }}" class="mt-4"
                      onsubmit="return confirm('Tandai pesanan ini sudah dikembalikan?')">
                    @csrf
                    <button type="submit" class="btn btn-primary rounded-pill w-100">Tandai sudah dikembalikan</button>
                </form>
            @endif
        </section>
    </div>
</div>

<section class="search-card p-4 p-lg-5 mt-4">
    <h2 class="section-title fs-4 mb-4">Riwayat status</h2>

    @if ($booking->statusHistory->isEmpty())
        <p class="text-muted-ci mb-0">Belum ada riwayat status.</p>
    @else
        @foreach ($booking->statusHistory as $history)
            <div class="booking-summary-row">
                <span class="label">{{ $history->created_at->translatedFormat('d M Y, H:i') }}</span>
                <span class="value text-end">
                    {{ $history->statusLabel() }}
                    @if ($history->note)
                        <span class="d-block booking-hint">{{ $history->note }}</span>
                    @endif
                </span>
            </div>
        @endforeach
    @endif
</section>

<p class="detail-small-note mt-4 mb-0">Butuh bantuan? Hubungi pusat bantuan.</p>
@endsection
