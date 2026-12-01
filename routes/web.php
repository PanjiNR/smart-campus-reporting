<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PelaporDashboardController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [PelaporDashboardController::class, 'index'])->name('dashboard');

Route::get('/laporan/buat', [ReportController::class, 'create'])->name('reports.create');
Route::post('/laporan/simpan', [ReportController::class, 'store'])->name('reports.store');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
