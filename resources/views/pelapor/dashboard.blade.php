@extends('layouts.app')

@section('title', 'Dashboard Pelapor')
@section('subtitle', 'Ringkasan laporan dan dukungan Anda di ' . config('app.name'))

@section('actions')
    <a href="{{ route('pelapor.reports.create') }}" class="btn-primary btn-sm">
        <x-icon name="plus" class="h-4 w-4" /> Buat Laporan
    </a>
@endsection

@section('content')
<div class="space-y-6">
    <div class="rounded-3xl bg-gradient-to-r from-indigo-600 via-indigo-600 to-sky-500 px-6 py-7 text-white shadow-lg shadow-indigo-200">
        <div class="flex flex-wrap items-center justify-between gap-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-indigo-100">Selamat datang kembali</p>
                <h2 class="mt-1 text-2xl font-black">{{ $user->name }}</h2>
                <p class="mt-1 text-sm text-indigo-100">
                    @if($active > 0)
                        Anda memiliki {{ $active }} laporan aktif yang sedang ditangani.
                    @else
                        Tidak ada laporan aktif. Laporkan kerusakan agar segera ditangani.
                    @endif
                </p>
            </div>
            <div class="flex gap-3">
                <div class="rounded-2xl bg-white/10 px-5 py-3 text-center backdrop-blur">
                    <p class="text-2xl font-black">{{ $total }}</p>
                    <p class="text-[11px] uppercase tracking-wide text-indigo-100">Laporan</p>
                </div>
                <div class="rounded-2xl bg-white/10 px-5 py-3 text-center backdrop-blur">
                    <p class="text-2xl font-black">{{ $supported }}</p>
                    <p class="text-[11px] uppercase tracking-wide text-indigo-100">Dukungan</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Laporan Aktif', $active, 'Sedang pending atau diproses', 'clock', 'bg-amber-100 text-amber-700'],
            ['Selesai / Closed', $resolved, 'Sudah ditangani Sarpras', 'check', 'bg-emerald-100 text-emerald-700'],
            ['Digabung', $merged, 'Menjadi pendukung laporan induk', 'merge', 'bg-purple-100 text-purple-700'],
            ['Dukungan', $supported, 'Laporan lain yang Anda dukung', 'users', 'bg-sky-100 text-sky-700'],
        ] as [$label, $value, $hint, $icon, $color])
            <div class="card">
                <div class="card-body flex items-start gap-4">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $color }}">
                        <x-icon :name="$icon" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                        <p class="mt-0.5 text-2xl font-black text-slate-900">{{ $value }}</p>
                        <p class="mt-0.5 text-xs text-slate-400">{{ $hint }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="font-semibold text-slate-900">Laporan terbaru</h2>
                    <p class="text-xs text-slate-500">Lima laporan terakhir yang Anda buat.</p>
                </div>
                <a href="{{ route('pelapor.reports.index') }}" class="btn-ghost btn-sm">Lihat semua</a>
            </div>

            @if($latest->isEmpty())
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                        <x-icon name="photo" class="h-6 w-6" />
                    </span>
                    <p class="mt-4 font-semibold text-slate-700">Belum ada laporan</p>
                    <p class="mt-1 text-sm text-slate-500">Mulai dengan membuat laporan kerusakan pertama Anda.</p>
                    <a href="{{ route('pelapor.reports.create') }}" class="btn-primary btn-sm mt-5">Buat Laporan</a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Laporan</th>
                                <th>Fasilitas</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($latest as $report)
                                <tr class="hover:bg-slate-50">
                                    <td>
                                        <p class="font-mono text-xs font-semibold text-indigo-600">{{ $report->ticket_no }}</p>
                                        <p class="mt-0.5 line-clamp-1 max-w-xs text-sm text-slate-600">{{ $report->description }}</p>
                                    </td>
                                    <td class="text-sm text-slate-600">
                                        {{ $report->facility?->name }}
                                        <span class="block text-xs text-slate-400">{{ $report->facility?->location?->name }}</span>
                                    </td>
                                    <td><x-status-badge :status="$report->status" /></td>
                                    <td class="whitespace-nowrap text-xs text-slate-500">{{ $report->created_at?->format('d M Y') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('pelapor.reports.show', $report) }}" class="btn-ghost btn-sm">Detail</a>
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
                    <h2 class="font-semibold text-slate-900">Distribusi status</h2>
                </div>
                <div class="card-body space-y-4">
                    @php($labels = [
                        'pending' => 'Pending',
                        'diproses' => 'Diproses',
                        'selesai' => 'Selesai',
                        'closed' => 'Closed',
                        'digabung' => 'Digabung',
                    ])
                    @foreach($statusCounts as $status => $count)
                        @php($percent = $total > 0 ? round(($count / $total) * 100) : 0)
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-600">{{ $labels[$status] ?? $status }}</span>
                                <span class="font-semibold text-slate-900">{{ $count }}</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-indigo-500" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="font-semibold text-slate-900">Laporan yang Anda dukung</h2>
                </div>
                <div class="card-body">
                    @if($supportedReports->isEmpty())
                        <p class="text-sm text-slate-500">
                            Belum ada. Saat mengirim laporan yang mirip, Anda bisa memilih untuk menjadi pendukung
                            laporan yang sudah ada.
                        </p>
                    @else
                        <ul class="space-y-3">
                            @foreach($supportedReports as $report)
                                <li>
                                    <a href="{{ route('pelapor.reports.show', $report) }}" class="block rounded-xl border border-slate-200 p-3 transition hover:border-indigo-300 hover:bg-indigo-50/40">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono text-[11px] font-semibold text-indigo-600">{{ $report->ticket_no }}</span>
                                            <x-status-badge :status="$report->status" />
                                        </div>
                                        <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $report->description }}</p>
                                        <p class="mt-1 text-xs text-slate-400">{{ $report->facility?->shortLabel() }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
