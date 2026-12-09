@extends('layouts.tenant')

@section('title', 'Profil Toko')

@section('tenant')
<header class="tenant-header">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <p class="hero-eyebrow mb-2">DASHBOARD TENANT</p>
            <h1 class="catalog-title tenant-profile-title mb-0">{{ $tenant->store_name }}</h1>
        </div>
        <a href="{{ route('tenant.profile.edit', request()->boolean('edit') ? [] : ['edit' => 1]) }}" class="btn btn-primary">
            {{ request()->boolean('edit') ? 'Batal' : 'Edit Profile' }}
        </a>
    </div>
</header>

@if (request()->boolean('edit'))
<div class="row g-4 align-items-start">
    <div class="col-lg-7">
        <section class="search-card p-4 p-lg-5">
            <form method="POST" action="{{ route('tenant.profile.update') }}" enctype="multipart/form-data">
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
                    <label for="description" class="form-label auth-label">Deskripsi toko</label>
                    <textarea id="description" name="description" rows="3" class="form-control auth-input">{{ old('description', $tenant->description) }}</textarea>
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
                    <label for="email" class="form-label auth-label">Email toko</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $tenant->email) }}" class="form-control auth-input @error('email') is-invalid @enderror">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-4">
                    <label for="whatsapp" class="form-label auth-label">WhatsApp</label>
                    <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $tenant->whatsapp) }}" class="form-control auth-input">
                </div>

                <div class="mb-4">
                    <label for="instagram" class="form-label auth-label">Instagram</label>
                    <input id="instagram" name="instagram" type="text" value="{{ old('instagram', $tenant->instagram) }}" class="form-control auth-input">
                </div>

                <div class="mb-4">
                    <label for="operating_hours" class="form-label auth-label">Jam operasional</label>
                    <input id="operating_hours" name="operating_hours" type="text" value="{{ old('operating_hours', $tenant->operating_hours) }}" class="form-control auth-input">
                </div>

                <div class="mb-4">
                    <label for="bank_account" class="form-label auth-label">Rekening</label>
                    <input id="bank_account" name="bank_account" type="text" value="{{ old('bank_account', $tenant->bank_account) }}" class="form-control auth-input">
                </div>
                <div class="mb-4">
                    <label for="profile_photo" class="form-label auth-label">Foto Profile</label>
                    <input id="profile_photo" name="profile_photo" type="file" accept="image/*"
                           class="form-control auth-input @error('profile_photo') is-invalid @enderror">
                    @error('profile_photo')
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
@else
<section class="search-card p-4 p-lg-5 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-4 mb-4">
        <div class="tenant-profile-avatar" style="width: 120px; height: 120px; border: 2px solid var(--ci-border); border-radius: 8px; overflow: hidden; background: var(--ci-bg);">
            @if ($tenant->profile_photo)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url('profile_photos/' . $tenant->profile_photo) }}" alt="{{ $tenant->store_name }}" style="width: 100%; height: 100%; object-fit: cover;">
            @else
                <span class="text-muted-ci small d-flex align-items-center justify-content-center" style="width: 100%; height: 100%;">Belum ada foto</span>
            @endif
        </div>
        <div>
            <h2 class="section-title fs-4 mb-1">{{ $tenant->store_name }}</h2>
            <p class="text-muted-ci mb-2">Bergabung sejak {{ $tenant->joined_at?->format('Y') ?? $tenant->created_at->format('Y') }}</p>
            <span class="badge-available">Terverifikasi</span>
            <span class="badge-available">★ {{ number_format($averageRating, 1, ',', '.') }} / 5</span>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-12 col-md-4"><div class="admin-kpi-card tenant-profile-kpi"><strong>{{ number_format($totalReviews, 0, ',', '.') }}</strong><span class="d-block text-muted-ci">Ulasan</span></div></div>
        <div class="col-12 col-md-4"><div class="admin-kpi-card tenant-profile-kpi"><strong>{{ number_format($totalCostumes, 0, ',', '.') }}</strong><span class="d-block text-muted-ci">Kostum aktif</span></div></div>
        <div class="col-12 col-md-4"><div class="admin-kpi-card tenant-profile-kpi"><strong>{{ number_format($completedOrders, 0, ',', '.') }}</strong><span class="d-block text-muted-ci">Total pesanan selesai</span></div></div>
    </div>
</section>
<div class="row g-3">
    <div class="col-lg-6">
        <section class="search-card p-4 h-100">
            <h2 class="section-title fs-5 mb-3">Informasi toko</h2>
            <p class="mb-1"><span class="text-muted-ci">Nama tenant</span><br><strong>{{ $tenant->store_name }}</strong></p>
            <p class="mb-1 mt-3"><span class="text-muted-ci">Deskripsi</span><br>{{ $tenant->description ?: 'Penyewaan kostum cosplay.' }}</p>
            <p class="mb-0 mt-3"><span class="text-muted-ci">Alamat</span><br>{{ $tenant->address }}, {{ $tenant->city }}</p>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="search-card p-4 h-100">
            <h2 class="section-title fs-5 mb-3">Kontak &amp; operasional</h2>
            <p class="mb-2">Email <span class="float-end">{{ $tenant->email ?: '-' }}</span></p>
            <p class="mb-2">WhatsApp <span class="float-end">{{ $tenant->whatsapp ?: $tenant->phone ?: '-' }}</span></p>
            <p class="mb-2">Instagram <span class="float-end">{{ $tenant->instagram ?: '-' }}</span></p>
            <p class="mb-2">Jam operasional <span class="float-end">{{ $tenant->operating_hours ?: '-' }}</span></p>
            <p class="mb-0">Rekening <span class="float-end">{{ $tenant->bank_account ?: '-' }}</span></p>
        </section>
    </div>
</div>
@endif
@endsection
