<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function create()
    {
        // Data placeholder daftar fasilitas & lokasi
        $facilities = collect([
            (object) ['id' => 1, 'name' => 'Proyektor Epson EB-X500', 'location' => 'Gedung A - Lab Komputer 1'],
            (object) ['id' => 2, 'name' => 'AC Daikin 2 PK', 'location' => 'Gedung B - Ruang Kuliah 204'],
            (object) ['id' => 3, 'name' => 'Kursi Kuliah Lipat', 'location' => 'Gedung C - Ruang 102'],
            (object) ['id' => 4, 'name' => 'Kran Wastafel', 'location' => 'Gedung A - Toilet Lantai 2'],
            (object) ['id' => 5, 'name' => 'Router Wi-Fi Kampus', 'location' => 'Perpustakaan Lantai 1'],
        ]);

        return view('pelapor.create-report', compact('facilities'));
    }

    public function store(Request $request)
    {
        // Validasi dasar (UC-02)
        $request->validate([
            'facility_id' => 'required',
            'description' => 'required|min:10',
            'photo'       => 'nullable|image|max:2048',
        ]);

        // Simulasi berhasil kirim tanpa database -> kembali ke dashboard dengan pesan sukses
        return redirect()->route('dashboard')
            ->with('success', 'Laporan kerusakan baru berhasil dikirim! (Simulasi Placeholder)');
    }
}