@extends('layouts.tenant')

@section('title', 'Kategori Kostum')

@section('tenant')
<header class="admin-header tenant-header">
    <div>
        <p class="hero-eyebrow mb-3">KATEGORI KOSTUM</p>
        <h1 class="catalog-title mb-3">Kategori kostum</h1>
        <p class="text-muted-ci mb-0">Atur kategori untuk mengelompokkan kostum tokomu.</p>
    </div>

    <a href="{{ route('tenant.categories.create') }}" class="btn btn-primary rounded-pill tenant-cta">
        Tambah kategori
    </a>
</header>

<section class="search-card p-4 p-lg-5">
    <div class="admin-panel-header">
        <h2 class="section-title fs-4 mb-0">Daftar kategori</h2>
    </div>

    @if ($categories->isEmpty())
        <div class="catalog-empty-state p-5 text-center text-muted-ci">Belum ada kategori.</div>
    @else
        <div class="table-responsive">
            <table class="table-admin tenant-kategori-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Jumlah kostum</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td data-label="Nama">
                                {{ $category->name }}
                                @if ($category->tenant_id === null)
                                    <span class="text-muted-ci small">&middot; Global</span>
                                @endif
                            </td>
                            <td data-label="Jumlah kostum">{{ $category->costumes_count }}</td>
                            <td data-label="Aksi">
                                @if ($category->tenant_id !== null)
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <a href="{{ route('tenant.categories.edit', $category) }}" class="link-arrow">Edit</a>

                                        <form method="POST" action="{{ route('tenant.categories.destroy', $category) }}"
                                              onsubmit="return confirm('Hapus kategori ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-secondary rounded-pill btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted-ci small">Dikelola admin</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-5">
            {{ $categories->links() }}
        </div>
    @endif
</section>
@endsection
