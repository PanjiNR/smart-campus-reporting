@extends('layouts.app')

@section('title', 'Dashboard Sarpras')
@section('subtitle', 'Antrean kerja dan tinjauan laporan')

@section('actions')
    <a href="{{ route('sarpras.reports.index') }}" class="btn-primary btn-sm">
        <x-icon name="list" class="h-4 w-4" /> Semua Laporan
    </a>
@endsection

@section('content')
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach([
            ['Pending', $pending, 'Belum diproses', 'clock', 'bg-amber-100 text-amber-700'],
            ['Diproses', $processing, 'Sedang dikerjakan', 'sparkles', 'bg-blue-100 text-blue-700'],
            ['Perlu Tinjauan', $needsReview, 'Dugaan duplikat', 'shield', 'bg-rose-100 text-rose-700'],
            ['Belum Prioritas', $unassigned, 'Pending tanpa prioritas', 'tag', 'bg-purple-100 text-purple-700'],
            ['Selesai Bulan Ini', $completedThisMonth, 'Sudah diperbaiki', 'check', 'bg-emerald-100 text-emerald-700'],
        ] as [$label, $value, $hint, $icon, $color])
            <a href="{{ route('sarpras.reports.index', array_filter(['status' => $label === 'Pending' ? 'pending' : ($label === 'Diproses' ? 'diproses' : null), 'review' => $label === 'Perlu Tinjauan' ? 1 : null])) }}"
               class="card transition hover:-translate-y-0.5 hover:shadow-md">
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
            </a>
        @endforeach
    </div>

    @if($needsReview > 0)
        <div class="card border-rose-200">
            <div class="card-header bg-rose-50/60">
                <div class="flex items-center gap-2">
                    <x-icon name="shield" class="h-5 w-5 text-rose-600" />
                    <div>
                        <h2 class="font-semibold text-slate-900">Menunggu keputusan duplikat</h2>
                        <p class="text-xs text-slate-500">{{ $needsReview }} laporan tidak dapat diproses sebelum ditinjau.</p>
                    </div>
                </div>
                <a href="{{ route('sarpras.review.index') }}" class="btn-danger btn-sm">Buka Antrean Tinjauan</a>
            </div>

            @if($reviewPreview->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach($reviewPreview as $report)
                        <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                            <span class="font-mono text-xs font-bold text-rose-600">{{ $report->ticket_no }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm text-slate-600">{{ $report->description }}</span>
                            <span class="text-xs text-slate-400">{{ $report->facility?->shortLabel() }}</span>
                            <a href="{{ route('sarpras.review.show', $report) }}" class="btn-secondary btn-sm">Tinjau</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="font-semibold text-slate-900">Laporan terbaru</h2>
                    <p class="text-xs text-slate-500">Enam laporan terakhir dari seluruh pelapor.</p>
                </div>
                <a href="{{ route('sarpras.reports.index') }}" class="btn-ghost btn-sm">Lihat semua</a>
            </div>

            @if($latest->isEmpty())
                <div class="px-6 py-14 text-center text-sm text-slate-500">Belum ada laporan masuk.</div>
            @else
                <div class="table-wrap">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Laporan</th>
                                <th>Fasilitas</th>
                                <th>Status</th>
                                <th>Prioritas</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($latest as $report)
                                <tr class="hover:bg-slate-50">
                                    <td>
                                        <p class="font-mono text-xs font-semibold text-indigo-600">{{ $report->ticket_no }}</p>
                                        <p class="mt-0.5 line-clamp-1 max-w-xs text-sm text-slate-600">{{ $report->description }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $report->reporter?->name }}</p>
                                    </td>
                                    <td class="text-sm text-slate-600">
                                        {{ $report->facility?->name }}
                                        <span class="block text-xs text-slate-400">{{ $report->facility?->location?->name }}</span>
                                    </td>
                                    <td>
                                        <x-status-badge :status="$report->status" />
                                        @if($report->needs_review)
                                            <span class="mt-1 block text-[11px] font-medium text-amber-600">Perlu tinjauan</span>
                                        @endif
                                    </td>
                                    <td class="text-sm text-slate-600">{{ $report->priority?->name ?? '—' }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('sarpras.reports.show', $report) }}" class="btn-ghost btn-sm">Kelola</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="font-semibold text-slate-900">Beban per prioritas</h2>
                </div>
                <div class="card-body">
                    @if($priorityCounts->isEmpty())
                        <p class="text-sm text-slate-500">Tidak ada laporan aktif.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($priorityCounts as $name => $count)
                                <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2.5">
                                    <span class="text-sm text-slate-600">{{ $name }}</span>
                                    <span class="text-sm font-bold text-slate-900">{{ $count }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-body text-sm text-slate-600">
                    <h3 class="font-semibold text-slate-900">Alur kerja singkat</h3>
                    <ol class="mt-3 space-y-2">
                        <li>1. Tinjau laporan yang bertanda <strong>perlu tinjauan</strong>.</li>
                        <li>2. Tetapkan prioritas saat status masih Pending.</li>
                        <li>3. Ubah ke Diproses setelah prioritas lengkap.</li>
                        <li>4. Setelah perbaikan, ubah ke Selesai.</li>
                        <li>5. Pelapor mengirim feedback, laporan otomatis Closed.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
