@extends('layouts.app')

@section('title', 'Semua Laporan')
@section('subtitle', 'Kelola antrean perbaikan fasilitas kampus')

@section('actions')
    <a href="{{ route('sarpras.review.index') }}" class="btn-secondary btn-sm">
        <x-icon name="shield" class="h-4 w-4" /> Tinjauan Duplikat
    </a>
@endsection

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('sarpras.reports.index') }}" class="card">
        <div class="card-body grid gap-3 md:grid-cols-2 xl:grid-cols-7">
            <div class="xl:col-span-2">
                <label class="label" for="q">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input id="q" name="q" type="search" value="{{ request('q') }}" class="input !pl-9" placeholder="Tiket, deskripsi, lokasi">
                </div>
            </div>

            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua</option>
                    @foreach(\App\Enums\StatusLaporan::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="priority_id">Prioritas</label>
                <select id="priority_id" name="priority_id" class="input">
                    <option value="">Semua</option>
                    @foreach($priorities as $priority)
                        <option value="{{ $priority->id }}" @selected(request('priority_id') == $priority->id)>{{ $priority->name }}</option>
                    @endforeach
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

            <div class="flex items-end gap-2 md:col-span-2 xl:col-span-7">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="review" value="1" @checked(request()->boolean('review')) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Hanya yang perlu tinjauan
                </label>
                <button type="submit" class="btn-primary btn-sm ml-auto">
                    <x-icon name="filter" class="h-4 w-4" /> Terapkan
                </button>
                @if(request()->hasAny(['q', 'status', 'priority_id', 'facility_id', 'from', 'to', 'review']))
                    <a href="{{ route('sarpras.reports.index') }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card-header">
            <h2 class="font-semibold text-slate-900">Antrean laporan</h2>
            <span class="badge bg-slate-100 text-slate-700 ring-slate-200">{{ $items->total() }} hasil</span>
        </div>

        @if($items->isEmpty())
            <div class="px-6 py-16 text-center text-sm text-slate-500">Tidak ada laporan yang cocok dengan filter.</div>
        @else
            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Laporan</th>
                            <th>Fasilitas</th>
                            <th>Pelapor</th>
                            <th>Status</th>
                            <th>Prioritas</th>
                            <th>Pendukung</th>
                            <th>Tanggal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $report)
                            <tr class="hover:bg-slate-50">
                                <td>
                                    <p class="font-mono text-xs font-semibold text-indigo-600">{{ $report->ticket_no }}</p>
                                    <p class="mt-0.5 line-clamp-1 max-w-xs text-sm text-slate-600">{{ $report->description }}</p>
                                </td>
                                <td class="text-sm text-slate-600">
                                    {{ $report->facility?->name }}
                                    <span class="block text-xs text-slate-400">{{ $report->facility?->location?->name }}</span>
                                </td>
                                <td class="text-sm text-slate-600">{{ $report->reporter?->name }}</td>
                                <td>
                                    <x-status-badge :status="$report->status" />
                                    @if($report->needs_review)
                                        <span class="mt-1 block text-[11px] font-semibold text-rose-600">Perlu tinjauan</span>
                                    @endif
                                </td>
                                <td class="text-sm text-slate-600">{{ $report->priority?->name ?? '—' }}</td>
                                <td class="text-sm text-slate-600">{{ $report->supporters_count }}</td>
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $report->created_at?->format('d M Y') }}</td>
                                <td class="text-right">
                                    <a href="{{ $report->needs_review && $report->status === \App\Enums\StatusLaporan::Pending ? route('sarpras.review.show', $report) : route('sarpras.reports.show', $report) }}"
                                       class="btn-ghost btn-sm">
                                        {{ $report->needs_review && $report->status === \App\Enums\StatusLaporan::Pending ? 'Tinjau' : 'Kelola' }}
                                    </a>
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
