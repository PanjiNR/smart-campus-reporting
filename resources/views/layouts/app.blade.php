<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &middot; {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
@php($user = auth()->user())
@php($role = $user?->roleEnum())
@php($unreadCount = $user ? app(\App\Services\NotificationService::class)->unreadCount($user) : 0)

<div id="app-nav-progress" class="pointer-events-none fixed inset-x-0 top-0 z-50 h-0.5 origin-left scale-x-0 bg-indigo-500 opacity-0 transition-all duration-200"></div>

<div class="min-h-screen lg:flex">
    <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-slate-900/60 backdrop-blur-sm lg:hidden"></div>

    <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-slate-900 text-white transition-transform duration-200 lg:static lg:translate-x-0">
        <div class="flex items-center justify-between gap-3 px-5 py-5">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-500 text-lg font-black shadow-lg shadow-indigo-900/40">SC</span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold tracking-wide">Smart Campus</span>
                    <span class="block text-[11px] font-medium uppercase tracking-[0.18em] text-slate-400">Reporting</span>
                </span>
            </a>
            <button id="sidebar-close" type="button" class="rounded-lg p-2 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
            <p class="px-3 pb-2 pt-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Menu {{ $role?->label() }}</p>

            @if($role === \App\Enums\RoleNama::Pelapor)
                <a href="{{ route('pelapor.dashboard') }}" class="nav-link {{ request()->routeIs('pelapor.dashboard') ? 'nav-link-active' : '' }}">
                    <x-icon name="home" /> Dashboard
                </a>
                <a href="{{ route('pelapor.reports.index') }}" class="nav-link {{ request()->routeIs('pelapor.reports.index', 'pelapor.reports.show') ? 'nav-link-active' : '' }}">
                    <x-icon name="list" /> Laporan Saya
                </a>
                <a href="{{ route('pelapor.reports.create') }}" class="nav-link {{ request()->routeIs('pelapor.reports.create', 'pelapor.reports.duplicate') ? 'nav-link-active' : '' }}">
                    <x-icon name="plus" /> Buat Laporan
                </a>
            @elseif($role === \App\Enums\RoleNama::Sarpras)
                <a href="{{ route('sarpras.dashboard') }}" class="nav-link {{ request()->routeIs('sarpras.dashboard') ? 'nav-link-active' : '' }}">
                    <x-icon name="home" /> Dashboard
                </a>
                <a href="{{ route('sarpras.reports.index') }}" class="nav-link {{ request()->routeIs('sarpras.reports.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="list" /> Semua Laporan
                </a>
                <a href="{{ route('sarpras.review.index') }}" class="nav-link {{ request()->routeIs('sarpras.review.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="shield" /> Tinjauan Duplikat
                </a>
            @elseif($role === \App\Enums\RoleNama::Superadmin)
                <a href="{{ route('superadmin.dashboard') }}" class="nav-link {{ request()->routeIs('superadmin.dashboard') ? 'nav-link-active' : '' }}">
                    <x-icon name="chart" /> Statistik
                </a>
                <a href="{{ route('superadmin.accounts.index') }}" class="nav-link {{ request()->routeIs('superadmin.accounts.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="users" /> Kelola Akun
                </a>
                <a href="{{ route('superadmin.master.index') }}" class="nav-link {{ request()->routeIs('superadmin.master.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="database" /> Master Data
                </a>
                <a href="{{ route('superadmin.duplicate-checks.index') }}" class="nav-link {{ request()->routeIs('superadmin.duplicate-checks.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="sparkles" /> Audit Cek AI
                </a>
            @endif

            <a href="{{ route('reports.public.index') }}" class="nav-link {{ request()->routeIs('reports.public.*') ? 'nav-link-active' : '' }}">
                <x-icon name="list" /> Laporan Publik
            </a>

            <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'nav-link-active' : '' }}">
                <x-icon name="bell" /> Notifikasi
                <span id="sidebar-notification-badge" class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold {{ $unreadCount > 0 ? '' : 'hidden' }}">{{ $unreadCount }}</span>
            </a>
        </nav>

        <div class="border-t border-white/10 p-3">
            <div class="flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-indigo-500 text-xs font-bold">{{ $user?->initials() }}</span>
                <span class="min-w-0 flex-1 leading-tight">
                    <span class="block truncate text-sm font-semibold">{{ $user?->name }}</span>
                    <span class="block truncate text-[11px] text-slate-400">@ {{ $user?->username }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="Keluar">
                        <x-icon name="logout" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div class="flex items-center gap-3 px-4 py-3 sm:px-6">
                <button id="sidebar-toggle" type="button" class="rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden" aria-label="Buka menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                <div id="app-header-meta" class="min-w-0 flex-1">
                    <h1 class="truncate text-lg font-bold text-slate-900">@yield('title', 'Dashboard')</h1>
                    @hasSection('subtitle')
                        <p class="truncate text-xs text-slate-500">@yield('subtitle')</p>
                    @endif
                </div>

                <div id="notification-wrap" class="relative">
                    <button id="notification-bell" type="button" class="relative rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-50" aria-label="Notifikasi">
                        <x-icon name="bell" />
                        <span id="notification-badge" class="absolute -right-1 -top-1 {{ $unreadCount > 0 ? '' : 'hidden' }} min-w-[18px] rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-[18px] text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                    </button>
                    <div id="notification-dropdown" class="absolute right-0 mt-2 hidden w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"></div>
                </div>

                <div id="app-header-actions" class="flex items-center gap-2">
                    @yield('actions')
                </div>
            </div>
        </header>

        <main id="app-main" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 transition-opacity duration-150">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 px-6 py-4 text-center text-xs text-slate-400">
            {{ config('app.name') }} &middot; {{ now()->format('Y') }}
        </footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
