<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Laporan Publik') &middot; {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-50 text-slate-900">
    @php($currentUser = auth()->user())
    <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-sm font-black text-white">SC</span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold tracking-wide text-slate-900">Smart Campus</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Reporting</span>
                </span>
            </a>

            <nav class="flex items-center gap-1 sm:gap-2">
                <a href="{{ route('reports.public.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Laporan Publik</a>
                @auth
                    <a href="{{ route(auth()->user()->roleEnum()?->dashboardRoute() ?? 'home') }}" class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 sm:block">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn-primary btn-sm">Masuk</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-5 text-xs text-slate-400 sm:px-6">
            <p>{{ config('app.name') }}</p>
            <p>{{ now()->format('Y') }}</p>
        </div>
    </footer>
</body>
</html>
