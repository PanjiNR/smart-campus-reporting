<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;

class PelaporDashboardController extends Controller
{
    public function index()
    {
        $userId = auth()->id();

        // Hitung statistik laporan milik pelapor
        $stats = [
            'total'    => Report::where('user_id', $userId)->count(),
            'pending'  => Report::where('user_id', $userId)->where('status', 'pending')->count(),
            'diproses' => Report::where('user_id', $userId)->where('status', 'diproses')->count(),
            'selesai'  => Report::where('user_id', $userId)->whereIn('status', ['selesai', 'closed'])->count(),
        ];

        // Ambil 5 laporan terbaru beserta relasi fasilitas & lokasi
        $recentReports = Report::with(['facility.location', 'feedback'])
            ->where('user_id', $userId)
            ->latest()
            ->take(5)
            ->get();

        return view('pelapor.dashboard', compact('stats', 'recentReports'));
    }
}
