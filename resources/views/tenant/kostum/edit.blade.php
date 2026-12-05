@extends('layouts.tenant')

@section('title', 'Edit Kostum')

@section('tenant')
<a href="{{ route('tenant.costumes.index') }}" class="link-arrow d-inline-block mb-4">&larr; Kembali ke daftar kostum</a>

<header class="tenant-header">
    <p class="hero-eyebrow mb-3">KOSTUM SAYA</p>
    <h1 class="catalog-title mb-3">Edit kostum</h1>
</header>

<form method="POST" action="{{ route('tenant.costumes.update', $costume) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('tenant.kostum._form')
</form>
@endsection
