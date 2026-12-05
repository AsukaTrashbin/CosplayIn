@extends('layouts.tenant')

@section('title', 'Profil Toko')

@section('tenant')
<header class="tenant-header">
    <p class="hero-eyebrow mb-3">PROFIL TOKO</p>
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <h1 class="catalog-title mb-0">{{ $tenant->store_name }}</h1>
        <span class="{{ $tenant->isActive() ? 'badge-available' : 'badge-unavailable' }}">
            {{ $tenant->statusLabel() }}
        </span>
    </div>
    <p class="text-muted-ci mb-0">Informasi ini tampil di halaman tenant untuk customer.</p>
</header>

<div class="row g-4 align-items-start">
    <div class="col-lg-7">
        <section class="search-card p-4 p-lg-5">
            <form method="POST" action="{{ route('tenant.profile.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label for="store_name" class="form-label auth-label">Nama toko</label>
                    <input id="store_name"
                           name="store_name"
                           type="text"
                           value="{{ old('store_name', $tenant->store_name) }}"
                           class="form-control auth-input @error('store_name') is-invalid @enderror"
                           required>
                    @error('store_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="city" class="form-label auth-label">Kota</label>
                    <input id="city"
                           name="city"
                           type="text"
                           value="{{ old('city', $tenant->city) }}"
                           class="form-control auth-input @error('city') is-invalid @enderror"
                           required>
                    @error('city')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="address" class="form-label auth-label">Alamat toko</label>
                    <textarea id="address"
                              name="address"
                              rows="3"
                              class="form-control auth-input @error('address') is-invalid @enderror"
                              required>{{ old('address', $tenant->address) }}</textarea>
                    @error('address')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="phone" class="form-label auth-label">Nomor telepon</label>
                    <input id="phone"
                           name="phone"
                           type="text"
                           value="{{ old('phone', $tenant->phone) }}"
                           class="form-control auth-input @error('phone') is-invalid @enderror">
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="legal_name" class="form-label auth-label">Nama legal pemilik</label>
                    <input id="legal_name"
                           name="legal_name"
                           type="text"
                           value="{{ old('legal_name', $tenant->legal_name) }}"
                           class="form-control auth-input @error('legal_name') is-invalid @enderror"
                           required>
                    @error('legal_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="legal_id_number" class="form-label auth-label">Nomor identitas legal</label>
                    <input id="legal_id_number"
                           name="legal_id_number"
                           type="text"
                           value="{{ old('legal_id_number', $tenant->legal_id_number) }}"
                           class="form-control auth-input @error('legal_id_number') is-invalid @enderror"
                           @if ($tenant->isActive()) readonly @endif
                           required>
                    @if ($tenant->isActive())
                        <div class="booking-hint mt-1">Nomor identitas tidak dapat diubah setelah terverifikasi.</div>
                    @endif
                    @error('legal_id_number')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary w-100 auth-submit">Simpan perubahan</button>
            </form>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="search-card p-4 p-lg-5">
            <h2 class="section-title fs-4 mb-4">Ringkasan toko</h2>

            <div class="booking-summary-row">
                <span class="label">Rating rata-rata</span>
                <span class="value">
                    {{ $averageRating > 0 ? number_format($averageRating, 1, ',', '.').' / 5' : 'Belum ada rating' }}
                </span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Total kostum</span>
                <span class="value">{{ number_format($totalCostumes, 0, ',', '.') }}</span>
            </div>
            <div class="booking-summary-row">
                <span class="label">Total pesanan selesai</span>
                <span class="value">{{ number_format($completedOrders, 0, ',', '.') }}</span>
            </div>

            <hr class="sidebar-divider my-4">

            <a href="{{ route('tenant.show', $tenant) }}" class="link-arrow">Lihat halaman publik toko</a>
        </section>
    </div>
</div>
@endsection
