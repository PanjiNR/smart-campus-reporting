@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-slate-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="pointer-events-none absolute -left-32 top-10 h-96 w-96 rounded-full bg-indigo-600/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-24 bottom-0 h-80 w-80 rounded-full bg-sky-500/20 blur-3xl"></div>

        <a href="{{ route('home') }}" class="relative flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-indigo-500 text-lg font-black">SC</span>
            <span class="leading-tight">
                <span class="block text-sm font-bold tracking-wide">Smart Campus</span>
                <span class="block text-[11px] uppercase tracking-[0.2em] text-slate-400">Reporting</span>
            </span>
        </a>

        <div class="relative max-w-md">
            <h2 class="text-3xl font-black leading-tight">Satu laporan yang jelas lebih berguna daripada sepuluh laporan ganda.</h2>
            <p class="mt-4 text-sm leading-relaxed text-slate-300">
                Sistem memeriksa kemiripan laporan secara otomatis, tetapi keputusan akhir tetap berada di tangan
                Petugas Sarpras. Setiap langkah tercatat agar bisa diaudit.
            </p>

            <ul class="mt-8 space-y-4 text-sm">
                @foreach([
                    'Deteksi duplikat berlapis: hash foto, pelapor, dan Gemini.',
                    'Mode fail-open: laporan tetap diterima saat AI gagal.',
                    'Notifikasi in-app untuk pelapor dan pendukung.',
                ] as $item)
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-400/20 text-emerald-300">
                            <x-icon name="check" class="h-3.5 w-3.5" />
                        </span>
                        <span class="text-slate-300">{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <p class="relative text-xs text-slate-500">Laravel · Blade · Tailwind · Chart.js · Gemini · Supabase</p>
    </div>

    <div class="flex items-center justify-center bg-slate-100 px-5 py-12">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-600 text-lg font-black text-white">SC</span>
                <div>
                    <p class="text-sm font-bold text-slate-900">Smart Campus Reporting</p>
                    <p class="text-xs text-slate-500">Laporan fasilitas kampus</p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h1 class="text-2xl font-bold text-slate-900">Masuk</h1>
                    <p class="mt-1 text-sm text-slate-500">Gunakan username dan kata sandi yang diberikan admin.</p>

                    @include('partials.flash')

                    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
                        @csrf

                        <div>
                            <label for="username" class="label">Username</label>
                            <input id="username" name="username" type="text" value="{{ old('username') }}"
                                   class="input @error('username') !border-rose-400 @enderror"
                                   placeholder="mis. pelapor1" required autofocus autocomplete="username">
                        </div>

                        <div>
                            <label for="password" class="label">Kata Sandi</label>
                            <input id="password" name="password" type="password"
                                   class="input @error('password') !border-rose-400 @enderror"
                                   placeholder="••••••••" required autocomplete="current-password">
                        </div>

                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Ingat saya di perangkat ini
                        </label>

                        <button type="submit" class="btn-primary w-full !py-3">
                            Masuk <x-icon name="arrow-right" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            </div>

            @if(config('smart_campus.demo_data'))
                <div class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-white/70 p-4 text-xs text-slate-600">
                    <p class="font-semibold text-slate-700">Akun demo lokal</p>
                    <div class="mt-2 grid gap-1.5 font-mono text-[11px]">
                        <p><span class="text-slate-400">Superadmin:</span> superadmin / {{ config('smart_campus.superadmin.initial_password') }}</p>
                        <p><span class="text-slate-400">Sarpras:</span> sarpras / {{ config('smart_campus.demo.password') }}</p>
                        <p><span class="text-slate-400">Pelapor:</span> pelapor1 &middot; pelapor2 / {{ config('smart_campus.demo.password') }}</p>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-400">Segera ganti kata sandi sebelum dipublikasikan.</p>
                </div>
            @endif

            <p class="mt-6 text-center text-xs text-slate-500">
                <a href="{{ route('home') }}" class="font-semibold text-indigo-600 hover:underline">Kembali ke halaman utama</a>
            </p>
        </div>
    </div>
</div>
@endsection
