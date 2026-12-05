@extends('layouts.tenant')

@section('title', 'Tambah Kategori')

@section('tenant')
<a href="{{ route('tenant.categories.index') }}" class="link-arrow d-inline-block mb-4">&larr; Kembali ke daftar kategori</a>

<header class="tenant-header">
    <p class="hero-eyebrow mb-3">KATEGORI KOSTUM</p>
    <h1 class="catalog-title mb-3">Tambah kategori</h1>
</header>

<div class="row">
    <div class="col-lg-6">
        <section class="search-card p-4 p-lg-5">
            <form method="POST" action="{{ route('tenant.categories.store') }}">
                @csrf

                <div class="mb-4">
                    <label for="name" class="form-label auth-label">Nama kategori</label>
                    <input id="name"
                           name="name"
                           type="text"
                           value="{{ old('name') }}"
                           class="form-control auth-input @error('name') is-invalid @enderror"
                           required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary w-100 auth-submit">Simpan kategori</button>
            </form>
        </section>
    </div>
</div>
@endsection
