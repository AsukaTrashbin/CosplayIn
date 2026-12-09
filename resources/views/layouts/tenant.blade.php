@extends('layouts.app')

@section('body-class', 'tenant-page')

@section('content')
@php
    $layoutTenant = auth()->user()?->tenant;
    $sidebarItems = [
        ['label' => 'Ringkasan', 'route' => 'tenant.dashboard', 'active' => request()->routeIs('tenant.dashboard')],
        ['label' => 'Kostum Saya', 'route' => 'tenant.costumes.index', 'active' => request()->routeIs('tenant.costumes.*') || request()->routeIs('tenant.categories.*')],
        ['label' => 'Pesanan', 'route' => 'tenant.orders.index', 'active' => request()->routeIs('tenant.orders.*') || request()->routeIs('tenant.bookings.*')],
        ['label' => 'Pembayaran', 'route' => 'tenant.payments.index', 'active' => request()->routeIs('tenant.payments.*')],
        ['label' => 'Profile', 'route' => 'tenant.profile.edit', 'active' => request()->routeIs('tenant.profile.*')],
    ];
@endphp

<div class="tenant-shell">
    <aside class="filter-sidebar tenant-sidebar">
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
            <p class="text-muted-ci small mb-0">{{ $layoutTenant?->city }} &middot; Terverifikasi</p>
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
