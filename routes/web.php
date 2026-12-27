<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CpmController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DependencyController;
use App\Http\Controllers\GanttController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ResourceController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Proyek
    Route::resource('projects', ProjectController::class);

    // Aktivitas (nested di bawah proyek)
    Route::scopeBindings()->group(function () {
        Route::resource('projects.activities', ActivityController::class)
            ->except(['index', 'show'])
            ->names([
                'create' => 'projects.activities.create',
                'store' => 'projects.activities.store',
                'edit' => 'projects.activities.edit',
                'update' => 'projects.activities.update',
                'destroy' => 'projects.activities.destroy',
            ]);
    });

    // Dependensi aktivitas
    Route::post('projects/{project}/dependencies', [DependencyController::class, 'store'])
        ->name('projects.dependencies.store');
    Route::delete('projects/{project}/dependencies/{dependency}', [DependencyController::class, 'destroy'])
        ->name('projects.dependencies.destroy');

    // Visualisasi dan analisis
    Route::get('projects/{project}/gantt', [GanttController::class, 'show'])->name('projects.gantt');
    Route::get('projects/{project}/cpm', [CpmController::class, 'show'])->name('projects.cpm');
    Route::get('projects/{project}/network', [NetworkController::class, 'show'])->name('projects.network');

    // Sumber daya
    Route::resource('resources', ResourceController::class)->except(['show']);
});
