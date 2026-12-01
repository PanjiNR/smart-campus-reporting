@extends('layouts.app')

@section('title', 'Tinjauan Duplikat')
@section('subtitle', 'Laporan yang menunggu keputusan gabung atau proses terpisah')

@section('actions')
    <a href="{{ route('sarpras.reports.index', ['review' => 1]) }}" class="btn-secondary btn-sm">
        <x-icon name="filter" class="h-4 w-4" /> Filter di Semua Laporan
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header bg-amber-50/60">
        <div class="flex items-center gap-2">
            <x-icon name="shield" class="h-5 w-5 text-amber-600" />
            <div>
                <h2 class="font-semibold text-slate-900">Antrean tinjauan</h2>
                <p class="text-xs text-slate-500">{{ $items->total() }} laporan pending bertanda perlu tinjauan duplikat.</p>
            </div>
        </div>
    </div>

    @if($items->isEmpty())
        <div class="px-6 py-16 text-center">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-100 text-emerald-600">
                <x-icon name="check" class="h-6 w-6" />
            </span>
            <p class="mt-4 font-semibold text-slate-700">Antrean bersih</p>
            <p class="mt-1 text-sm text-slate-500">Tidak ada dugaan duplikat yang menunggu keputusan.</p>
        </div>
    @else
        <ul class="divide-y divide-slate-100">
            @foreach($items as $report)
                <li class="p-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
                        <img src="{{ $report->photoUrl() }}" alt="Foto {{ $report->ticket_no }}" class="h-28 w-full rounded-xl object-cover lg:w-40">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-indigo-600">{{ $report->ticket_no }}</span>
                                <span class="badge bg-amber-100 text-amber-800 ring-amber-200">Perlu tinjauan</span>
                                @if($report->suspectedParent)
                                    <span class="text-xs text-slate-400">diduga duplikat dari <strong class="font-mono">{{ $report->suspectedParent->ticket_no }}</strong></span>
                                @endif
                            </div>
                            <p class="mt-1.5 line-clamp-2 text-sm text-slate-700">{{ $report->description }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $report->facility?->name }} &middot; {{ $report->facility?->location?->name }}
                                &middot; pelapor {{ $report->reporter?->name }}
                                &middot; {{ $report->created_at?->format('d M Y H:i') }}
                            </p>
                            <p class="mt-1 text-xs text-slate-400">{{ $report->supporters_count }} pendukung</p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <a href="{{ route('sarpras.reports.show', $report) }}" class="btn-ghost btn-sm">Detail</a>
                            <a href="{{ route('sarpras.review.show', $report) }}" class="btn-primary btn-sm">
                                <x-icon name="shield" class="h-4 w-4" /> Tinjau
                            </a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
    @endif
</div>
@endsection
