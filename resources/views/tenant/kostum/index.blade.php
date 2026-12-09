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
        Tambah kostum baru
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
    <section class="search-card p-3 p-lg-4 mt-3">
        <div class="table-responsive">
            <table class="table-admin tenant-costume-table">
                <thead>
                    <tr><th style="font-weight: bold; width: 14%;">Foto</th><th style="font-weight: bold; width: 16%;">Karakter</th><th style="font-weight: bold; width: 13%;">Kategori</th><th style="font-weight: bold; width: 10%;">Ukuran</th><th style="font-weight: bold; width: 7%;">Stok</th><th style="font-weight: bold; width: 14%;">Harga / hari</th><th style="font-weight: bold; width: 13%;">Aksi</th><th style="font-weight: bold; width: 13%;">Jadwal</th></tr>
                </thead>
                <tbody>
                    @foreach ($costumes as $costume)
                        <tr>
                            <td data-label="Foto">
                                <img src="{{ $costume->primaryImageUrl() }}" alt="Foto {{ $costume->character_name }}" class="tenant-costume-thumb">
                            </td>
                            <td data-label="Karakter">
                                <strong>{{ $costume->character_name }}</strong>
                                <span class="d-block text-muted-ci small">{{ $costume->film_name ?: 'Sumber belum diisi' }}</span>
                            </td>
                            <td data-label="Kategori">{{ $costume->category?->name ?? 'Tanpa kategori' }}</td>
                            <td data-label="Ukuran">{{ implode('/', $costume->availableSizes()) ?: '-' }}</td>
                            <td data-label="Stok">{{ number_format($costume->totalStock(), 0, ',', '.') }}</td>
                            <td data-label="Harga / hari">{{ rupiah($costume->price_per_day) }}</td>
                            <td data-label="Aksi"><a href="{{ route('tenant.costumes.edit', $costume) }}" class="link-arrow">Edit</a></td>
                            <td data-label="Jadwal"><a href="{{ route('tenant.costumes.schedule', $costume) }}" class="link-arrow">Jadwal</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="d-flex justify-content-center mt-5">
        {{ $costumes->links() }}
    </div>
@endif
@endsection
