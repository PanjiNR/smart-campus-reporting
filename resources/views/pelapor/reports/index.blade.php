@extends('layouts.app')

@section('title', 'Laporan Saya')
@section('subtitle', 'Laporan yang Anda buat dan dukung')

@section('actions')
    <a href="{{ route('pelapor.reports.create') }}" class="btn-primary btn-sm">
        <x-icon name="plus" class="h-4 w-4" /> Buat Laporan
    </a>
@endsection

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('pelapor.reports.index') }}" class="card">
        <div class="card-body grid gap-3 md:grid-cols-2 xl:grid-cols-6">
            <div class="xl:col-span-2">
                <label class="label" for="q">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input id="q" name="q" type="search" value="{{ request('q') }}" class="input !pl-9" placeholder="Nomor tiket atau deskripsi">
                </div>
            </div>

            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    @foreach(\App\Enums\StatusLaporan::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="facility_id">Fasilitas</label>
                <select id="facility_id" name="facility_id" class="input">
                    <option value="">Semua fasilitas</option>
                    @foreach($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>
                            {{ $facility->name }} — {{ $facility->location?->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="from">Dari tanggal</label>
                <input id="from" name="from" type="date" value="{{ request('from') }}" class="input">
            </div>

            <div>
                <label class="label" for="to">Sampai tanggal</label>
                <input id="to" name="to" type="date" value="{{ request('to') }}" class="input">
            </div>

            <div class="flex items-end gap-2 md:col-span-2 xl:col-span-6">
                <button type="submit" class="btn-primary btn-sm">
                    <x-icon name="filter" class="h-4 w-4" /> Terapkan Filter
                </button>
                @if(request()->hasAny(['q', 'status', 'facility_id', 'from', 'to']))
                    <a href="{{ route('pelapor.reports.index') }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="font-semibold text-slate-900">Daftar laporan</h2>
                <p class="text-xs text-slate-500">{{ $items->total() }} laporan ditemukan.</p>
            </div>
        </div>

        @if($items->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                    <x-icon name="list" class="h-6 w-6" />
                </span>
                <p class="mt-4 font-semibold text-slate-700">Tidak ada laporan yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah filter atau buat laporan baru.</p>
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
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $report->location_detail }}</p>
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
                                <td class="text-sm text-slate-600">{{ $report->supporters_count ?? $report->supporters()->count() }}</td>
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $report->created_at?->format('d M Y') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('pelapor.reports.show', $report) }}" class="btn-ghost btn-sm">
                                        Detail <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
