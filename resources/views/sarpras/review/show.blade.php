@extends('layouts.app')

@section('title', 'Keputusan Duplikat')
@section('subtitle', $report->ticket_no . ' vs ' . ($parent?->ticket_no ?? 'laporan induk tidak ditemukan'))

@section('actions')
    <a href="{{ route('sarpras.review.index') }}" class="btn-secondary btn-sm">
        <x-icon name="arrow-left" class="h-4 w-4" /> Antrean
    </a>
@endsection

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="card border-amber-200">
        <div class="card-body flex flex-wrap items-center gap-4">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-amber-100 text-amber-700">
                <x-icon name="shield" class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-bold text-slate-900">Putuskan apakah dua laporan ini membahas kerusakan yang sama.</p>
                <p class="mt-0.5 text-xs text-slate-500">
                    Gabungkan bila objek, jenis kerusakan, dan lokasi sama. Nyatakan bukan duplikat bila gejala atau objeknya berbeda.
                </p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <div class="card ring-2 ring-amber-300">
            <div class="card-header bg-amber-50/70">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Laporan baru — perlu tinjauan</p>
                    <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ $report->ticket_no }}</p>
                </div>
                <x-status-badge :status="$report->status" />
            </div>
            <img src="{{ $report->photoUrl() }}" alt="Foto laporan baru" class="h-52 w-full object-cover">
            <div class="card-body space-y-3">
                <p class="text-sm leading-relaxed text-slate-700">{{ $report->description }}</p>
                <dl class="space-y-1.5 text-xs text-slate-500">
                    <div><span class="font-semibold text-slate-600">Fasilitas:</span> {{ $report->facility?->name }} — {{ $report->facility?->location?->name }}</div>
                    <div><span class="font-semibold text-slate-600">Detail lokasi:</span> {{ $report->location_detail }}</div>
                    <div><span class="font-semibold text-slate-600">Pelapor:</span> {{ $report->reporter?->name }}</div>
                    <div><span class="font-semibold text-slate-600">Dibuat:</span> {{ $report->created_at?->format('d M Y H:i') }}</div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Laporan induk yang diduga</p>
                    <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ $parent?->ticket_no ?? 'Tidak tersedia' }}</p>
                </div>
                @if($parent)
                    <x-status-badge :status="$parent->status" />
                @endif
            </div>

            @if($parent)
                <img src="{{ $parent->photoUrl() }}" alt="Foto laporan induk" class="h-52 w-full object-cover">
                <div class="card-body space-y-3">
                    <p class="text-sm leading-relaxed text-slate-700">{{ $parent->description }}</p>
                    <dl class="space-y-1.5 text-xs text-slate-500">
                        <div><span class="font-semibold text-slate-600">Fasilitas:</span> {{ $parent->facility?->name }} — {{ $parent->facility?->location?->name }}</div>
                        <div><span class="font-semibold text-slate-600">Detail lokasi:</span> {{ $parent->location_detail }}</div>
                        <div><span class="font-semibold text-slate-600">Pelapor:</span> {{ $parent->reporter?->name }}</div>
                        <div><span class="font-semibold text-slate-600">Dibuat:</span> {{ $parent->created_at?->format('d M Y H:i') }}</div>
                        <div><span class="font-semibold text-slate-600">Pendukung:</span> {{ $parent->supporters->count() }} orang</div>
                    </dl>
                    <a href="{{ route('sarpras.reports.show', $parent) }}" class="btn-ghost btn-sm">Buka detail laporan induk</a>
                </div>
            @else
                <div class="card-body">
                    <p class="text-sm text-rose-600">Laporan induk sudah tidak tersedia. Opsi gabungkan dinonaktifkan; nyatakan laporan baru ini bukan duplikat.</p>
                </div>
            @endif
        </div>
    </div>

    @if($report->duplicateChecks->isNotEmpty())
        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Hasil pemeriksaan sistem</h2>
            </div>
            <div class="card-body space-y-3">
                @foreach($report->duplicateChecks as $check)
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-result-badge :decision="$check->decision" />
                            <span class="text-xs font-semibold text-slate-600">{{ number_format((float) $check->confidence * 100, 0) }}% kemiripan</span>
                            <span class="text-xs text-slate-400">{{ $check->model ?? 'tanpa model' }} &middot; {{ $check->latency_ms }} ms</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">{{ $check->reason }}</p>
                        @if($check->ai_error)
                            <p class="mt-1 rounded-lg bg-slate-50 p-2 text-[11px] text-slate-500">Error: {{ $check->ai_error }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h2 class="font-semibold text-slate-900">Keputusan Petugas Sarpras</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('sarpras.review.decide', $report) }}" class="space-y-4" id="decision-form">
                @csrf
                <div>
                    <label for="note" class="label">Catatan keputusan</label>
                    <textarea id="note" name="note" rows="3" maxlength="1000" class="input"
                              placeholder="Contoh: objek dan gejala sama, digabung ke laporan induk."></textarea>
                    <p class="mt-1 text-xs text-slate-400">Catatan masuk ke riwayat status dan dapat dibaca pelapor.</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <button type="submit" name="action" value="merge" id="merge-button"
                            class="btn-primary !py-3" {{ $parent ? '' : 'disabled' }}>
                        <x-icon name="merge" class="h-4 w-4" /> Gabungkan ke {{ $parent?->ticket_no ?? 'Laporan Induk' }}
                    </button>
                    <button type="submit" name="action" value="reject" class="btn-secondary !py-3">
                        <x-icon name="check" class="h-4 w-4" /> Bukan Duplikat
                    </button>
                </div>

                @if($parent)
                    <label class="flex items-start gap-2 rounded-xl bg-amber-50 p-3 text-xs text-amber-800">
                        <input type="checkbox" id="confirm-merge" class="mt-0.5 h-4 w-4 rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                        Saya sudah membandingkan foto dan deskripsi, dan yakin kedua laporan membahas kerusakan yang sama.
                    </label>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('decision-form');
        const merge = document.getElementById('merge-button');
        const confirm = document.getElementById('confirm-merge');

        form?.addEventListener('submit', (event) => {
            if (event.submitter?.value === 'merge' && confirm && !confirm.checked) {
                event.preventDefault();
                confirm.reportValidity();
                confirm.focus();
                return;
            }
            if (event.submitter) {
                event.submitter.disabled = true;
                event.submitter.textContent = 'Menyimpan keputusan…';
            }
        });
    });
</script>
@endpush
