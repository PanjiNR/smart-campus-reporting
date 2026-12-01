@extends('layouts.app')

@section('title', 'Hasil Pemeriksaan Duplikat')
@section('subtitle', 'Tinjau laporan yang mirip sebelum melanjutkan')

@section('content')
@php
    $isSuspected = ($payload['decision'] ?? '') === \App\Enums\HasilCek::DUPLIKAT_DUGAAN->value;
    $confidence = (float) ($payload['confidence'] ?? 0);
    $percent = (int) round($confidence * 100);
@endphp

<div class="mx-auto max-w-4xl space-y-6">
    <div class="card overflow-hidden">
        <div class="border-b border-slate-100 bg-gradient-to-r {{ $isSuspected ? 'from-amber-50 to-white' : 'from-rose-50 to-white' }} px-6 py-6">
            <div class="flex flex-wrap items-start gap-4">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl {{ $isSuspected ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700' }}">
                    <x-icon :name="$isSuspected ? 'alert' : 'merge'" class="h-6 w-6" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] {{ $isSuspected ? 'text-amber-600' : 'text-rose-600' }}">
                        {{ $isSuspected ? 'Dugaan duplikat' : 'Duplikat terkonfirmasi' }}
                    </p>
                    <h2 class="mt-1 text-xl font-black text-slate-900">
                        {{ $isSuspected ? 'Kami menemukan laporan yang mirip' : 'Laporan ini sudah pernah dilaporkan' }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $payload['reason'] ?? 'Sistem membandingkan laporan Anda dengan laporan aktif pada fasilitas yang sama.' }}
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-3xl font-black text-slate-900">{{ $percent }}%</p>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kemiripan</p>
                </div>
            </div>

            <div class="mt-4 h-2 overflow-hidden rounded-full bg-white">
                <div class="h-full rounded-full {{ $isSuspected ? 'bg-amber-400' : 'bg-rose-500' }}" style="width: {{ max(4, $percent) }}%"></div>
            </div>
        </div>

        <div class="card-body space-y-5">
            @if($parent)
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">Laporan induk yang disarankan</h3>
                    <div class="mt-2 flex flex-col gap-4 rounded-2xl border border-slate-200 p-4 sm:flex-row">
                        <img src="{{ $parent->photoUrl() }}" alt="Foto laporan induk" class="h-32 w-full rounded-xl object-cover sm:w-44">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-indigo-600">{{ $parent->ticket_no }}</span>
                                <x-status-badge :status="$parent->status" />
                            </div>
                            <p class="mt-2 text-sm text-slate-700">{{ $parent->description }}</p>
                            <p class="mt-2 text-xs text-slate-500">
                                <span class="font-semibold">{{ $parent->facility?->name }}</span>
                                &middot; {{ $parent->facility?->location?->name }}
                                &middot; {{ $parent->location_detail }}
                            </p>
                            <p class="mt-1 text-xs text-slate-400">Dilaporkan {{ $parent->created_at?->format('d M Y H:i') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @if($candidates->isNotEmpty())
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">Kandidat lain yang diperiksa ({{ $candidates->count() }})</h3>
                    <ul class="mt-2 space-y-2">
                        @foreach($candidates as $candidate)
                            @continue($parent && $candidate->id === $parent->id)
                            <li class="rounded-xl border border-slate-200 p-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-[11px] font-bold text-slate-500">{{ $candidate->ticket_no }}</span>
                                    <x-status-badge :status="$candidate->status" />
                                    <span class="text-xs text-slate-400">{{ $candidate->facility?->shortLabel() }}</span>
                                </div>
                                <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $candidate->description }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($isSuspected)
                <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                    <p class="font-semibold">Laporan Anda belum disimpan.</p>
                    <p class="mt-1 leading-relaxed">
                        Pilih <strong>Gabung sebagai pendukung</strong> bila kerusakan ini sama, atau
                        <strong>tetap kirim</strong> bila Anda yakin ini kerusakan berbeda. Laporan yang tetap dikirim
                        akan ditandai <em>perlu tinjauan</em> dan diputuskan Petugas Sarpras.
                    </p>
                </div>
            @else
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                    <p class="font-semibold">Tidak ada tiket baru yang dibuat.</p>
                    <p class="mt-1 leading-relaxed">
                        Laporan ini identik dengan laporan aktif yang sudah ada. Bergabunglah sebagai pendukung agar
                        Anda tetap menerima notifikasi progres tanpa membuat antrean ganda.
                    </p>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
            <form method="POST" action="{{ route('pelapor.reports.duplicate.cancel') }}">
                @csrf
                <button type="submit" class="btn-ghost">Batalkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                @if($isSuspected)
                    <form method="POST" action="{{ route('pelapor.reports.duplicate.confirm') }}">
                        @csrf
                        <input type="hidden" name="action" value="keep">
                        <input type="hidden" name="token" value="{{ $payload['pending_token'] }}">
                        <button type="submit" class="btn-secondary">Tetap Kirim Laporan Baru</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('pelapor.reports.duplicate.confirm') }}">
                    @csrf
                    <input type="hidden" name="action" value="link">
                    @if(! empty($payload['pending_token']))
                        <input type="hidden" name="token" value="{{ $payload['pending_token'] }}">
                    @endif
                    <input type="hidden" name="parent_id" value="{{ $payload['parent_id'] ?? '' }}">
                    <button type="submit" class="btn-primary">
                        <x-icon name="merge" class="h-4 w-4" />
                        {{ $payload['parent_id'] ? 'Gabung sebagai Pendukung' : 'Kembali ke Formulir' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <p class="text-center text-xs text-slate-400">
        Keputusan akhir atas dugaan duplikat tetap berada di Petugas Sarpras. Semua pemeriksaan tercatat untuk audit.
    </p>
</div>
@endsection
