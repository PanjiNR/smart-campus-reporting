@extends('layouts.public')

@section('title', $report->ticket_no)

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <nav class="flex items-center gap-2 text-sm text-slate-500">
        <a href="{{ route('reports.public.index') }}" class="font-semibold text-indigo-600 hover:underline">Laporan Publik</a>
        <span>/</span>
        <span class="font-mono text-xs">{{ $report->ticket_no }}</span>
    </nav>

    <div class="card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-bold text-indigo-600">{{ $report->ticket_no }}</span>
                        <x-status-badge :status="$report->status" />
                    </div>
                    <h1 class="mt-2 text-xl font-black text-slate-900">{{ $report->facility?->name }}</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $report->facility?->location?->name }}
                        &middot; {{ $report->facility?->location?->building }}
                        &middot; {{ $report->facility?->category?->name }}
                    </p>
                </div>
                <div class="text-right text-xs text-slate-400">
                    <p>{{ $report->created_at?->translatedFormat('d F Y') }}</p>
                    <p class="mt-1">{{ $report->supporters_count }} pendukung</p>
                </div>
            </div>
        </div>

        <div class="card-body space-y-6">
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500">Deskripsi</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $report->description }}</p>
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500">Detail lokasi</h2>
                <p class="mt-2 text-sm text-slate-700">{{ $report->location_detail }}</p>
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500">Perkembangan</h2>
                <ol class="mt-3 space-y-3 border-l border-slate-200 pl-5">
                    @foreach($report->statusLogs->sortBy('id') as $log)
                        <li class="relative">
                            <span class="absolute -left-[1.6rem] top-1.5 h-2.5 w-2.5 rounded-full bg-indigo-500 ring-4 ring-indigo-50"></span>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-slate-800">{{ $log->to_status?->label() }}</span>
                                <span class="text-xs text-slate-400">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-slate-800">Ingin melaporkan masalah yang sama?</p>
                <p class="mt-1 text-xs text-slate-500">Masuk untuk membuat laporan atau memantau laporan ini.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @guest
                    <a href="{{ route('login') }}" class="btn-primary btn-sm">Masuk</a>
                @else
                    @if($isOwner || $isSupporter)
                        <a href="{{ route('pelapor.reports.show', $report) }}" class="btn-primary btn-sm">Buka Laporan Saya</a>
                    @elseif(auth()->user()->isPelapor() && $report->status->isActive())
                        <form method="POST" action="{{ route('pelapor.reports.support', $report) }}">
                            @csrf
                            <button type="submit" class="btn-secondary btn-sm">Saya Juga Mengalami</button>
                        </form>

                        @if($isSubscribed)
                            <span class="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Notifikasi selesai aktif</span>
                        @else
                            <form method="POST" action="{{ route('pelapor.reports.subscribe', $report) }}">
                                @csrf
                                <button type="submit" class="btn-secondary btn-sm">Beri Tahu Saat Selesai</button>
                            </form>
                        @endif
                    @elseif(auth()->user()->isSarpras())
                        <a href="{{ route('sarpras.reports.show', $report) }}" class="btn-primary btn-sm">Buka di Sarpras</a>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</div>
@endsection
