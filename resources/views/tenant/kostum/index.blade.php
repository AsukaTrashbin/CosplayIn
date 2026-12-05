@extends('layouts.tenant')

@section('title', 'Kostum Saya')

@section('tenant')
<header class="admin-header tenant-header">
    <div>
        <p class="hero-eyebrow mb-3">KOSTUM SAYA</p>
        <h1 class="catalog-title mb-3">Koleksi kostum</h1>
        <p class="text-muted-ci mb-0">Kelola kostum yang tampil di katalog tokomu.</p>
    </div>

    <a href="{{ route('tenant.costumes.create') }}" class="btn btn-primary rounded-pill tenant-cta">
        Tambah kostum baru &rarr;
    </a>
</header>

<form method="GET" action="{{ route('tenant.costumes.index') }}">
    <section class="search-card catalog-search-bar">
        <div class="row g-3 g-lg-0 align-items-center">
            <div class="col-12 col-lg-5 pe-lg-4 search-field">
                <label for="q" class="search-label d-block mb-2">Kata kunci</label>
                <input id="q"
                       name="q"
                       type="search"
                       value="{{ $filters['q'] ?? '' }}"
                       class="form-control catalog-search-input"
                       placeholder="Cari nama karakter">
            </div>

            <div class="col-12 col-lg-4 px-lg-4 search-field">
                <label for="status" class="search-label d-block mb-2">Status</label>
                <select id="status" name="status" class="form-select catalog-inline-select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-lg-3 ps-lg-4 mt-3 mt-lg-0">
                <button type="submit" class="btn btn-primary rounded-pill w-100">Cari</button>
            </div>
        </div>
    </section>
</form>

@if ($costumes->isEmpty())
    <div class="catalog-empty-state p-5 text-center text-muted-ci mt-4">Belum ada kostum. Tambahkan kostum pertamamu.</div>
@else
    <div class="row g-4 mt-1">
        @foreach ($costumes as $costume)
            @php
                $imageUrl = $costume->primaryImageUrl();
                $hasImage = $imageUrl && ! str_contains($imageUrl, 'placeholder.svg');
            @endphp

            <div class="col-12 col-sm-6 col-xl-4">
                <article class="costume-card catalog-card h-100 d-flex flex-column">
                    <div class="catalog-card-media mb-3 position-relative" style="border-radius: 0.65rem; overflow: hidden;">
                        @if ($hasImage)
                            <img src="{{ $imageUrl }}"
                                 alt="Foto kostum {{ $costume->character_name }}"
                                 style="width: 100%; height: 100%; object-fit: cover; display: block;">
                        @endif

                        <span class="position-absolute top-0 end-0 m-2 {{ $costume->is_active ? 'badge-available' : 'badge-unavailable' }}">
                            {{ $costume->is_active ? 'Tersedia' : 'Tidak tersedia' }}
                        </span>
                    </div>

                    <div class="px-2 pb-2 d-flex flex-column flex-grow-1">
                        <div class="catalog-card-title mb-1">{{ $costume->character_name }}</div>
                        <div class="catalog-card-meta mb-2">
                            {{ $costume->category?->name ?? 'Tanpa kategori' }} &middot; {{ $costume->sizeRangeLabel() }}
                        </div>
                        <div class="costume-price mb-3">
                            {{ rupiah($costume->price_per_day) }}
                            <span class="per-day">/ hari</span>
                        </div>

                        <div class="mt-auto d-flex align-items-center justify-content-between gap-2">
                            <span class="booking-hint">Stok total {{ $costume->totalStock() }}</span>
                            <div class="d-flex gap-3">
                                <a href="{{ route('tenant.costumes.edit', $costume) }}" class="link-arrow">Edit</a>
                                <a href="{{ route('tenant.costumes.schedule', $costume) }}" class="link-arrow">Jadwal</a>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>

    <div class="d-flex justify-content-center mt-5">
        {{ $costumes->links() }}
    </div>
@endif
@endsection
