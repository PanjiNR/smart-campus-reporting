@extends('layouts.app')

@section('title', 'Edit Akun')
@section('subtitle', $account->name . ' · @' . $account->username)

@section('actions')
    <a href="{{ route('superadmin.accounts.index') }}" class="btn-secondary btn-sm">
        <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
    </a>
@endsection

@section('content')
<div class="mx-auto max-w-2xl">
    <form method="POST" action="{{ route('superadmin.accounts.update', $account) }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-header">
            <h2 class="font-semibold text-slate-900">Informasi akun</h2>
            @if($account->id === auth()->id())
                <span class="badge bg-indigo-50 text-indigo-700 ring-indigo-200">Akun Anda</span>
            @endif
        </div>
        <div class="card-body space-y-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="username" class="label">Username <span class="text-rose-500">*</span></label>
                    <input id="username" name="username" type="text" value="{{ old('username', $account->username) }}" class="input" required autocomplete="off">
                </div>
                <div>
                    <label for="name" class="label">Nama lengkap <span class="text-rose-500">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $account->name) }}" class="input" required>
                </div>
            </div>

            <div>
                <label for="email" class="label">Email <span class="text-rose-500">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" class="input" required>
            </div>

            <div>
                <label for="role_id" class="label">Peran <span class="text-rose-500">*</span></label>
                <select id="role_id" name="role_id" class="input" required {{ $account->id === auth()->id() ? 'disabled' : '' }}>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" @selected(old('role_id', $account->role_id) == $role->id)>{{ \App\Enums\RoleNama::tryFrom($role->name)?->label() ?? $role->name }}</option>
                    @endforeach
                </select>
                @if($account->id === auth()->id())
                    <input type="hidden" name="role_id" value="{{ $account->role_id }}">
                    <p class="mt-1 text-xs text-slate-400">Anda tidak dapat mengubah peran akun sendiri.</p>
                @endif
            </div>

            <div class="rounded-xl border border-dashed border-slate-300 p-4">
                <p class="text-sm font-semibold text-slate-700">Ganti kata sandi (opsional)</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="label">Kata sandi baru</label>
                        <input id="password" name="password" type="password" class="input" minlength="8" autocomplete="new-password">
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="input" minlength="8" autocomplete="new-password">
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-400">Biarkan kosong bila tidak ingin mengganti kata sandi.</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active)) {{ $account->id === auth()->id() ? 'disabled' : '' }} class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                Akun aktif
            </label>
            @if($account->id === auth()->id())
                <input type="hidden" name="is_active" value="1">
            @endif
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
            <a href="{{ route('superadmin.accounts.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
