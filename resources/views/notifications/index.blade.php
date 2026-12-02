@extends('layouts.app')

@section('title', 'Notifikasi')
@section('subtitle', 'Semua pemberitahuan untuk akun Anda')

@section('actions')
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="btn-secondary btn-sm">Tandai semua dibaca</button>
    </form>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="font-semibold text-slate-900">Kotak Masuk</h2>
            <p class="text-xs text-slate-500">Notifikasi in-app dikirim otomatis saat status laporan berubah.</p>
        </div>
        <span class="badge bg-slate-100 text-slate-700 ring-slate-200">{{ $items->total() }} notifikasi</span>
    </div>

    @if($items->isEmpty())
        <div class="px-6 py-16 text-center">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                <x-icon name="bell" class="h-6 w-6" />
            </span>
            <p class="mt-4 font-semibold text-slate-700">Belum ada notifikasi</p>
            <p class="mt-1 text-sm text-slate-500">Pemberitahuan akan muncul di sini setelah ada aktivitas pada laporan Anda.</p>
        </div>
    @else
        <ul class="divide-y divide-slate-100">
            @foreach($items as $notification)
                <li class="flex items-start gap-4 px-5 py-4 {{ $notification->isRead() ? '' : 'bg-indigo-50/40' }}">
                    <span class="mt-0.5 grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $notification->isRead() ? 'bg-slate-100 text-slate-400' : 'bg-indigo-100 text-indigo-600' }}">
                        <x-icon name="bell" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-slate-800">{{ $notification->title }}</p>
                            @unless($notification->isRead())
                                <span class="badge bg-indigo-100 text-indigo-700 ring-indigo-200">Baru</span>
                            @endunless
                        </div>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $notification->body }}</p>
                        <p class="mt-1.5 text-[11px] font-medium uppercase tracking-wide text-slate-400">
                            {{ $notification->created_at?->diffForHumans() }}
                            @if($notification->report)
                                &middot; {{ $notification->report->ticket_no }}
                            @endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                        @csrf
                        <button type="submit" class="btn-ghost btn-sm">Buka</button>
                    </form>
                </li>
            @endforeach
        </ul>

        <div class="border-t border-slate-100 px-5 py-4">
            {{ $items->links() }}
        </div>
    @endif
</div>
@endsection
