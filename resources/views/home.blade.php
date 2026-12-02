@extends('layouts.guest')

@section('title', 'Smart Campus Reporting')

@section('content')
<div class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-600 text-sm font-black text-white">SC</span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold tracking-wide">Smart Campus</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Reporting</span>
                </span>
            </a>

            <nav class="flex items-center gap-2">
                <a href="{{ route('reports.public.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Laporan Publik</a>
                <a href="{{ route('login') }}" class="btn-primary btn-sm">Masuk</a>
            </nav>
        </div>
    </header>

    <main class="flex flex-1 items-center">
        <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">Smart Campus Reporting</p>
                <h1 class="mt-4 text-4xl font-black leading-tight tracking-tight text-slate-900 sm:text-5xl">
                    Laporkan kerusakan fasilitas kampus dengan cepat.
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600">
                    Satu laporan yang jelas membantu tim Sarpras menangani kerusakan lebih cepat. Periksa laporan yang sudah ada sebelum mengirim laporan baru.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('reports.public.index') }}" class="btn-primary">
                        <x-icon name="list" class="h-4 w-4" /> Lihat Laporan Publik
                    </a>
                    <a href="{{ route('login') }}" class="btn-secondary">
                        Masuk untuk Melapor <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-5 text-xs text-slate-400 sm:px-6">
            <p>{{ config('app.name') }}</p>
            <p>{{ now()->format('Y') }}</p>
        </div>
    </footer>
</div>
@endsection
