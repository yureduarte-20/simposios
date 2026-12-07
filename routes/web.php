<?php

use App\Http\Controllers\Admin\CriterionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SymposiumController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Evaluator\WorkController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])
    ->middleware('guest')
    ->name('login');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/simposios', [SymposiumController::class, 'index'])->name('symposia.index');
        Route::get('/simposios/novo', [SymposiumController::class, 'create'])->name('symposia.create');
        Route::get('/simposios/{symposium}', [SymposiumController::class, 'show'])->name('symposia.show');
        Route::get('/simposios/{symposium}/editar', [SymposiumController::class, 'edit'])->name('symposia.edit');
        Route::get('/simposios/{symposium}/criterios', [CriterionController::class, 'index'])->name('symposia.criteria.index');
    });

Route::middleware(['auth', 'active', 'role:evaluator'])
    ->prefix('avaliador')
    ->name('evaluator.')
    ->group(function (): void {
        Route::get('/trabalhos', [WorkController::class, 'index'])->name('works.index');
    });
