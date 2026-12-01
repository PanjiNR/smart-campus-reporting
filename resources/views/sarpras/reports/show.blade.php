@extends('layouts.app')

@section('title', 'Kelola Laporan')
@section('subtitle', $report->ticket_no . ' · ' . ($report->facility?->shortLabel() ?? '-'))

@section('actions')
    <a href="{{ route('sarpras.reports.index') }}" class="btn-secondary btn-sm">
        <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
    </a>
@endsection

@section('content')
<div class="grid gap-6 xl:grid-cols-[1.65fr_1fr]">
    <div class="space-y-6">
        @if($report->needs_review)
            <div class="alert alert-warning">
                <x-icon name="shield" class="h-5 w-5 shrink-0" />
                <div class="flex-1">
                    <p class="font-semibold">Laporan ini menunggu keputusan duplikat.</p>
                    <p class="mt-0.5">Laporan tidak dapat dipindahkan ke Diproses sebelum tinjauan duplikat selesai.</p>
                </div>
                <a href="{{ route('sarpras.review.show', $report) }}" class="btn-warning btn-sm">Tinjau Sekarang</a>
            </div>
        @endif

        <div class="card overflow-hidden">
            <img src="{{ $report->photoUrl() }}" alt="Foto bukti {{ $report->ticket_no }}" class="max-h-[24rem] w-full object-cover">
            <div class="card-body space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-indigo-50 px-3 py-1 font-mono text-xs font-bold text-indigo-700">{{ $report->ticket_no }}</span>
                    <x-status-badge :status="$report->status" />
                    @if($report->priority)
                        <span class="badge bg-slate-100 text-slate-700 ring-slate-200">Prioritas {{ $report->priority->name }}</span>
                    @endif
                </div>

                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $report->facility?->name }}</h2>
                    <p class="text-sm text-slate-500">{{ $report->facility?->location?->name }} &middot; {{ $report->facility?->location?->building }} &middot; {{ $report->facility?->category?->name }}</p>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Deskripsi</h3>
                    <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $report->description }}</p>
                </div>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Detail lokasi</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->location_detail }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pelapor</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->reporter?->name }} <span class="text-xs text-slate-400">@ {{ $report->reporter?->username }}</span></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dibuat</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->created_at?->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Selesai</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->completed_at?->translatedFormat('d F Y, H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Cek AI</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->ai_check_status?->label() ?? '—' }} <span class="text-xs text-slate-400">({{ $report->ai_retry_count }} percobaan ulang)</span></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pendukung</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->supporters->count() }} orang</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Riwayat status</h2>
            </div>
            <div class="card-body">
                <ol class="relative space-y-5 border-l border-slate-200 pl-6">
                    @foreach($report->statusLogs->sortBy('id') as $log)
                        <li class="relative">
                            <span class="absolute -left-[1.9rem] top-1 grid h-6 w-6 place-items-center rounded-full bg-white ring-2 ring-indigo-200">
                                <span class="h-2 w-2 rounded-full bg-indigo-500"></span>
                            </span>
                            <div class="flex flex-wrap items-center gap-2">
                                @if($log->from_status)
                                    <span class="text-xs font-semibold text-slate-400">{{ $log->from_status->label() }}</span>
                                    <x-icon name="arrow-right" class="h-3 w-3 text-slate-300" />
                                @endif
                                <span class="text-sm font-bold text-slate-800">{{ $log->to_status?->label() }}</span>
                                <span class="text-xs text-slate-400">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            @if($log->note)
                                <p class="mt-1 text-sm text-slate-600">{{ $log->note }}</p>
                            @endif
                            <p class="mt-0.5 text-[11px] text-slate-400">oleh {{ $log->actor?->name ?? 'Sistem' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        @if($report->mergedReports->isNotEmpty())
            <div class="card">
                <div class="card-header">
                    <h2 class="font-semibold text-slate-900">Laporan yang digabung ke sini</h2>
                    <span class="badge bg-purple-100 text-purple-700 ring-purple-200">{{ $report->mergedReports->count() }}</span>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach($report->mergedReports as $merged)
                        <li class="flex flex-wrap items-center gap-2 px-5 py-3 text-sm">
                            <span class="font-mono text-xs font-bold text-purple-600">{{ $merged->ticket_no }}</span>
                            <span class="min-w-0 flex-1 truncate text-slate-600">{{ $merged->description }}</span>
                            <a href="{{ route('sarpras.reports.show', $merged) }}" class="btn-ghost btn-sm">Lihat</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <aside class="space-y-6">
        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Tindakan</h2>
            </div>
            <div class="card-body space-y-5">
                @if($report->status === \App\Enums\StatusLaporan::Pending && ! $report->needs_review)
                    <form method="POST" action="{{ route('sarpras.reports.priority', $report) }}" class="space-y-2">
                        @csrf
                        @method('PATCH')
                        <label for="priority_id" class="label">Tetapkan prioritas</label>
                        <select id="priority_id" name="priority_id" class="input" required>
                            <option value="">Pilih prioritas…</option>
                            @foreach($priorities as $priority)
                                <option value="{{ $priority->id }}" @selected($report->priority_id === $priority->id)>{{ $priority->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-secondary w-full">Simpan Prioritas</button>
                    </form>
                @endif

                @if($nextStatuses->isNotEmpty())
                    <form method="POST" action="{{ route('sarpras.reports.status', $report) }}" class="space-y-2 {{ $report->status === \App\Enums\StatusLaporan::Pending ? 'border-t border-slate-100 pt-5' : '' }}">
                        @csrf
                        @method('PATCH')
                        <label for="status" class="label">Ubah status</label>
                        <select id="status" name="status" class="input" required>
                            <option value="">Pilih status tujuan…</option>
                            @foreach($nextStatuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <textarea name="note" rows="2" maxlength="1000" class="input" placeholder="Catatan tindakan (opsional)"></textarea>
                        <button type="submit" class="btn-primary w-full">Perbarui Status</button>
                    </form>
                @else
                    <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-500">Tidak ada transisi status yang tersedia untuk status saat ini.</p>
                @endif

                @if($report->status === \App\Enums\StatusLaporan::Pending)
                    <p class="text-xs text-slate-400">
                        Status Pending hanya dapat berubah ke Diproses setelah prioritas ditetapkan dan tinjauan duplikat selesai.
                    </p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Pendukung</h2>
                <span class="badge bg-slate-100 text-slate-700 ring-slate-200">{{ $report->supporters->count() }}</span>
            </div>
            <div class="card-body">
                @if($report->supporters->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada pendukung.</p>
                @else
                    <ul class="space-y-3">
                        @foreach($report->supporters as $supporter)
                            <li class="flex items-start gap-3">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600">{{ $supporter->user?->initials() }}</span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-700">{{ $supporter->user?->name }}</p>
                                    @if($supporter->note)
                                        <p class="text-xs text-slate-500">{{ $supporter->note }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        @if($report->feedback)
            <div class="card">
                <div class="card-header">
                    <h2 class="font-semibold text-slate-900">Feedback pelapor</h2>
                </div>
                <div class="card-body">
                    <div class="flex items-center gap-1 text-amber-400">
                        @for($i = 1; $i <= 5; $i++)
                            <x-icon name="star" class="h-5 w-5 {{ $i <= $report->feedback->rating ? 'fill-current' : 'text-slate-300' }}" />
                        @endfor
                        <span class="ml-2 text-sm font-bold text-slate-700">{{ $report->feedback->rating }}/5</span>
                    </div>
                    @if($report->feedback->review)
                        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">“{{ $report->feedback->review }}”</p>
                    @endif
                </div>
            </div>
        @endif

        @if($report->duplicateChecks->isNotEmpty())
            <div class="card">
                <div class="card-header">
                    <h2 class="font-semibold text-slate-900">Pemeriksaan duplikat</h2>
                </div>
                <div class="card-body space-y-3">
                    @foreach($report->duplicateChecks as $check)
                        <div class="rounded-xl border border-slate-200 p-3">
                            <x-result-badge :decision="$check->decision" />
                            <p class="mt-2 text-xs text-slate-600">{{ $check->reason }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ number_format((float) $check->confidence * 100, 0) }}% &middot;
                                {{ $check->model ?? 'tanpa model' }} &middot;
                                {{ $check->latency_ms }} ms &middot;
                                {{ $check->created_at?->format('d M Y H:i') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </aside>
</div>
@endsection
