@extends('layouts.app')

@section('title', 'Audit Cek AI')
@section('subtitle', 'Jejak setiap pemeriksaan duplikat untuk transparansi')

@section('actions')
    <a href="{{ route('superadmin.dashboard') }}" class="btn-secondary btn-sm">
        <x-icon name="chart" class="h-4 w-4" /> Statistik
    </a>
@endsection

@section('content')
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Total Pemeriksaan', $summary['total'], 'bg-slate-100 text-slate-700'],
            ['Terkonfirmasi', $summary['confirmed'], 'bg-rose-100 text-rose-700'],
            ['Dugaan', $summary['suspected'], 'bg-amber-100 text-amber-700'],
            ['AI Gagal', $summary['failed'], 'bg-indigo-100 text-indigo-700'],
        ] as [$label, $value, $color])
            <div class="card">
                <div class="card-body flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-black text-slate-900">{{ $value }}</p>
                    </div>
                    <span class="grid h-10 w-10 place-items-center rounded-xl {{ $color }}">
                        <x-icon name="sparkles" class="h-5 w-5" />
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('superadmin.duplicate-checks.index') }}" class="card">
        <div class="card-body grid gap-3 md:grid-cols-2 xl:grid-cols-6">
            <div>
                <label class="label" for="decision">Keputusan</label>
                <select id="decision" name="decision" class="input">
                    <option value="">Semua</option>
                    @foreach(\App\Enums\HasilCek::cases() as $result)
                        <option value="{{ $result->value }}" @selected(request('decision') === $result->value)>{{ $result->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="ai_status">Status AI</label>
                <select id="ai_status" name="ai_status" class="input">
                    <option value="">Semua</option>
                    <option value="sukses" @selected(request('ai_status') === 'sukses')>Tanpa error</option>
                    <option value="gagal" @selected(request('ai_status') === 'gagal')>Ada error</option>
                </select>
            </div>
            <div>
                <label class="label" for="facility_id">Fasilitas</label>
                <select id="facility_id" name="facility_id" class="input">
                    <option value="">Semua</option>
                    @foreach($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>{{ $facility->name }} — {{ $facility->location?->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="from">Dari</label>
                <input id="from" name="from" type="date" value="{{ request('from') }}" class="input">
            </div>
            <div>
                <label class="label" for="to">Sampai</label>
                <input id="to" name="to" type="date" value="{{ request('to') }}" class="input">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary btn-sm">Terapkan</button>
                @if(request()->hasAny(['decision', 'ai_status', 'facility_id', 'from', 'to']))
                    <a href="{{ route('superadmin.duplicate-checks.index') }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card-header">
            <h2 class="font-semibold text-slate-900">Log pemeriksaan</h2>
            <span class="badge bg-slate-100 text-slate-700 ring-slate-200">{{ $items->total() }} baris</span>
        </div>

        @if($items->isEmpty())
            <div class="px-6 py-16 text-center text-sm text-slate-500">Belum ada pemeriksaan yang cocok dengan filter.</div>
        @else
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pelapor</th>
                            <th>Fasilitas</th>
                            <th>Keputusan</th>
                            <th>Kemiripan</th>
                            <th>Model / Latensi</th>
                            <th>Laporan</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $check)
                            <tr class="hover:bg-slate-50">
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $check->created_at?->format('d M Y H:i') }}</td>
                                <td class="text-sm text-slate-600">{{ $check->user?->name }}</td>
                                <td class="text-sm text-slate-600">
                                    {{ $check->facility?->name }}
                                    <span class="block text-xs text-slate-400">{{ $check->facility?->location?->name }}</span>
                                </td>
                                <td><x-result-badge :decision="$check->decision" /></td>
                                <td class="whitespace-nowrap text-sm font-semibold text-slate-700">{{ number_format((float) $check->confidence * 100, 0) }}%</td>
                                <td class="text-xs text-slate-500">
                                    {{ $check->model ?? '—' }}
                                    <span class="block text-slate-400">{{ $check->latency_ms }} ms</span>
                                </td>
                                <td class="text-xs">
                                    @if($check->report)
                                        <a href="{{ route('sarpras.reports.show', $check->report) }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $check->report->ticket_no }}</a>
                                    @else
                                        <span class="text-slate-400">Tidak tersimpan</span>
                                    @endif
                                    @if($check->matchedReport)
                                        <span class="block text-slate-400">mirip {{ $check->matchedReport->ticket_no }}</span>
                                    @endif
                                </td>
                                <td class="max-w-xs">
                                    <p class="line-clamp-2 text-xs text-slate-600">{{ $check->reason }}</p>
                                    @if($check->ai_error)
                                        <p class="mt-1 line-clamp-2 rounded bg-rose-50 p-1.5 text-[11px] text-rose-600">{{ $check->ai_error }}</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection
