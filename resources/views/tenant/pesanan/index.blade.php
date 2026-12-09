@extends('layouts.tenant')

@section('title', 'Pesanan Tenant')

@section('tenant')
<header class="tenant-header">
    <p class="hero-eyebrow mb-2">DASHBOARD TENANT</p>
    <h1 class="catalog-title mb-0">Pesanan</h1>
</header>

<nav class="tenant-order-tabs mb-3" aria-label="Filter status pesanan">
    @foreach ([
        '' => 'Semua',
        \App\Models\Booking::STATUS_WAITING_CONFIRMATION => 'Menunggu persetujuan',
        \App\Models\Booking::STATUS_WAITING_PAYMENT => 'Menunggu pembayaran',
        \App\Models\Booking::STATUS_RENTED => 'Sedang disewa',
        \App\Models\Booking::STATUS_COMPLETED => 'Selesai',
        \App\Models\Booking::STATUS_REJECTED => 'Ditolak',
    ] as $status => $label)
        <a href="{{ route('tenant.orders.index', array_filter(['status' => $status, 'q' => $filters['q'] ?? null])) }}"
           class="tenant-order-tab {{ ($filters['status'] ?? '') === $status ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</nav>

<section class="search-card p-4 p-lg-5">
    <div class="admin-panel-header tenant-table-header">
        <h2 class="section-title fs-4 mb-0">Daftar pesanan</h2>

        <form method="GET" action="{{ route('tenant.orders.index') }}" class="tenant-search-form">
            @if (($filters['status'] ?? '') !== '')
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <label for="q" class="visually-hidden">Cari pesanan</label>
            <input id="q"
                   name="q"
                   type="search"
                   value="{{ $filters['q'] ?? '' }}"
                   class="form-control rounded-pill"
                           placeholder="Cari kode atau nama penyewa">
        </form>
    </div>

    @if ($bookings->isEmpty())
        <div class="catalog-empty-state p-5 text-center text-muted-ci">Belum ada pesanan untuk filter ini.</div>
    @else
        <div class="table-responsive">
            <table class="table-admin tenant-table tenant-orders-table">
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
                    @foreach ($bookings as $booking)
                        @php
                            $isSelected = $selectedBooking?->is($booking) ?? false;
                            $selectionUrl = route('tenant.orders.index', array_filter([
                                'status' => $filters['status'] ?? null,
                                'q' => $filters['q'] ?? null,
                                'page' => $bookings->currentPage() > 1 ? $bookings->currentPage() : null,
                                'selected' => $booking->id,
                            ]));
                        @endphp
                        <tr class="tenant-order-row {{ $isSelected ? 'is-selected' : '' }}"
                            data-order-url="{{ $selectionUrl }}"
                            tabindex="0"
                            role="link"
                            aria-label="Pilih pesanan {{ $booking->booking_code }}"
                            @if ($isSelected) aria-current="true" @endif>
                            <td data-label="ID pesanan">
                                <a href="{{ $selectionUrl }}" class="tenant-order-select">#{{ $booking->booking_code }}</a>
                            </td>
                            <td data-label="Penyewa / Kostum">
                                <strong class="d-block">{{ $booking->user?->name ?? $booking->booker_name }}</strong>
                                <span class="text-muted-ci">{{ $booking->costume?->character_name ?? '-' }}</span>
                            </td>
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

        @if ($selectedBooking)
            @php
                $canRecordReturn = in_array($selectedBooking->status, [
                    \App\Models\Booking::STATUS_PAID,
                    \App\Models\Booking::STATUS_READY_TO_PROCESS,
                    \App\Models\Booking::STATUS_RENTED,
                    \App\Models\Booking::STATUS_RETURNED,
                ], true)
                    && ! $selectedBooking->returnItem?->actual_return_date
                    && ($selectedBooking->status === \App\Models\Booking::STATUS_RETURNED || $selectedBooking->canStartReturn());
            @endphp

            <div class="row g-3 mt-2 tenant-order-detail-panels">
                <div class="col-12 col-lg-7">
                    <section class="search-card p-3 p-lg-4 h-100">
                        <h2 class="section-title fs-5 mb-1">Detail pengajuan</h2>
                        <p class="text-muted-ci small mb-3">Data penyewa, tanggal &amp; durasi, ukuran, kostum</p>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <span class="booking-hint d-block">Penyewa</span>
                                <strong>{{ $selectedBooking->user?->name ?? $selectedBooking->booker_name }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="booking-hint d-block">Kostum</span>
                                <strong>{{ $selectedBooking->costume?->character_name ?? '-' }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="booking-hint d-block">Tanggal &amp; durasi sewa</span>
                                <strong>{{ tanggal_indonesia($selectedBooking->rental_date) }} - {{ tanggal_indonesia($selectedBooking->return_date) }} ({{ $selectedBooking->duration_days }} hari)</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="booking-hint d-block">Ukuran &amp; total</span>
                                <strong>{{ $selectedBooking->size }} &middot; {{ rupiah($selectedBooking->total) }}</strong>
                            </div>
                        </div>

                        <div class="mt-4">
                            <h3 class="section-title fs-6 mb-2">Foto KTP</h3>
                            @if ($ktpAvailable)
                                <iframe src="{{ route('tenant.ktp.show', $selectedBooking) }}" title="Dokumen KTP penyewa" class="tenant-order-ktp-frame"></iframe>
                            @else
                                <div class="tenant-ktp-missing">Dokumen KTP belum tersedia.</div>
                            @endif
                        </div>

                        @if ($selectedBooking->status === \App\Models\Booking::STATUS_WAITING_CONFIRMATION)
                            <div class="tenant-order-actions mt-3">
                                <form method="POST" action="{{ route('tenant.bookings.approve', $selectedBooking) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary w-100">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('tenant.bookings.reject', $selectedBooking) }}">
                                    @csrf
                                    <label for="rejectionReason" class="visually-hidden">Alasan penolakan</label>
                                    <input id="rejectionReason" type="text" name="alasan_penolakan" class="form-control auth-input" placeholder="Alasan penolakan / penuh" required>
                                    <button type="submit" class="btn btn-outline-secondary w-100">Tolak / penuh</button>
                                </form>
                            </div>
                        @else
                            <div class="tenant-order-status-note mt-3">
                                Pengajuan sudah ditanggapi. Status pesanan: <strong>{{ $selectedBooking->statusLabel() }}</strong>.
                                @if ($selectedBooking->rejection_reason)
                                    <span class="d-block mt-1">Alasan: {{ $selectedBooking->rejection_reason }}</span>
                                @endif
                            </div>
                        @endif
                    </section>
                </div>

                <div class="col-12 col-lg-5">
                    <section class="search-card p-3 p-lg-4 h-100">
                        <h2 class="section-title fs-5 mb-3">Pengembalian</h2>

                        @if ($selectedBooking->returnItem?->actual_return_date)
                            <p class="mb-2">Tanggal pengembalian <span class="float-end">{{ tanggal_indonesia($selectedBooking->returnItem->actual_return_date) }}</span></p>
                            <p class="mb-2">Kondisi kostum <span class="float-end">{{ $selectedBooking->returnItem->conditionLabel() }}</span></p>
                            <p class="mb-0">Denda keterlambatan <strong class="float-end">{{ rupiah($selectedBooking->returnItem->late_fee) }}</strong></p>
                        @elseif ($canRecordReturn)
                            <form method="POST" action="{{ route('tenant.returns.verify', $selectedBooking) }}" id="tenantReturnForm">
                                @csrf
                                <label for="actualReturnDate" class="form-label auth-label">Tanggal pengembalian</label>
                                <input id="actualReturnDate"
                                       name="tanggal_kembali_aktual"
                                       type="date"
                                       max="{{ now()->toDateString() }}"
                                       value="{{ old('tanggal_kembali_aktual') }}"
                                       data-due-date="{{ $selectedBooking->return_date->toDateString() }}"
                                       data-fee-per-day="{{ $lateFeePerDay }}"
                                       class="form-control auth-input mb-3"
                                       required>

                                <label for="returnCondition" class="form-label auth-label">Kondisi kostum</label>
                                <select id="returnCondition" name="kondisi" class="form-select auth-input mb-3" required>
                                    <option value="" disabled @selected(old('kondisi') === null)>Pilih kondisi kostum</option>
                                    <option value="good" @selected(old('kondisi') === 'good')>Baik dan lengkap</option>
                                    <option value="damaged_lost" @selected(old('kondisi') === 'damaged_lost')>Rusak / hilang</option>
                                </select>

                                <label for="lateFeeValue" class="form-label auth-label">Denda keterlambatan (otomatis)</label>
                                <output id="lateFeeValue" class="form-control auth-input mb-3">Rp0</output>
                                <button type="submit" class="btn btn-primary w-100">Simpan &amp; selesaikan</button>
                            </form>

                            @push('scripts')
                                <script>
                                    const returnDateInput = document.getElementById('actualReturnDate');
                                    const lateFeeValue = document.getElementById('lateFeeValue');
                                    const updateLateFee = () => {
                                        const toUtcDate = (value) => {
                                            const [year, month, day] = value.split('-').map(Number);
                                            return Date.UTC(year, month - 1, day);
                                        };
                                        const actualDate = returnDateInput.value;
                                        const dueDate = returnDateInput.dataset.dueDate;
                                        const daysLate = actualDate
                                            ? Math.max(0, Math.round((toUtcDate(actualDate) - toUtcDate(dueDate)) / 86400000))
                                            : 0;
                                        const fee = daysLate * Number(returnDateInput.dataset.feePerDay);
                                        lateFeeValue.textContent = new Intl.NumberFormat('id-ID', {
                                            style: 'currency',
                                            currency: 'IDR',
                                            maximumFractionDigits: 0,
                                        }).format(fee);
                                    };

                                    returnDateInput.addEventListener('change', updateLateFee);
                                    updateLateFee();
                                </script>
                            @endpush
                        @else
                            <p class="text-muted-ci mb-0">
                                @if ($selectedBooking->status === \App\Models\Booking::STATUS_RETURNED)
                                    Pengembalian siap diverifikasi saat kostum diterima.
                                @else
                                    Form pengembalian tersedia setelah masa sewa berakhir.
                                @endif
                            </p>
                        @endif
                    </section>
                </div>
            </div>
        @endif

        <div class="d-flex justify-content-center mt-4">
            {{ $bookings->links() }}
        </div>
    @endif
</section>

@push('scripts')
    <script>
        document.querySelectorAll('.tenant-order-row[data-order-url]').forEach((row) => {
            row.addEventListener('click', (event) => {
                if (! event.target.closest('a, button, input, select, textarea, form')) {
                    window.location.assign(row.dataset.orderUrl);
                }
            });

            row.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    window.location.assign(row.dataset.orderUrl);
                }
            });
        });
    </script>
@endpush
@endsection
