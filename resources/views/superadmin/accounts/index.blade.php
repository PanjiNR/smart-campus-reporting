@extends('layouts.app')

@section('title', 'Kelola Akun')
@section('subtitle', 'Akun Pelapor, Sarpras, dan Superadmin')

@section('actions')
    <a href="{{ route('superadmin.accounts.create') }}" class="btn-primary btn-sm">
        <x-icon name="plus" class="h-4 w-4" /> Tambah Akun
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="font-semibold text-slate-900">Daftar akun</h2>
            <p class="text-xs text-slate-500">Login menggunakan username. Nonaktifkan akun alih-alih menghapus agar riwayat tetap utuh.</p>
        </div>
        <span class="badge bg-slate-100 text-slate-700 ring-slate-200">{{ $items->total() }} akun</span>
    </div>

    <div class="table-wrap">
        <table class="table-base">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Dibuat</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $account)
                    <tr class="hover:bg-slate-50">
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600">{{ $account->initials() }}</span>
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $account->name }}</p>
                                    @if($account->id === auth()->id())
                                        <p class="text-[11px] font-medium text-indigo-500">Akun Anda</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-600">{{ $account->username }}</td>
                        <td class="text-sm text-slate-600">{{ $account->email }}</td>
                        <td>
                            <span class="badge bg-indigo-50 text-indigo-700 ring-indigo-200">{{ $account->role?->name }}</span>
                        </td>
                        <td>
                            @if($account->is_active)
                                <span class="badge bg-emerald-100 text-emerald-700 ring-emerald-200">Aktif</span>
                            @else
                                <span class="badge bg-slate-100 text-slate-600 ring-slate-200">Nonaktif</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $account->created_at?->format('d M Y') }}</td>
                        <td>
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('superadmin.accounts.edit', $account) }}" class="btn-ghost btn-sm">Edit</a>
                                @if($account->id !== auth()->id())
                                    <form method="POST" action="{{ route('superadmin.accounts.toggle', $account) }}" onsubmit="return confirm('Ubah status aktif akun ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-ghost btn-sm {{ $account->is_active ? '!text-rose-600' : '!text-emerald-600' }}">
                                            {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
</div>
@endsection
