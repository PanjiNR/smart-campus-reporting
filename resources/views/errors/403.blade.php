@extends('layouts.guest')

@section('title', '403 - Akses Ditolak')

@section('content')
<div class="flex min-h-screen items-center justify-center px-6">
    <div class="w-full max-w-lg rounded-3xl border border-white/10 bg-slate-900 p-10 text-center text-white">
        <p class="text-6xl font-black text-indigo-400">403</p>
        <h1 class="mt-4 text-2xl font-bold">Akses ditolak</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-400">
            Akun Anda tidak memiliki izin untuk membuka halaman ini. Jika menurut Anda ini sebuah kesalahan,
            hubungi Superadmin untuk memeriksa peran akun.
        </p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="{{ url()->previous() }}" class="btn-secondary !border-white/15 !bg-white/5 !text-white">Kembali</a>
            <a href="{{ route('home') }}" class="btn-primary">Ke Halaman Utama</a>
        </div>
    </div>
</div>
@endsection
