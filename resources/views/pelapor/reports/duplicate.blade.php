@extends('layouts.app')

@section('title', 'Laporan Serupa')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-xl font-black text-slate-900">Laporan serupa sudah ada</h1>
        <p class="mt-1 text-sm text-slate-500">Laporan baru tidak dibuat agar tidak terjadi duplikasi.</p>
    </div>

    @if($parent)
        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('reports.public.show', $parent) }}" class="font-mono text-xs font-bold text-indigo-600 hover:underline">{{ $parent->ticket_no }}</a>
                    <x-status-badge :status="$parent->status" />
                </div>
                <h2 class="mt-2 font-semibold text-slate-900">{{ $parent->facility?->name }}</h2>
                <p class="text-sm text-slate-500">{{ $parent->facility?->location?->name }} &middot; {{ $parent->location_detail }}</p>
            </div>
            <div class="card-body space-y-4">
                <p class="text-sm leading-relaxed text-slate-700">{{ $parent->description }}</p>
                <p class="text-xs text-slate-400">Dilaporkan {{ $parent->created_at?->translatedFormat('d F Y, H:i') }}</p>
            </div>
        </div>

        <div class="card">
            <div class="card-body flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-slate-800">Beri tahu saya saat laporan ini selesai</p>
                    <p class="mt-1 text-xs text-slate-500">Notifikasi akan dikirim ke akun Anda setelah perbaikan selesai.</p>
                </div>

                @if(! $parent->status->isActive())
                    <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-500">Laporan sudah selesai</span>
                @elseif($subscribed)
                    <span class="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Notifikasi aktif</span>
                @else
                    <form method="POST" action="{{ route('pelapor.reports.subscribe', $parent) }}">
                        @csrf
                        <button type="submit" class="btn-primary btn-sm">Aktifkan Notifikasi</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('pelapor.reports.create') }}" class="btn-secondary btn-sm">Kembali</a>
            <a href="{{ route('reports.public.show', $parent) }}" class="btn-ghost btn-sm">Lihat Laporan</a>
        </div>
    @else
        <div class="card">
            <div class="card-body">
                <p class="text-sm text-slate-600">Laporan serupa tidak lagi tersedia. Silakan kembali ke formulir laporan.</p>
                <a href="{{ route('pelapor.reports.create') }}" class="btn-primary btn-sm mt-4">Kembali</a>
            </div>
        </div>
    @endif
</div>
@endsection
