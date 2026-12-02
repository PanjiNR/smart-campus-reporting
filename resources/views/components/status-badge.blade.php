@props(['status'])

@php
    /** @var \App\Enums\StatusLaporan $status */
@endphp

<span class="badge {{ $status->badgeClasses() }}">{{ $status->label() }}</span>
