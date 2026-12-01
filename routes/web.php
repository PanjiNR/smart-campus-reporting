<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pelapor;
use App\Http\Controllers\PublicReportController;
use App\Http\Controllers\ReportPhotoController;
use App\Http\Controllers\Sarpras;
use App\Http\Controllers\Superadmin;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/laporan', [PublicReportController::class, 'index'])->name('reports.public.index');
Route::get('/laporan/{report}', [PublicReportController::class, 'show'])->name('reports.public.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/internal/cron/run', CronController::class)->name('internal.cron');

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/reports/{report}/photo', ReportPhotoController::class)->name('reports.photo');

    Route::middleware('role:pelapor')->prefix('pelapor')->name('pelapor.')->group(function () {
        Route::get('/dashboard', Pelapor\DashboardController::class)->name('dashboard');

        Route::get('/reports', [Pelapor\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/create', [Pelapor\ReportController::class, 'create'])->name('reports.create');
        Route::post('/reports', [Pelapor\ReportController::class, 'store'])->name('reports.store');
        Route::get('/reports/duplicate', [Pelapor\ReportController::class, 'duplicate'])->name('reports.duplicate');
        Route::get('/reports/{report}', [Pelapor\ReportController::class, 'show'])->name('reports.show');
        Route::post('/reports/{report}/support', [Pelapor\ReportController::class, 'support'])->name('reports.support');
        Route::post('/reports/{report}/subscribe', [Pelapor\ReportController::class, 'subscribe'])->name('reports.subscribe');
        Route::post('/reports/{report}/feedback', [Pelapor\ReportController::class, 'feedback'])->name('reports.feedback');
    });

    Route::middleware('role:sarpras')->prefix('sarpras')->name('sarpras.')->group(function () {
        Route::get('/dashboard', Sarpras\DashboardController::class)->name('dashboard');

        Route::get('/reports', [Sarpras\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [Sarpras\ReportController::class, 'show'])->name('reports.show');
        Route::patch('/reports/{report}/priority', [Sarpras\ReportController::class, 'updatePriority'])->name('reports.priority');
        Route::patch('/reports/{report}/status', [Sarpras\ReportController::class, 'updateStatus'])->name('reports.status');

        Route::get('/review', [Sarpras\ReviewController::class, 'index'])->name('review.index');
        Route::get('/review/{report}', [Sarpras\ReviewController::class, 'show'])->name('review.show');
        Route::post('/review/{report}/decide', [Sarpras\ReviewController::class, 'decide'])->name('review.decide');
    });

    Route::middleware('role:superadmin')->prefix('superadmin')->name('superadmin.')->group(function () {
        Route::get('/dashboard', Superadmin\DashboardController::class)->name('dashboard');

        Route::get('/accounts', [Superadmin\AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [Superadmin\AccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [Superadmin\AccountController::class, 'store'])->name('accounts.store');
        Route::get('/accounts/{account}/edit', [Superadmin\AccountController::class, 'edit'])->name('accounts.edit');
        Route::put('/accounts/{account}', [Superadmin\AccountController::class, 'update'])->name('accounts.update');
        Route::patch('/accounts/{account}/toggle', [Superadmin\AccountController::class, 'toggle'])->name('accounts.toggle');

        Route::get('/master', [Superadmin\MasterDataController::class, 'index'])->name('master.index');
        Route::post('/master/categories', [Superadmin\MasterDataController::class, 'storeCategory'])->name('master.categories.store');
        Route::put('/master/categories/{category}', [Superadmin\MasterDataController::class, 'updateCategory'])->name('master.categories.update');
        Route::delete('/master/categories/{category}', [Superadmin\MasterDataController::class, 'destroyCategory'])->name('master.categories.destroy');
        Route::post('/master/locations', [Superadmin\MasterDataController::class, 'storeLocation'])->name('master.locations.store');
        Route::put('/master/locations/{location}', [Superadmin\MasterDataController::class, 'updateLocation'])->name('master.locations.update');
        Route::delete('/master/locations/{location}', [Superadmin\MasterDataController::class, 'destroyLocation'])->name('master.locations.destroy');
        Route::post('/master/facilities', [Superadmin\MasterDataController::class, 'storeFacility'])->name('master.facilities.store');
        Route::put('/master/facilities/{facility}', [Superadmin\MasterDataController::class, 'updateFacility'])->name('master.facilities.update');
        Route::delete('/master/facilities/{facility}', [Superadmin\MasterDataController::class, 'destroyFacility'])->name('master.facilities.destroy');

        Route::get('/duplicate-checks', [Superadmin\DuplicateCheckController::class, 'index'])->name('duplicate-checks.index');
    });
});
