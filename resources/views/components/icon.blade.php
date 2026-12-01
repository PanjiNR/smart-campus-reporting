@props(['name' => 'info'])

@php
    $paths = [
        'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="m3 10.5 9-7.5 9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z"/>',
        'list' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'plus' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>',
        'shield' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6v5.5c0 4.5 3 8.2 7.5 9.5 4.5-1.3 7.5-5 7.5-9.5V6L12 3Z"/><path stroke-linecap="round" d="m9 12 2 2 4-4"/>',
        'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19"/><circle cx="10" cy="7" r="3.5"/><path stroke-linecap="round" d="M17 6.5a3 3 0 0 1 0 5.8M21 19v-1a3.5 3.5 0 0 0-2.5-3.35"/>',
        'database' => '<ellipse cx="12" cy="5.5" rx="7.5" ry="3"/><path stroke-linecap="round" d="M4.5 5.5v6c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3v-6M4.5 11.5v6c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3v-6"/>',
        'sparkles' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.7 4.3L18 9l-4.3 1.7L12 15l-1.7-4.3L6 9l4.3-1.7L12 3Z"/><path stroke-linecap="round" d="M18.5 14.5l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8.8-2ZM5 15l.6 1.4L7 17l-1.4.6L5 19l-.6-1.4L3 17l1.4-.6L5 15Z"/>',
        'bell' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 17H9m9 0a2 2 0 0 0 .8-1.6v-3.65c0-2.24-1.15-4.3-3-5.45V6a3 3 0 1 0-6 0v.3c-1.85 1.15-3 3.2-3 5.45v3.65A2 2 0 0 0 6 17h12ZM10 20a2 2 0 0 0 4 0"/>',
        'logout' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3m0 0 4-4m-4 4 4 4M10 4h9a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-9"/>',
        'check' => '<path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/>',
        'alert' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 2.6 17.2A1.6 1.6 0 0 0 4 19.6h16a1.6 1.6 0 0 0 1.4-2.4L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v5M12 8h.01"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/>',
        'photo' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 20"/>',
        'arrow-left' => '<path stroke-linecap="round" stroke-linejoin="round" d="m12 19-7-7 7-7M5 12h14"/>',
        'arrow-right' => '<path stroke-linecap="round" stroke-linejoin="round" d="m12 5 7 7-7 7M19 12H5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/>',
        'location' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'tag' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20.6 13.6 12.4 21.8a2 2 0 0 1-2.8 0L3 15.2V3h12.2l5.4 5.4a2 2 0 0 1 0 2.8Z"/><circle cx="8" cy="8" r="1.5"/>',
        'close' => '<path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/>',
        'star' => '<path stroke-linecap="round" stroke-linejoin="round" d="m12 3 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.8 6.2 20.9l1.1-6.5L2.6 9.8l6.5-.9L12 3Z"/>',
        'filter' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/>',
        'download' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>',
        'eye' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
        'merge' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 4v5a3 3 0 0 0 3 3h7m0 0-3-3m3 3-3 3M7 20v-5a3 3 0 0 1 3-3"/>',
        'edit' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17v3Z"/><path stroke-linecap="round" d="m13.5 6.5 3 3"/>',
        'trash' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V5h6v2m-8 0 1 13h8l1-13"/>',
        'building' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h4a1 1 0 0 1 1 1v11M8 7h4M8 11h4M8 15h4M8 19h4M2 21h20"/>',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'h-5 w-5', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'viewBox' => '0 0 24 24']) }} aria-hidden="true">
    {!! $paths[$name] ?? $paths['info'] !!}
</svg>
