@extends('layouts.app')

@section('title', 'Pembayaran '.$booking->booking_code)

@section('content')
@php
    $isMockDriver = config('cosplayin.payment.gateway') === 'mock';
    $instructions = $latestPayment?->instructions() ?? [];
    $vaNumber = $instructions['va_number'] ?? $instructions['virtual_account'] ?? null;
    $qrString = $instructions['qr_string'] ?? $instructions['qr_code'] ?? null;
    $deeplink = $instructions['deeplink'] ?? $instructions['checkout_url'] ?? $instructions['redirect_url'] ?? null;
    $paymentExpiresAt = $latestPayment?->expiresAt();
    $canChooseMethod = $booking->isPaymentDue() && (! $latestPayment || ! $latestPayment->isPending());
@endphp

<div class="ci-container py-4 pb-5">

    <a href="{{ route('orders.show', $booking) }}" class="link-arrow d-inline-block mb-4">&larr; Kembali ke detail sewa</a>

    <h1 class="catalog-title mb-3">Satu langkah lagi, siap tampil.</h1>

    <div class="booking-steps mb-5">
        <span>1 Pengajuan</span>
        <span class="step-line"></span>
        <span>2 Persetujuan tenant</span>
        <span class="step-line"></span>
        <span class="step-active">3 Pembayaran</span>
    </div>

    <div class="row g-4 align-items-start">

        {{-- Kiri: metode & instruksi pembayaran --}}
        <div class="col-lg-7">
            <div class="search-card p-4 p-lg-5">
                <h2 class="section-title fs-3 mb-4">Pembayaran</h2>

                {{-- Ringkas total --}}
                <div class="pay-summary-box mb-4">
                    <div class="text-muted-ci small mb-2">
                        {{ $booking->user->name ?? auth()->user()->name }} &middot; {{ $booking->booking_code }}
                    </div>
                    <div class="pay-total">{{ rupiah($booking->total) }}</div>
                    @if ($latestPayment && $latestPayment->fee() > 0)
                        <div class="detail-small-note mt-2 mb-0">
                            Biaya layanan {{ rupiah($latestPayment->fee()) }} &middot; Total tagihan
                            <strong>{{ rupiah($latestPayment->totalAmount()) }}</strong>
                        </div>
                    @endif
                </div>

                @if ($methodsError)
                    <div class="alert alert-warning" role="alert">
                        {{ $methodsError }}
                        <div class="small mt-1">Menampilkan daftar metode cadangan. Periksa konfigurasi .env bila masalah berlanjut.</div>
                    </div>
                @endif

                {{-- Pilih metode: hanya bila belum ada tagihan pending --}}
                @if ($canChooseMethod)
                    <form method="POST" action="{{ route('payment.store', $booking) }}">
                        @csrf

                        <div class="d-flex flex-column gap-3 mb-4">
                            @foreach ($methods as $code => $method)
                                @php
                                    $isPercent = ($method['fee_type'] ?? 'fixed') === 'percent';
                                    $feeValue = (float) ($method['fee'] ?? 0);
                                    $feeText = $isPercent
                                        ? rtrim(rtrim(number_format($feeValue, 2, ',', '.'), '0'), ',').'%'
                                        : rupiah((int) $feeValue);
                                    $expiresMinutes = $method['expires_minutes'] ?? null;
                                    $expiresText = $expiresMinutes
                                        ? ($expiresMinutes >= 1440 ? intdiv($expiresMinutes, 1440).' hari' : ($expiresMinutes >= 60 ? intdiv($expiresMinutes, 60).' jam' : $expiresMinutes.' menit'))
                                        : null;
                                @endphp
                                <label class="pay-method {{ $loop->first ? 'is-selected' : '' }}">
                                    <input type="radio" name="metode" value="{{ $code }}"
                                           @checked(old('metode', $loop->first ? $code : null) === $code) required>
                                    <div>
                                        <div class="pay-method-title">{{ $method['label'] ?? $code }}</div>
                                        <div class="pay-method-desc">
                                            @if ($feeValue > 0)
                                                Biaya {{ $feeText }}@if ($expiresText) &middot; @endif
                                            @endif
                                            @if ($expiresText)
                                                Berlaku {{ $expiresText }}
                                            @endif
                                        </div>
                                    </div>
                                    <span class="pay-method-chevron">&#8964;</span>
                                </label>
                            @endforeach
                        </div>

                        <p class="detail-small-note mb-4">Pembayaran diproses aman oleh payment gateway. Instruksi muncul setelah tagihan dibuat.</p>

                        <button type="submit" class="btn btn-primary w-100 auth-submit">Buat tagihan pembayaran &rarr;</button>
                    </form>

                    @if ($isMockDriver && $allowMockSuccess)
                        <form method="POST" action="{{ route('payment.mock', $booking) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary w-100 rounded-pill">Simulasi pembayaran berhasil (mock)</button>
                            <p class="detail-small-note mt-2 mb-0">Hanya tersedia pada driver mock.</p>
                        </form>
                    @endif
                @endif

                {{-- Detail tagihan + instruksi --}}
                @if ($latestPayment)
                    <div class="mt-4 pt-4 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="fw-semibold">Tagihan terakhir</div>
                            <span class="badge {{ $latestPayment->isPending() ? 'text-bg-warning' : ($latestPayment->status === App\Models\Payment::STATUS_SUCCESS ? 'text-bg-success' : 'text-bg-secondary') }}">
                                {{ $latestPayment->statusLabel() }}
                            </span>
                        </div>
                        <div class="booking-summary-row"><span class="label">Referensi</span><span class="value">{{ $latestPayment->external_id }}</span></div>
                        <div class="booking-summary-row"><span class="label">Metode</span><span class="value">{{ $latestPayment->methodLabel() }}</span></div>
                        <div class="booking-summary-row"><span class="label">Nominal</span><span class="value">{{ rupiah($latestPayment->amount) }}</span></div>
                        @if ($latestPayment->fee() > 0)
                            <div class="booking-summary-row"><span class="label">Biaya layanan</span><span class="value">{{ rupiah($latestPayment->fee()) }}</span></div>
                            <div class="booking-summary-row"><span class="label">Total tagihan</span><span class="value fw-semibold">{{ rupiah($latestPayment->totalAmount()) }}</span></div>
                        @endif
                        @if ($paymentExpiresAt)
                            <div class="booking-summary-row"><span class="label">Kedaluwarsa</span><span class="value">{{ $paymentExpiresAt->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span></div>
                        @endif
                    </div>

                    @if ($latestPayment->isPending())
                        <div class="mt-4 pt-4 border-top">
                            <div class="fw-semibold mb-3">Instruksi pembayaran</div>

                            @if ($vaNumber)
                                <p class="text-muted-ci mb-1">Nomor Virtual Account</p>
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <code class="fs-5">{{ $vaNumber }}</code>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-copy="{{ $vaNumber }}">Salin</button>
                                </div>
                            @endif

                            @if ($qrString)
                                <p class="text-muted-ci mb-1">QR String (bayar dengan aplikasi QRIS)</p>
                                <div class="mb-3">
                                    <code class="d-block text-break mb-2">{{ $qrString }}</code>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-copy="{{ $qrString }}">Salin QR string</button>
                                </div>
                            @endif

                            @if ($deeplink)
                                <p class="mb-3">
                                    <a href="{{ $deeplink }}" target="_blank" rel="noopener" class="btn btn-primary rounded-pill">
                                        Buka halaman pembayaran &rarr;
                                    </a>
                                </p>
                            @endif

                            @if ($isMockDriver)
                                <p class="detail-small-note mb-3">
                                    Driver <strong>mock</strong> sedang aktif. Gunakan tombol simulasi pembayaran berhasil
                                    atau instruksi manual di bagian bawah halaman ini.
                                </p>
                            @elseif (! $vaNumber && ! $qrString && ! $deeplink)
                                @php($otherInstructions = collect($instructions)->filter(fn ($value) => is_scalar($value) && filled($value)))
                                @if ($otherInstructions->isNotEmpty())
                                    <div class="mb-3">
                                        @foreach ($otherInstructions as $key => $value)
                                            <div class="booking-summary-row">
                                                <span class="label">{{ Illuminate\Support\Str::headline((string) $key) }}</span>
                                                <span class="value">{{ $value }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="detail-small-note mb-3">Instruksi pembayaran sedang disiapkan. Klik "Cek status" untuk memperbarui.</p>
                                @endif
                            @endif

                            <p class="detail-small-note mb-3">
                                Selesaikan pembayaran sebelum waktu kedaluwarsa. Status akan diperbarui otomatis, atau klik tombol cek status.
                            </p>

                            <div class="d-flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('payment.refresh', $booking) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary rounded-pill">Cek status pembayaran</button>
                                </form>

                                @if ($allowSimulation)
                                    <form method="POST" action="{{ route('payment.simulate', $booking) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="paid">
                                        <button type="submit" class="btn btn-success rounded-pill">Simulasi bayar berhasil</button>
                                    </form>

                                    <form method="POST" action="{{ route('payment.simulate', $booking) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="failed">
                                        <input type="hidden" name="reason" value="Simulasi gagal dari aplikasi">
                                        <button type="submit" class="btn btn-outline-danger rounded-pill">Simulasi gagal</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('payment.cancel', $booking) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary rounded-pill">Batalkan tagihan</button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($latestPayment->status === App\Models\Payment::STATUS_SUCCESS)
                        <div class="mt-4 pt-4 border-top">
                            <div class="fw-semibold mb-2">Tanda terima pembayaran</div>
                            <p class="mb-1">Pembayaran untuk pesanan <strong>{{ $booking->booking_code }}</strong> telah diterima sebesar <strong>{{ rupiah($latestPayment->totalAmount()) }}</strong>.</p>
                            <p class="mb-1">Tanggal pembayaran: {{ $latestPayment->paid_at?->format('d/m/Y H:i') }}</p>
                            <p class="mb-0">Status pesanan: {{ $booking->statusLabel() }}</p>
                        </div>
                    @elseif (in_array($latestPayment->status, [App\Models\Payment::STATUS_FAILED, App\Models\Payment::STATUS_EXPIRED, App\Models\Payment::STATUS_CANCELLED], true))
                        <div class="mt-4 pt-4 border-top">
                            <p class="mb-2">Tagihan ini sudah {{ strtolower($latestPayment->statusLabel()) }}. Silakan buat tagihan baru dengan metode pembayaran yang diinginkan.</p>
                        </div>
                    @endif
                @endif

                @if ($isMockDriver)
                    <div class="mt-4 pt-4 border-top">
                        <div class="fw-semibold mb-2">Instruksi pembayaran manual (mock)</div>
                        <p class="mb-1"><span class="text-muted-ci">Transfer Bank:</span> {{ $bankAccounts['transfer']['bank'] }} - {{ $bankAccounts['transfer']['number'] }} a.n. {{ $bankAccounts['transfer']['holder'] }}</p>
                        <p class="mb-1"><span class="text-muted-ci">E-Wallet:</span> {{ $bankAccounts['ewallet']['provider'] }} - {{ $bankAccounts['ewallet']['number'] }} a.n. {{ $bankAccounts['ewallet']['holder'] }}</p>
                        <p class="mb-0"><span class="text-muted-ci">QRIS:</span> {{ $bankAccounts['qris']['note'] }}</p>
                    </div>
                @endif
            </div>

            <p class="detail-small-note mt-4 mb-0">Butuh bantuan? Hubungi tenant atau pusat bantuan.</p>
        </div>

        {{-- Kanan: ringkasan --}}
        <div class="col-lg-5">
            <div class="search-card p-4 p-lg-5">
                <h2 class="section-title fs-3 mb-4">Ringkasan pesanan</h2>

                <div class="d-flex gap-3 align-items-start pb-4 mb-3 border-bottom">
                    <div style="width: 88px; height: 112px; flex-shrink: 0; border-radius: .75rem; overflow: hidden; background: var(--ci-placeholder);">
                        <img src="{{ $booking->costume->primaryImageUrl() }}" alt="Foto kostum {{ $booking->costume->character_name }}"
                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                    </div>
                    <div style="min-width: 0;">
                        <div class="fw-semibold fs-5 mb-1">{{ $booking->costume->character_name }}</div>
                        <div class="booking-hint mb-2">{{ $booking->costume->category?->name ?? 'Tanpa kategori' }} &middot; Ukuran {{ $booking->size }}</div>
                        <div class="booking-hint">{{ $booking->costume->tenant->store_name }}, {{ $booking->costume->city }}</div>
                    </div>
                </div>

                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted-ci">Tanggal sewa</span>
                    <span class="fw-medium">{{ tanggal_indonesia($booking->rental_date) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted-ci">Durasi</span>
                    <span class="fw-medium">{{ $booking->duration_days }} hari</span>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted-ci">Harga sewa</span>
                    <span class="fw-medium">{{ rupiah($booking->rental_price) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted-ci">Deposit (dikembalikan)</span>
                    <span class="fw-medium">{{ rupiah($booking->deposit) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted-ci">Ongkir</span>
                    <span class="fw-medium">{{ rupiah($booking->shipping_fee) }}</span>
                </div>

                <hr class="sidebar-divider my-4">

                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Total pembayaran</span>
                    <span class="pay-total">{{ rupiah($booking->total) }}</span>
                </div>
                <p class="booking-hint mt-3 mb-0">Harga sudah termasuk seluruh aksesori.</p>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-copy]').forEach(function (button) {
            button.addEventListener('click', async function () {
                try {
                    await navigator.clipboard.writeText(button.dataset.copy);
                    const original = button.textContent;
                    button.textContent = 'Tersalin';
                    setTimeout(function () { button.textContent = original; }, 2000);
                } catch (error) {
                    // Clipboard tidak tersedia: biarkan pengguna menyalin manual.
                }
            });
        });

        @if ($latestPayment && $latestPayment->isPending())
        (function () {
            const statusUrl = @json(route('payment.status', $booking));
            const currentStatus = @json($latestPayment->status);
            let stopped = false;

            const timer = setInterval(async function () {
                if (stopped) return;

                try {
                    const response = await fetch(statusUrl, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) return;

                    const data = await response.json();
                    const status = data.payment ? data.payment.status : null;

                    if (status && status !== currentStatus) {
                        stopped = true;
                        clearInterval(timer);
                        window.location.reload();
                    }
                } catch (error) {
                    // Abaikan gangguan jaringan sementara; polling berikutnya mencoba lagi.
                }
            }, 5000);
        })();
        @endif
    });
</script>
@endpush
