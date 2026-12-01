@extends('layouts.app')

@section('title', 'Statistik & Analitik')
@section('subtitle', 'Indikator kinerja penanganan fasilitas')

@section('actions')
    <a href="{{ route('superadmin.duplicate-checks.index') }}" class="btn-secondary btn-sm">
        <x-icon name="sparkles" class="h-4 w-4" /> Audit Cek AI
    </a>
@endsection

@section('content')
<div class="space-y-6">
    <form method="GET" action="{{ route('superadmin.dashboard') }}" class="card">
        <div class="card-body grid gap-3 md:grid-cols-2 xl:grid-cols-5">
            <div>
                <label class="label" for="from">Dari tanggal</label>
                <input id="from" name="from" type="date" value="{{ $from?->format('Y-m-d') }}" class="input">
            </div>
            <div>
                <label class="label" for="to">Sampai tanggal</label>
                <input id="to" name="to" type="date" value="{{ $to?->format('Y-m-d') }}" class="input">
            </div>
            <div>
                <label class="label" for="category_id">Kategori</label>
                <select id="category_id" name="category_id" class="input">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="location_id">Lokasi</label>
                <select id="location_id" name="location_id" class="input">
                    <option value="">Semua lokasi</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected($locationId == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary btn-sm">
                    <x-icon name="filter" class="h-4 w-4" /> Terapkan
                </button>
                @if(request()->hasAny(['from', 'to', 'category_id', 'location_id']))
                    <a href="{{ route('superadmin.dashboard') }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Total Laporan', $stats['total'], 'Termasuk yang digabung', 'list', 'bg-indigo-100 text-indigo-700'],
            ['Laporan Unik', $stats['unique'], 'Tidak termasuk Digabung', 'check', 'bg-emerald-100 text-emerald-700'],
            ['Aktif', $stats['active'], 'Pending + Diproses', 'clock', 'bg-amber-100 text-amber-700'],
            ['Duplikat Dicegah', $stats['duplicates_prevented'], 'Tidak membuat tiket baru', 'shield', 'bg-rose-100 text-rose-700'],
        ] as [$label, $value, $hint, $icon, $color])
            <div class="card">
                <div class="card-body">
                    <div class="flex items-center justify-between">
                        <span class="grid h-10 w-10 place-items-center rounded-xl {{ $color }}">
                            <x-icon :name="$icon" class="h-5 w-5" />
                        </span>
                        <span class="text-2xl font-black text-slate-900">{{ $value }}</span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-slate-700">{{ $label }}</p>
                    <p class="text-xs text-slate-400">{{ $hint }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Dugaan Duplikat', $stats['suspected'], 'Perlu tinjauan manusia'],
            ['Cek AI Gagal', $stats['ai_failed'], 'Pemeriksaan tidak selesai'],
            ['Pendukung', $stats['supporters'], 'Total dukungan tercatat'],
            ['Akurasi Tinjauan', $stats['review_accuracy'] !== null ? $stats['review_accuracy'].'%' : '—', 'Digabung / total tinjauan'],
            ['Rata-rata Penyelesaian', $stats['avg_completion_hours'] !== null ? $stats['avg_completion_hours'].' jam' : '—', 'Dari dibuat sampai selesai'],
            ['Rata-rata Rating', $stats['avg_rating'] !== null ? $stats['avg_rating'].'/5' : '—', 'Dari feedback pelapor'],
            ['Total Pemeriksaan', $stats['total_checks'], 'Semua panggilan cek duplikat'],
        ] as [$label, $value, $hint])
            <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p>
                <p class="mt-1 text-xl font-black text-slate-900">{{ $value }}</p>
                <p class="text-[11px] text-slate-400">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Laporan per bulan</h2>
                <span class="text-xs text-slate-400">6 bulan terakhir</span>
            </div>
            <div class="card-body">
                <div class="h-72">
                    <canvas data-chart data-type="line" data-label="Laporan"
                            data-labels='@json($charts['months']->pluck('label'))'
                            data-values='@json($charts['months']->pluck('total'))'></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Distribusi status</h2>
            </div>
            <div class="card-body">
                <div class="h-72">
                    <canvas data-chart data-type="doughnut" data-label="Laporan"
                            data-labels='@json($charts['statuses']->pluck('label'))'
                            data-values='@json($charts['statuses']->pluck('total'))'></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Laporan per kategori</h2>
            </div>
            <div class="card-body">
                <div class="h-72">
                    <canvas data-chart data-type="bar" data-label="Laporan"
                            data-labels='@json($charts['categories']->pluck('label'))'
                            data-values='@json($charts['categories']->pluck('total'))'></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Laporan per lokasi</h2>
            </div>
            <div class="card-body">
                <div class="h-72">
                    <canvas data-chart data-type="bar" data-label="Laporan"
                            data-labels='@json($charts['locations']->pluck('label'))'
                            data-values='@json($charts['locations']->pluck('total'))'></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Prioritas laporan</h2>
            </div>
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr><th>Prioritas</th><th class="text-right">Jumlah</th></tr>
                    </thead>
                    <tbody>
                        @forelse($stats['priority_counts'] as $row)
                            <tr><td class="text-slate-600">{{ $row['label'] }}</td><td class="text-right font-semibold text-slate-900">{{ $row['total'] }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-slate-500">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Ringkasan status</h2>
            </div>
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr><th>Status</th><th class="text-right">Jumlah</th></tr>
                    </thead>
                    <tbody>
                        @foreach($stats['status_counts'] as $status => $count)
                            <tr>
                                <td><x-status-badge :status="\App\Enums\StatusLaporan::from($status)" /></td>
                                <td class="text-right font-semibold text-slate-900">{{ $count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
