@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10">
    <div class="w-full max-w-md">
        <a href="{{ route('home') }}" class="mx-auto mb-6 flex w-fit items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-600 text-sm font-black text-white">SC</span>
            <span class="leading-tight">
                <span class="block text-sm font-bold text-slate-900">Smart Campus Reporting</span>
                <span class="block text-xs text-slate-500">Laporan fasilitas kampus</span>
            </span>
        </a>

        <div class="card">
            <div class="card-body">
                <h1 class="text-xl font-black text-slate-900">Masuk</h1>
                <p class="mt-1 text-sm text-slate-500">Gunakan username dan kata sandi akun Anda.</p>

                @include('partials.flash')

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="username" class="label">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}"
                               class="input @error('username') !border-rose-400 @enderror"
                               required autofocus autocomplete="username">
                    </div>

                    <div>
                        <label for="password" class="label">Kata Sandi</label>
                        <input id="password" name="password" type="password"
                               class="input @error('password') !border-rose-400 @enderror"
                               required autocomplete="current-password">
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Ingat saya
                    </label>

                    <button type="submit" class="btn-primary w-full">
                        Masuk <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </form>
            </div>
        </div>

        <div class="mt-5 flex items-center justify-between text-xs text-slate-500">
            <a href="{{ route('reports.public.index') }}" class="font-semibold text-indigo-600 hover:underline">Lihat laporan publik</a>
            <a href="{{ route('home') }}" class="hover:underline">Beranda</a>
        </div>
    </div>
</div>
@endsection
