@extends('layouts.app')

@section('title', 'Detail Laporan')
@section('subtitle', $report->ticket_no . ' · ' . ($report->facility?->shortLabel() ?? '-'))

@section('actions')
    <a href="{{ route('pelapor.reports.index') }}" class="btn-secondary btn-sm">
        <x-icon name="arrow-left" class="h-4 w-4" /> Daftar Laporan
    </a>
@endsection

@section('content')
<div class="grid gap-6 xl:grid-cols-[1.65fr_1fr]">
    <div class="space-y-6">
        @if($report->needs_review)
            <div class="alert alert-warning">
                <x-icon name="alert" class="h-5 w-5 shrink-0" />
                <div>
                    <p class="font-semibold">Laporan ini menunggu tinjauan duplikat.</p>
                    <p class="mt-0.5">Petugas Sarpras akan memutuskan apakah laporan ini digabung ke laporan induk atau diproses terpisah.</p>
                </div>
            </div>
        @endif

        @if($report->status === \App\Enums\StatusLaporan::Digabung && $report->parent)
            <div class="alert alert-info">
                <x-icon name="merge" class="h-5 w-5 shrink-0" />
                <div>
                    <p class="font-semibold">Laporan ini digabung ke {{ $report->parent->ticket_no }}.</p>
                    <p class="mt-0.5">
                        <a href="{{ route('pelapor.reports.show', $report->parent) }}" class="font-semibold underline">Buka laporan induk</a>
                        untuk memantau progres perbaikan.
                    </p>
                </div>
            </div>
        @endif

        <div class="card overflow-hidden">
            <div class="relative">
                <img src="{{ $report->photoUrl() }}" alt="Foto bukti {{ $report->ticket_no }}" class="max-h-[26rem] w-full object-cover">
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/80 to-transparent p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-white/15 px-3 py-1 font-mono text-xs font-bold text-white backdrop-blur">{{ $report->ticket_no }}</span>
                        <x-status-badge :status="$report->status" />
                        @if($report->needs_review)
                            <span class="badge bg-amber-400/90 text-amber-950 ring-amber-300">Perlu tinjauan</span>
                        @endif
                    </div>
                    <h2 class="mt-2 text-xl font-black text-white">{{ $report->facility?->name }}</h2>
                    <p class="text-sm text-slate-200">{{ $report->facility?->location?->name }} &middot; {{ $report->facility?->location?->building }}</p>
                </div>
            </div>

            <div class="card-body space-y-5">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Deskripsi kerusakan</h3>
                    <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $report->description }}</p>
                </div>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Detail lokasi</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->location_detail }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Kategori</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->facility?->category?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Prioritas</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->priority?->name ?? 'Belum ditetapkan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dilaporkan</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->created_at?->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pelapor</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $isOwner ? 'Anda' : ($report->reporter?->name ?? '—') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pemeriksaan AI</dt>
                        <dd class="mt-0.5 text-sm text-slate-700">{{ $report->ai_check_status?->label() ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Riwayat status</h2>
                <span class="text-xs text-slate-400">{{ $report->statusLogs->count() }} catatan</span>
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
    </div>

    <aside class="space-y-6">
        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Pendukung</h2>
                <span class="badge bg-slate-100 text-slate-700 ring-slate-200">{{ $report->supporters->count() }}</span>
            </div>
            <div class="card-body">
                @if($report->supporters->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada pendukung lain. Pendukung tercatat saat pelapor lain mengalami kerusakan yang sama.</p>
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

                @if($isOwner)
                    <p class="mt-4 rounded-xl bg-slate-50 p-3 text-xs text-slate-500">Anda adalah pelapor asli laporan ini.</p>
                @elseif($isSupporter)
                    <p class="mt-4 rounded-xl bg-emerald-50 p-3 text-xs font-medium text-emerald-700">Anda terdaftar sebagai pendukung laporan ini.</p>
                @endif

                @if($canSupport)
                    <form method="POST" action="{{ route('pelapor.reports.support', $report) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        <div>
                            <label for="note" class="label">Catatan (opsional)</label>
                            <textarea id="note" name="note" rows="2" maxlength="500" class="input" placeholder="Contoh: saya juga melihat kerusakan yang sama di titik berbeda."></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full">Saya juga mengalami ini</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="font-semibold text-slate-900">Feedback pelapor</h2>
            </div>
            <div class="card-body">
                @if($report->feedback)
                    <div class="flex items-center gap-1 text-amber-400">
                        @for($i = 1; $i <= 5; $i++)
                            <x-icon name="star" class="h-5 w-5 {{ $i <= $report->feedback->rating ? 'fill-current' : 'text-slate-300' }}" />
                        @endfor
                        <span class="ml-2 text-sm font-bold text-slate-700">{{ $report->feedback->rating }}/5</span>
                    </div>
                    @if($report->feedback->review)
                        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">“{{ $report->feedback->review }}”</p>
                    @endif
                    <p class="mt-2 text-[11px] text-slate-400">Dikirim {{ $report->feedback->created_at?->format('d M Y H:i') }}</p>
                @elseif($canFeedback)
                    <p class="text-sm text-slate-600">Perbaikan sudah selesai. Beri penilaian Anda agar kualitas layanan Sarpras dapat diukur.</p>
                    <form method="POST" action="{{ route('pelapor.reports.feedback', $report) }}" class="mt-4 space-y-4">
                        @csrf
                        <fieldset>
                            <legend class="label">Rating <span class="text-rose-500">*</span></legend>
                            <div class="flex gap-2">
                                @for($i = 1; $i <= 5; $i++)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="rating" value="{{ $i }}" class="peer sr-only" required>
                                        <span class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 text-slate-300 transition peer-checked:border-amber-300 peer-checked:bg-amber-50 peer-checked:text-amber-500 hover:bg-slate-50">
                                            <x-icon name="star" class="h-5 w-5" />
                                        </span>
                                        <span class="sr-only">{{ $i }} bintang</span>
                                    </label>
                                @endfor
                            </div>
                        </fieldset>
                        <div>
                            <label for="review" class="label">Ulasan (opsional)</label>
                            <textarea id="review" name="review" rows="3" maxlength="2000" class="input" placeholder="Bagaimana kualitas perbaikannya?"></textarea>
                        </div>
                        <button type="submit" class="btn-success w-full">Kirim Feedback &amp; Tutup Laporan</button>
                    </form>
                @elseif($report->status === \App\Enums\StatusLaporan::Selesai)
                    <p class="text-sm text-slate-500">Feedback hanya dapat dikirim oleh pelapor asli laporan ini.</p>
                @else
                    <p class="text-sm text-slate-500">Formulir feedback tersedia setelah laporan berstatus <strong>Selesai</strong>.</p>
                @endif
            </div>
        </div>

        @if($report->duplicateChecks->isNotEmpty())
            <div class="card">
                <div class="card-header">
                    <h2 class="font-semibold text-slate-900">Jejak pemeriksaan</h2>
                </div>
                <div class="card-body space-y-3">
                    @foreach($report->duplicateChecks as $check)
                        <div class="rounded-xl border border-slate-200 p-3">
                            <x-result-badge :decision="$check->decision" />
                            <p class="mt-2 text-xs text-slate-600">{{ $check->reason }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                Kemiripan {{ number_format((float) $check->confidence * 100, 0) }}%
                                &middot; {{ $check->model ?? 'tanpa model' }}
                                &middot; {{ $check->created_at?->format('d M Y H:i') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </aside>
</div>
@endsection
