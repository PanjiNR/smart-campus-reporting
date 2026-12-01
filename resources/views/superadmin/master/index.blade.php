@extends('layouts.app')

@section('title', 'Master Data')
@section('subtitle', 'Kategori, lokasi, dan fasilitas kampus')

@section('content')
<div class="space-y-6">
    <div class="alert alert-info">
        <x-icon name="info" class="h-5 w-5 shrink-0" />
        <p>Data master dipakai saat pelapor memilih fasilitas. Nonaktifkan fasilitas yang sudah tidak dipakai agar riwayat laporan tetap utuh.</p>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="font-semibold text-slate-900">Kategori fasilitas</h2>
                    <p class="text-xs text-slate-500">{{ $categories->count() }} kategori</p>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('superadmin.master.categories.store') }}" class="flex gap-2">
                    @csrf
                    <input name="name" type="text" class="input" placeholder="Nama kategori baru" required>
                    <button type="submit" class="btn-primary shrink-0">Tambah</button>
                </form>

                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach($categories as $category)
                        <li class="py-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-slate-800">{{ $category->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $category->facilities_count }} fasilitas</p>
                                </div>
                                <div class="flex items-center gap-1">
                                    <details class="relative">
                                        <summary class="btn-ghost btn-sm cursor-pointer list-none">Edit</summary>
                                        <form method="POST" action="{{ route('superadmin.master.categories.update', $category) }}" class="absolute right-0 z-10 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                                            @csrf
                                            @method('PUT')
                                            <label class="label" for="cat-{{ $category->id }}">Nama kategori</label>
                                            <input id="cat-{{ $category->id }}" name="name" type="text" value="{{ $category->name }}" class="input" required>
                                            <button type="submit" class="btn-primary btn-sm mt-2 w-full">Simpan</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('superadmin.master.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori {{ $category->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm !text-rose-600">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="font-semibold text-slate-900">Lokasi</h2>
                    <p class="text-xs text-slate-500">{{ $locations->count() }} lokasi</p>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('superadmin.master.locations.store') }}" class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">
                    @csrf
                    <input name="name" type="text" class="input" placeholder="Nama lokasi" required>
                    <input name="building" type="text" class="input" placeholder="Gedung" required>
                    <button type="submit" class="btn-primary">Tambah</button>
                </form>

                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach($locations as $location)
                        <li class="py-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-slate-800">{{ $location->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $location->building }} &middot; {{ $location->facilities_count }} fasilitas</p>
                                </div>
                                <div class="flex items-center gap-1">
                                    <details class="relative">
                                        <summary class="btn-ghost btn-sm cursor-pointer list-none">Edit</summary>
                                        <form method="POST" action="{{ route('superadmin.master.locations.update', $location) }}" class="absolute right-0 z-10 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                                            @csrf
                                            @method('PUT')
                                            <label class="label" for="loc-{{ $location->id }}">Nama lokasi</label>
                                            <input id="loc-{{ $location->id }}" name="name" type="text" value="{{ $location->name }}" class="input" required>
                                            <label class="label mt-2" for="building-{{ $location->id }}">Gedung</label>
                                            <input id="building-{{ $location->id }}" name="building" type="text" value="{{ $location->building }}" class="input" required>
                                            <button type="submit" class="btn-primary btn-sm mt-2 w-full">Simpan</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('superadmin.master.locations.destroy', $location) }}" onsubmit="return confirm('Hapus lokasi {{ $location->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm !text-rose-600">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="font-semibold text-slate-900">Fasilitas</h2>
                <p class="text-xs text-slate-500">{{ $facilities->total() }} fasilitas terdaftar</p>
            </div>
        </div>

        <div class="card-body border-b border-slate-100">
            <form method="POST" action="{{ route('superadmin.master.facilities.store') }}" class="grid gap-2 md:grid-cols-2 xl:grid-cols-5">
                @csrf
                <select name="category_id" class="input" required>
                    <option value="">Kategori…</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <select name="location_id" class="input" required>
                    <option value="">Lokasi…</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}">{{ $location->name }}</option>
                    @endforeach
                </select>
                <input name="name" type="text" class="input" placeholder="Nama fasilitas" required>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Aktif
                </label>
                <button type="submit" class="btn-primary">Tambah Fasilitas</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Fasilitas</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($facilities as $facility)
                        <tr class="hover:bg-slate-50">
                            <td class="font-semibold text-slate-800">{{ $facility->name }}</td>
                            <td class="text-sm text-slate-600">{{ $facility->category?->name }}</td>
                            <td class="text-sm text-slate-600">{{ $facility->location?->name }} <span class="text-xs text-slate-400">({{ $facility->location?->building }})</span></td>
                            <td>
                                @if($facility->is_active)
                                    <span class="badge bg-emerald-100 text-emerald-700 ring-emerald-200">Aktif</span>
                                @else
                                    <span class="badge bg-slate-100 text-slate-600 ring-slate-200">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <details class="relative">
                                        <summary class="btn-ghost btn-sm cursor-pointer list-none">Edit</summary>
                                        <form method="POST" action="{{ route('superadmin.master.facilities.update', $facility) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-3 text-left shadow-xl">
                                            @csrf
                                            @method('PUT')
                                            <label class="label" for="fac-cat-{{ $facility->id }}">Kategori</label>
                                            <select id="fac-cat-{{ $facility->id }}" name="category_id" class="input" required>
                                                @foreach($categories as $category)
                                                    <option value="{{ $category->id }}" @selected($facility->category_id === $category->id)>{{ $category->name }}</option>
                                                @endforeach
                                            </select>
                                            <label class="label mt-2" for="fac-loc-{{ $facility->id }}">Lokasi</label>
                                            <select id="fac-loc-{{ $facility->id }}" name="location_id" class="input" required>
                                                @foreach($locations as $location)
                                                    <option value="{{ $location->id }}" @selected($facility->location_id === $location->id)>{{ $location->name }}</option>
                                                @endforeach
                                            </select>
                                            <label class="label mt-2" for="fac-name-{{ $facility->id }}">Nama fasilitas</label>
                                            <input id="fac-name-{{ $facility->id }}" name="name" type="text" value="{{ $facility->name }}" class="input" required>
                                            <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                                                <input type="checkbox" name="is_active" value="1" @checked($facility->is_active) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                Aktif
                                            </label>
                                            <button type="submit" class="btn-primary btn-sm mt-2 w-full">Simpan</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('superadmin.master.facilities.destroy', $facility) }}" onsubmit="return confirm('Hapus fasilitas {{ $facility->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm !text-rose-600">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 px-5 py-4">{{ $facilities->links() }}</div>
    </div>
</div>
@endsection
