@props(['decision'])

@php
    /** @var \App\Enums\HasilCek $decision */
    $classes = match ($decision) {
        \App\Enums\HasilCek::UNIK => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        \App\Enums\HasilCek::DUPLIKAT_DUGAAN => 'bg-amber-100 text-amber-800 ring-amber-200',
        \App\Enums\HasilCek::DUPLIKAT_TERKONFIRMASI => 'bg-rose-100 text-rose-800 ring-rose-200',
        \App\Enums\HasilCek::CEK_AI_GAGAL => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
@endphp

<span class="badge {{ $classes }}">{{ $decision->label() }}</span>
