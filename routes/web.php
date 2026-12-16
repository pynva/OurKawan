<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MyReportController;
use App\Http\Controllers\PublicMediaController;
use App\Http\Controllers\ReportController;

Route::redirect('/', '/laporan')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthController::class, 'createLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/daftar', [AuthController::class, 'createRegistration'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/media/{path}', [PublicMediaController::class, 'show'])->where('path', '.*')->name('media.show');
Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
Route::get('/laporan/buat', [ReportController::class, 'create'])->middleware('auth')->name('reports.create');
Route::post('/laporan', [ReportController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('reports.store');
Route::get('/laporan-saya', [MyReportController::class, 'index'])->middleware('auth')->name('reports.mine');
Route::get('/laporan/{report:report_number}', [ReportController::class, 'show'])->name('reports.show');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/laporan/{report}', [AdminReportController::class, 'show'])->name('reports.show');
    Route::put('/laporan/{report}', [AdminReportController::class, 'update'])->name('reports.update');
});
