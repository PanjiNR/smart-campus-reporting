@extends('layouts.app')

@section('title', 'Buat Laporan')

@section('actions')
    <a href="{{ route('reports.public.index') }}" class="btn-secondary btn-sm">
        <x-icon name="list" class="h-4 w-4" /> Laporan Publik
    </a>
@endsection

@section('content')
<div class="mx-auto max-w-3xl">
    <form method="POST" action="{{ route('pelapor.reports.store') }}" enctype="multipart/form-data" class="card" id="report-form">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

        <div class="card-header">
            <h2 class="font-semibold text-slate-900">Formulir laporan</h2>
        </div>

        <div class="card-body space-y-5">
            <div>
                <label for="facility_id" class="label">Fasilitas <span class="text-rose-500">*</span></label>
                <select id="facility_id" name="facility_id" class="input @error('facility_id') !border-rose-400 @enderror" required>
                    <option value="">Pilih fasilitas</option>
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
            </div>

            <div>
                <label for="location_detail" class="label">Detail lokasi <span class="text-rose-500">*</span></label>
                <input id="location_detail" name="location_detail" type="text" maxlength="255"
                       value="{{ old('location_detail') }}"
                       class="input @error('location_detail') !border-rose-400 @enderror"
                       required>
                @error('location_detail')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="description" class="label">Deskripsi kerusakan <span class="text-rose-500">*</span></label>
                    <span class="mb-1.5 text-xs text-slate-400"><span id="desc-count">0</span>/1000</span>
                </div>
                <textarea id="description" name="description" rows="6" maxlength="1000" required
                          class="input @error('description') !border-rose-400 @enderror">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="photo" class="label">Foto bukti <span class="text-rose-500">*</span></label>
                <label for="photo" class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-7 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                    <x-icon name="photo" class="h-5 w-5 text-indigo-600" />
                    <span class="text-sm font-semibold text-slate-700">Pilih foto</span>
                    <span class="text-xs text-slate-400">JPG, PNG, atau WEBP. Maksimal {{ round(config('smart_campus.report.max_photo_kb') / 1024, 1) }} MB.</span>
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-preview required>
                </label>
                @error('photo')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                <img id="photo-preview" src="" alt="Pratinjau foto" class="mt-3 hidden max-h-64 w-full rounded-xl border border-slate-200 object-cover">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4">
            <a href="{{ route('pelapor.reports.index') }}" class="btn-ghost btn-sm">Batal</a>
            <button type="submit" id="submit-button" class="btn-primary">
                Kirim Laporan <x-icon name="arrow-right" class="h-4 w-4" />
            </button>
        </div>
    </form>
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
