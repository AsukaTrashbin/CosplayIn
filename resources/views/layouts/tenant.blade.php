@extends('layouts.app')

@section('body-class', 'tenant-page')

@section('content')
@php
    $layoutTenant = auth()->user()?->tenant;
    $sidebarItems = [
        ['label' => 'Dashboard', 'route' => 'tenant.dashboard', 'active' => request()->routeIs('tenant.dashboard')],
        ['label' => 'Pengajuan Sewa', 'route' => 'tenant.bookings.index', 'active' => request()->routeIs('tenant.bookings.*')],
        ['label' => 'Pesanan Aktif', 'route' => 'tenant.orders.index', 'active' => request()->routeIs('tenant.orders.*')],
        ['label' => 'Kostum Saya', 'route' => 'tenant.costumes.index', 'active' => request()->routeIs('tenant.costumes.*') || request()->routeIs('tenant.categories.*')],
        ['label' => 'Laporan', 'route' => 'tenant.reports', 'active' => request()->routeIs('tenant.reports*')],
        ['label' => 'Profil Toko', 'route' => 'tenant.profile.edit', 'active' => request()->routeIs('tenant.profile.*')],
    ];
@endphp

<div class="tenant-shell">
    <aside class="filter-sidebar tenant-sidebar">
        <p class="hero-eyebrow tenant-sidebar-heading mb-1">TENANT</p>
        <p class="fw-semibold tenant-sidebar-store mb-0">{{ $layoutTenant?->store_name }}</p>

        <nav class="tenant-sidebar-nav" aria-label="Menu tenant">
            @foreach ($sidebarItems as $item)
                <a href="{{ route($item['route']) }}"
                   class="tenant-sidebar-link {{ $item['active'] ? 'active' : '' }}"
                   @if ($item['active']) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="tenant-sidebar-footer">
            <hr class="sidebar-divider">
            <p class="fw-semibold mb-1">{{ $layoutTenant?->store_name }}</p>
            <p class="text-muted-ci small mb-0">Akun tenant</p>
        </div>
    </aside>

    <div class="tenant-main">
        <nav class="tenant-tabs d-lg-none" aria-label="Menu tenant">
            @foreach ($sidebarItems as $item)
                <a href="{{ route($item['route']) }}"
                   class="tenant-tab {{ $item['active'] ? 'active' : '' }}"
                   @if ($item['active']) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="ci-container">
            @yield('tenant')
        </div>
    </div>
</div>
@endsection
