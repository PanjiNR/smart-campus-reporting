<x-app-layout>
    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Header & Tombol Buat Laporan -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    Halo, Test 👋
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    Pantau status perbaikan fasilitas Kampus UPI di Cibiru atau buat laporan kerusakan baru.
                </p>
            </div>
            <a href="{{ route('reports.create') }}" class="inline-flex items-center justify-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                + Buat Laporan Baru
            </a>
        </div>

        <!-- 4 Kartu Ringkasan Statistik -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                <p class="text-xs font-medium text-gray-500 uppercase">Total Laporan</p>
                <p class="text-3xl font-bold text-gray-800 mt-2">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                <p class="text-xs font-medium text-amber-600 uppercase">Menunggu (Pending)</p>
                <p class="text-3xl font-bold text-amber-600 mt-2">{{ $stats['pending'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                <p class="text-xs font-medium text-blue-600 uppercase">Sedang Diproses</p>
                <p class="text-3xl font-bold text-blue-600 mt-2">{{ $stats['diproses'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                <p class="text-xs font-medium text-emerald-600 uppercase">Selesai / Closed</p>
                <p class="text-3xl font-bold text-emerald-600 mt-2">{{ $stats['selesai'] }}</p>
            </div>
        </div>

        <!-- Tabel Riwayat Laporan Terbaru -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-800">Laporan Terbaru Anda</h2>
                <a href="#" class="text-sm font-medium text-blue-600 hover:underline">Lihat Semua →</a>
            </div>

            @if($recentReports->isEmpty())
                <div class="p-10 text-center text-gray-500">
                    <p class="text-sm">Anda belum memiliki laporan kerusakan fasilitas.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-100">
                                <th class="px-6 py-3 font-medium">Kode Tiket</th>
                                <th class="px-6 py-3 font-medium">Fasilitas & Lokasi</th>
                                <th class="px-6 py-3 font-medium">Tanggal</th>
                                <th class="px-6 py-3 font-medium">Status</th>
                                <th class="px-6 py-3 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            @foreach($recentReports as $report)
                                @php
                                    $badgeColor = match($report->status) {
                                        'pending'  => 'bg-amber-100 text-amber-700',
                                        'diproses' => 'bg-blue-100 text-blue-700',
                                        'selesai'  => 'bg-emerald-100 text-emerald-700',
                                        'closed'   => 'bg-gray-100 text-gray-600',
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 font-mono font-semibold text-gray-800">
                                        {{ $report->ticket_code }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-800">{{ $report->facility->name }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ $report->facility->location->building_name }} - {{ $report->facility->location->room_name }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-500">
                                        {{ $report->created_at->format('d M Y') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full capitalize {{ $badgeColor }}">
                                            {{ $report->status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-2">
                                        @if($report->status === 'selesai' && !$report->feedback)
                                            <a href="#" class="text-xs font-semibold px-3 py-1.5 bg-emerald-600 text-white rounded-md hover:bg-emerald-700">
                                                Beri Feedback
                                            </a>
                                        @endif
                                        <a href="#" class="text-xs font-semibold text-blue-600 hover:underline">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>
</x-app-layout>