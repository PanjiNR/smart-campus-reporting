@extends('layouts.app')

@section('title', 'Tambah Akun')
@section('subtitle', 'Buat akun baru untuk Pelapor, Sarpras, atau Superadmin')

@section('actions')
    <a href="{{ route('superadmin.accounts.index') }}" class="btn-secondary btn-sm">
        <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
    </a>
@endsection

@section('content')
<div class="mx-auto max-w-2xl">
    <form method="POST" action="{{ route('superadmin.accounts.store') }}" class="card">
        @csrf
        <div class="card-header">
            <h2 class="font-semibold text-slate-900">Informasi akun</h2>
        </div>
        <div class="card-body space-y-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="username" class="label">Username <span class="text-rose-500">*</span></label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" class="input" required placeholder="mis. pelapor3" autocomplete="off">
                    <p class="mt-1 text-xs text-slate-400">Huruf, angka, garis bawah, atau tanda hubung.</p>
                </div>
                <div>
                    <label for="name" class="label">Nama lengkap <span class="text-rose-500">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" class="input" required placeholder="mis. Siti Mahasiswa">
                </div>
            </div>

            <div>
                <label for="email" class="label">Email <span class="text-rose-500">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" required placeholder="nama@kampus.ac.id">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="role_id" class="label">Peran <span class="text-rose-500">*</span></label>
                    <select id="role_id" name="role_id" class="input" required>
                        <option value="">Pilih peran…</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ \App\Enums\RoleNama::tryFrom($role->name)?->label() ?? $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="password" class="label">Kata sandi <span class="text-rose-500">*</span></label>
                    <input id="password" name="password" type="password" class="input" required minlength="8" autocomplete="new-password">
                    <p class="mt-1 text-xs text-slate-400">Minimal 8 karakter.</p>
                </div>
            </div>

            <div>
                <label for="password_confirmation" class="label">Ulangi kata sandi <span class="text-rose-500">*</span></label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input" required minlength="8" autocomplete="new-password">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                Akun langsung aktif
            </label>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
            <a href="{{ route('superadmin.accounts.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Akun</button>
        </div>
    </form>
</div>
@endsection
