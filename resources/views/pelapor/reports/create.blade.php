@extends('layouts.app')

@section('title', 'Buat Laporan')
@section('subtitle', 'Laporkan kerusakan fasilitas dengan foto bukti')

@section('actions')
    <a href="{{ route('pelapor.reports.index') }}" class="btn-secondary btn-sm">
        <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
    </a>
@endsection

@section('content')
<div class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
    <form method="POST" action="{{ route('pelapor.reports.store') }}" enctype="multipart/form-data" class="card" id="report-form">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

        <div class="card-header">
            <div>
                <h2 class="font-semibold text-slate-900">Formulir laporan kerusakan</h2>
                <p class="text-xs text-slate-500">Semua kolom wajib diisi kecuali disebutkan lain.</p>
            </div>
            <span class="badge bg-indigo-50 text-indigo-700 ring-indigo-200">Langkah 1 dari 2</span>
        </div>

        <div class="card-body space-y-6">
            <div>
                <label for="facility_id" class="label">Fasilitas yang rusak <span class="text-rose-500">*</span></label>
                <select id="facility_id" name="facility_id" class="input @error('facility_id') !border-rose-400 @enderror" required>
                    <option value="">Pilih kategori dan fasilitas…</option>
                    @foreach($grouped as $category => $items)
                        <optgroup label="{{ $category }}">
                            @foreach($items as $facility)
                                <option value="{{ $facility->id }}" @selected(old('facility_id') == $facility->id)>
                                    {{ $facility->name }} — {{ $facility->location?->name }} ({{ $facility->location?->building }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('facility_id')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-1.5 text-xs text-slate-400">Pilih fasilitas yang paling spesifik, bukan hanya nama gedung.</p>
            </div>

            <div>
                <label for="location_detail" class="label">Detail lokasi <span class="text-rose-500">*</span></label>
                <input id="location_detail" name="location_detail" type="text" maxlength="255"
                       value="{{ old('location_detail') }}"
                       class="input @error('location_detail') !border-rose-400 @enderror"
                       placeholder="Contoh: dekat meja dosen, sisi kanan ruangan" required>
                @error('location_detail')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="description" class="label">Deskripsi kerusakan <span class="text-rose-500">*</span></label>
                    <span class="mb-1.5 text-xs text-slate-400"><span id="desc-count">0</span>/1000</span>
                </div>
                <textarea id="description" name="description" rows="5" maxlength="1000" required
                          class="input @error('description') !border-rose-400 @enderror"
                          placeholder="Jelaskan gejala kerusakan secara spesifik: apa yang rusak, sejak kapan, dan dampaknya.">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-1.5 text-xs text-slate-400">Minimal 15 karakter. Deskripsi yang spesifik membantu AI dan Petugas Sarpras.</p>
            </div>

            <div>
                <label for="photo" class="label">Foto bukti <span class="text-rose-500">*</span></label>
                <label for="photo" class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-white text-indigo-600 shadow-sm">
                        <x-icon name="photo" class="h-5 w-5" />
                    </span>
                    <span class="text-sm font-semibold text-slate-700">Klik untuk memilih foto</span>
                    <span class="text-xs text-slate-400">JPG, PNG, atau WEBP. Maksimal {{ round(config('smart_campus.report.max_photo_kb') / 1024, 1) }} MB.</span>
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-preview required>
                </label>
                @error('photo')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                <img id="photo-preview" src="" alt="Pratinjau foto" class="mt-3 hidden max-h-64 w-full rounded-xl border border-slate-200 object-cover">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
            <p class="text-xs text-slate-400">Dengan mengirim, Anda menyatakan informasi ini benar.</p>
            <button type="submit" id="submit-button" class="btn-primary">
                Periksa &amp; Kirim Laporan <x-icon name="arrow-right" class="h-4 w-4" />
            </button>
        </div>
    </form>

    <aside class="space-y-5">
        <div class="card">
            <div class="card-body">
                <div class="flex items-center gap-2 text-indigo-600">
                    <x-icon name="sparkles" class="h-5 w-5" />
                    <h3 class="font-semibold">Bagaimana duplikat dicek?</h3>
                </div>
                <ol class="mt-4 space-y-3 text-sm text-slate-600">
                    @foreach([
                        'Sistem mencari laporan aktif pada fasilitas yang sama.',
                        'Foto identik dan pelapor yang sama dikenali tanpa AI.',
                        'Gemini menilai kemiripan deskripsi bila kandidat ada.',
                        'Bila mirip, Anda dapat memilih menjadi pendukung atau tetap mengirim.',
                    ] as $index => $step)
                        <li class="flex gap-3">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-indigo-50 text-xs font-bold text-indigo-600">{{ $index + 1 }}</span>
                            <span>{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <div class="card border-amber-200 bg-amber-50">
            <div class="card-body">
                <div class="flex items-center gap-2 text-amber-800">
                    <x-icon name="alert" class="h-5 w-5" />
                    <h3 class="font-semibold">Sebelum mengirim</h3>
                </div>
                <ul class="mt-3 list-inside list-disc space-y-1.5 text-sm text-amber-800/90">
                    <li>Pastikan fasilitas dan lokasi sudah benar.</li>
                    <li>Gunakan foto asli, bukan tangkapan layar.</li>
                    <li>Satu laporan untuk satu jenis kerusakan.</li>
                    <li>Batas {{ config('smart_campus.report.rate_limit_per_hour') }} laporan per jam per akun.</li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-body text-sm text-slate-600">
                <h3 class="font-semibold text-slate-900">AI gagal?</h3>
                <p class="mt-2 leading-relaxed">
                    Laporan tetap diterima dengan status <span class="font-semibold">Cek AI Gagal</span> (fail-open).
                    Petugas Sarpras tetap dapat memprosesnya, dan sistem akan mencoba pemeriksaan ulang secara terjadwal.
                </p>
            </div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const description = document.getElementById('description');
        const counter = document.getElementById('desc-count');
        const updateCounter = () => { if (counter) counter.textContent = description?.value.length ?? 0; };
        description?.addEventListener('input', updateCounter);
        updateCounter();

        const form = document.getElementById('report-form');
        const submit = document.getElementById('submit-button');
        form?.addEventListener('submit', () => {
            if (submit) {
                submit.disabled = true;
                submit.innerHTML = 'Memeriksa laporan…';
            }
        });
    });
</script>
@endpush
