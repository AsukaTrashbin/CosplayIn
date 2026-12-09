@extends('layouts.tenant')

@section('title', 'Detail Pesanan '.$booking->booking_code)

@section('tenant')
@php
    $costume = $booking->costume;
    $imageUrl = $costume?->primaryImageUrl();
    $hasImage = $imageUrl && ! str_contains($imageUrl, 'placeholder.svg');
@endphp

<a href="{{ route('tenant.orders.index') }}" class="link-arrow d-inline-block mb-4">Kembali ke daftar pesanan</a>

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

<div class="row g-3 align-items-start">
    <div class="col-lg-7">
        <section class="search-card p-3 p-lg-4 mb-3">
            <h2 class="section-title fs-5 mb-3">Detail pengajuan</h2>
            <div class="row g-3">
                <div class="col-md-6"><span class="booking-hint d-block">Penyewa</span><strong>{{ $booking->user?->name ?? $booking->booker_name }}</strong></div>
                <div class="col-md-6"><span class="booking-hint d-block">Kostum</span><strong>{{ $costume?->character_name ?? '-' }}</strong></div>
                <div class="col-md-6"><span class="booking-hint d-block">Ukuran</span><strong>{{ $booking->size }}</strong></div>
                <div class="col-md-6"><span class="booking-hint d-block">Durasi</span><strong>{{ $booking->duration_days }} hari</strong></div>
                <div class="col-md-6"><span class="booking-hint d-block">Tanggal sewa</span><strong>{{ tanggal_indonesia($booking->rental_date) }} - {{ tanggal_indonesia($booking->return_date) }}</strong></div>
                <div class="col-md-6"><span class="booking-hint d-block">Total</span><strong>{{ rupiah($booking->total) }}</strong></div>
            </div>

            <div class="mt-4">
                <h3 class="section-title fs-6 mb-2">Kartu identitas (KTP)</h3>
                @if ($ktpAvailable)
                    <iframe src="{{ route('tenant.ktp.show', $booking) }}" title="Dokumen KTP penyewa" class="tenant-ktp-frame"></iframe>
                @else
                    <p class="text-muted-ci mb-0">Dokumen KTP belum tersedia.</p>
                @endif
            </div>

            @if ($booking->status === \App\Models\Booking::STATUS_WAITING_CONFIRMATION)
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <form method="POST" action="{{ route('tenant.bookings.approve', $booking) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('tenant.bookings.reject', $booking) }}" class="d-flex gap-2">
                        @csrf
                        <input type="text" name="alasan_penolakan" class="form-control" placeholder="Alasan penolakan" required>
                        <button type="submit" class="btn btn-outline-secondary">Tolak</button>
                    </form>
                </div>
            @endif
        </section>

        <section class="search-card p-3 p-lg-4">
            <h2 class="section-title fs-5 mb-3">Kostum disewa</h2>
            <div class="d-flex gap-3 align-items-center">
                <div class="booking-summary-media">
                    @if ($hasImage)<img src="{{ $imageUrl }}" alt="Foto kostum {{ $costume->character_name }}" style="object-fit: cover;">@endif
                </div>
                <div>
                    <strong>{{ $costume?->character_name ?? '-' }}</strong>
                    <p class="text-muted-ci small mb-0">{{ $costume?->film_name ?: ($costume?->category?->name ?? 'Kostum') }} &middot; Ukuran {{ $booking->size }}</p>
                    <p class="text-muted-ci small mb-0">{{ $booking->rentalPeriodShort() }} ({{ $booking->duration_days }} hari)</p>
                </div>
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="search-card p-3 p-lg-4">
            <h2 class="section-title fs-5 mb-3">Pengembalian</h2>
            @if (in_array($booking->status, [\App\Models\Booking::STATUS_PAID, \App\Models\Booking::STATUS_READY_TO_PROCESS, \App\Models\Booking::STATUS_RENTED, \App\Models\Booking::STATUS_RETURNED], true) && ! $booking->returnItem?->actual_return_date)
                <form method="POST" action="{{ route('tenant.returns.verify', $booking) }}" id="tenantReturnForm">
                    @csrf
                    <label for="actualReturnDate" class="form-label auth-label">Tanggal pengembalian</label>
                    <input id="actualReturnDate" name="tanggal_kembali_aktual" type="date" max="{{ now()->toDateString() }}"
                           value="{{ old('tanggal_kembali_aktual', $booking->returnItem->actual_return_date?->toDateString() ?? now()->toDateString()) }}"
                           data-due-date="{{ $booking->return_date->toDateString() }}" class="form-control auth-input mb-3" required>
                    <label for="returnCondition" class="form-label auth-label">Kondisi kostum</label>
                    <select id="returnCondition" name="kondisi" class="form-select auth-input mb-3" required>
                        <option value="good" @selected(old('kondisi') === 'good')>Baik dan lengkap</option>
                        <option value="damaged_lost" @selected(old('kondisi') === 'damaged_lost')>Rusak / hilang</option>
                    </select>
                    <div class="booking-summary-row mb-3"><span class="label">Total keterlambatan</span><strong id="lateFeeValue">Rp0</strong></div>
                    <input type="number" name="klaim_kerusakan" min="0" class="form-control auth-input mb-3" placeholder="Klaim kerusakan (opsional)">
                    <button type="submit" class="btn btn-primary w-100">Simpan &amp; selesaikan</button>
                </form>
                @push('scripts')
                    <script>
                        const returnDateInput = document.getElementById('actualReturnDate');
                        const lateFeeValue = document.getElementById('lateFeeValue');
                        const updateLateFee = () => {
                            const daysLate = Math.max(0, Math.ceil((new Date(returnDateInput.value) - new Date(returnDateInput.dataset.dueDate)) / 86400000));
                            lateFeeValue.textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(daysLate * 20000);
                        };
                        returnDateInput.addEventListener('change', updateLateFee);
                        updateLateFee();
                    </script>
                @endpush
            @elseif ($booking->returnItem?->actual_return_date)
                <p class="mb-1">Tanggal diterima: {{ tanggal_indonesia($booking->returnItem->actual_return_date) }}</p>
                <p class="mb-1">Kondisi: {{ $booking->returnItem->conditionLabel() }}</p>
                <p class="mb-0">Denda keterlambatan: {{ rupiah($booking->returnItem->late_fee) }}</p>
            @else
                <p class="text-muted-ci mb-0">Belum ada pengembalian yang diajukan penyewa.</p>
            @endif
        </section>
        <section class="search-card p-3 p-lg-4 mt-3">
            <h2 class="section-title fs-6 mb-3">Pembayaran</h2>
            <p class="mb-1">Metode: {{ $booking->latestPayment?->methodLabel() ?? '-' }}</p>
            <p class="mb-0">Status: {{ $booking->latestPayment?->statusLabel() ?? $booking->paymentStatusLabel() }}</p>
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
