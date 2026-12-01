@extends('layouts.public')

@section('title', 'Laporan Publik')

@section('content')
@php($baseQuery = request()->except(['page', 'status']))
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">Laporan Fasilitas</h1>
            <p class="mt-1 text-sm text-slate-500">Periksa laporan yang sudah ada sebelum mengirim laporan baru.</p>
        </div>
        @guest
            <a href="{{ route('login') }}" class="btn-primary btn-sm">
                <x-icon name="plus" class="h-4 w-4" /> Masuk untuk Melapor
            </a>
        @else
            @if(auth()->user()->isPelapor())
                <a href="{{ route('pelapor.reports.create') }}" class="btn-primary btn-sm">
                    <x-icon name="plus" class="h-4 w-4" /> Buat Laporan
                </a>
            @else
                <a href="{{ route('home') }}" class="btn-secondary btn-sm">Dashboard</a>
            @endif
        @endguest
    </div>

    <div class="card">
        <div class="card-body space-y-4">
            <div class="flex flex-wrap gap-2">
                @foreach([
                    ['aktif', 'Aktif', $counts['aktif']],
                    ['selesai', 'Selesai', $counts['selesai']],
                    ['semua', 'Semua', null],
                ] as [$value, $label, $count])
                    <a href="{{ route('reports.public.index', array_merge($baseQuery, ['status' => $value])) }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold transition {{ $status === $value ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $label }}
                        @if($count !== null)
                            <span class="ml-1 text-xs {{ $status === $value ? 'text-slate-300' : 'text-slate-400' }}">{{ $count }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('reports.public.index') }}" class="grid gap-2 sm:grid-cols-[1fr_14rem_auto]">
                <input type="hidden" name="status" value="{{ $status }}">
                <input name="q" type="search" value="{{ request('q') }}" class="input" placeholder="Cari laporan, fasilitas, atau lokasi">
                <select name="category_id" class="input">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary">Cari</button>
                    @if(request()->filled('q') || request()->filled('category_id'))
                        <a href="{{ route('reports.public.index', ['status' => $status]) }}" class="btn-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card overflow-hidden">
        @if($items->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="text-sm font-semibold text-slate-700">Tidak ada laporan yang cocok.</p>
                <p class="mt-1 text-sm text-slate-500">Coba kata kunci lain atau kirim laporan baru.</p>
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach($items as $report)
                    <li class="px-5 py-4 transition hover:bg-slate-50/70 sm:px-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('reports.public.show', $report) }}" class="font-mono text-xs font-bold text-indigo-600 hover:underline">{{ $report->ticket_no }}</a>
                                    <x-status-badge :status="$report->status" />
                                    <span class="text-xs text-slate-400">{{ $report->facility?->category?->name }}</span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-800">
                                    {{ $report->facility?->name }}
                                    <span class="font-normal text-slate-400">&middot;</span>
                                    <span class="font-normal text-slate-600">{{ $report->facility?->location?->name }}</span>
                                </p>
                                <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $report->description }}</p>
                                <p class="mt-2 text-xs text-slate-400">
                                    {{ $report->created_at?->translatedFormat('d M Y') }}
                                    &middot; {{ $report->supporters_count }} pendukung
                                </p>
                            </div>
                            <a href="{{ route('reports.public.show', $report) }}" class="btn-secondary btn-sm shrink-0">Detail</a>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection
