<x-app-layout>
    <div class="py-8 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white p-6 sm:p-8 rounded-xl shadow-sm border border-gray-100">

            <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-6">
                <div>
                    <h1 class="text-xl font-bold text-gray-800">Buat Laporan Kerusakan Fasilitas</h1>
                    <p class="text-sm text-gray-500 mt-1">Lengkapi detail fasilitas yang rusak untuk segera ditindaklanjuti Unit Sarpras.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">
                    ← Kembali
                </a>
            </div>

            <form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <!-- Pilih Fasilitas & Lokasi -->
                <div>
                    <label for="facility_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Fasilitas & Lokasi Kampus <span class="text-red-500">*</span>
                    </label>
                    <select name="facility_id" id="facility_id" required
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">-- Pilih Fasilitas & Lokasi --</option>
                        @foreach($facilities as $facility)
                            <option value="{{ $facility->id }}" {{ old('facility_id') == $facility->id ? 'selected' : '' }}>
                                {{ $facility->location }} — {{ $facility->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('facility_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Deskripsi Kerusakan -->
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                        Deskripsi Kerusakan <span class="text-red-500">*</span>
                    </label>
                    <textarea name="description" id="description" rows="4" required
                        placeholder="Jelaskan kondisi kerusakan secara detail (misal: Proyektor menyala tapi tampilan buram dan berkedip)..."
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Unggah Foto Bukti -->
                <div>
                    <label for="photo" class="block text-sm font-medium text-gray-700 mb-1">
                        Foto Bukti Kerusakan (Opsional saat simulasi)
                    </label>
                    <input type="file" name="photo" id="photo" accept="image/*"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="text-xs text-gray-400 mt-1">Format: JPG, PNG, WEBP. Maksimal 2MB.</p>
                    @error('photo')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tombol Aksi -->
                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('dashboard') }}"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                        Kirim Laporan
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>