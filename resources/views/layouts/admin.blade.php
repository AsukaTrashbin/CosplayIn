@extends('layouts.app')

@section('body-class', 'admin-page')

@section('content')
@php
    $sidebarItems = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => request()->routeIs('admin.dashboard')],
        ['label' => 'Manajemen Tenant', 'route' => 'admin.tenants.index', 'active' => request()->routeIs('admin.tenants.*')],
        ['label' => 'Transaksi', 'route' => 'admin.transactions.index', 'active' => request()->routeIs('admin.transactions.*')],
        ['label' => 'Pengguna', 'route' => 'admin.users.index', 'active' => request()->routeIs('admin.users.*')],
        ['label' => 'Pengaturan', 'route' => 'admin.settings.edit', 'active' => request()->routeIs('admin.settings.*')],
        ['label' => 'Notifikasi', 'route' => 'notifications.index', 'active' => request()->routeIs('notifications.*')],
        ['label' => 'Katalog Publik', 'route' => 'catalog.index', 'active' => request()->routeIs('catalog.*')],
    ];
@endphp

<div class="admin-shell">
    <aside class="admin-sidebar">
        <p class="hero-eyebrow admin-sidebar-heading">ADMIN</p>

        <nav class="admin-sidebar-nav" aria-label="Menu admin">
            @foreach ($sidebarItems as $item)
                <a href="{{ route($item['route']) }}"
                   class="admin-sidebar-link {{ $item['active'] ? 'active' : '' }}"
                   @if ($item['active']) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="admin-sidebar-footer">
            <hr class="sidebar-divider">
            <p class="fw-semibold mb-1">Admin COSPLAYIN</p>
            <p class="text-muted-ci small mb-0">Akun admin</p>
        </div>
    </aside>

    <div class="admin-main">
        <nav class="admin-tabs d-lg-none" aria-label="Menu admin">
            @foreach ($sidebarItems as $item)
                <a href="{{ route($item['route']) }}"
                   class="admin-tab {{ $item['active'] ? 'active' : '' }}"
                   @if ($item['active']) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="ci-container">
            @yield('admin')
        </div>
    </div>
</div>
@endsection
