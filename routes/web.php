<?php

use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\CriterionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EvaluatorController;
use App\Http\Controllers\Admin\QrCodePrintController;
use App\Http\Controllers\Admin\RankingController;
use App\Http\Controllers\Admin\ScoreReportController;
use App\Http\Controllers\Admin\SymposiumController;
use App\Http\Controllers\Admin\SymposiumEvaluatorController;
use App\Http\Controllers\Admin\WorkController;
use App\Http\Controllers\Admin\WorkQrCodeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Evaluator\EvaluationController;
use App\Http\Controllers\Evaluator\WorkController as EvaluatorWorkController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonationController;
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
        Route::get('/simposios/{symposium}/trabalhos', [WorkController::class, 'index'])->name('symposia.works.index');
        Route::get('/simposios/{symposium}/trabalhos/novo', [WorkController::class, 'create'])->name('symposia.works.create');
        Route::get('/simposios/{symposium}/trabalhos/{work}', [WorkController::class, 'show'])->scopeBindings()->name('symposia.works.show');
        Route::get('/simposios/{symposium}/trabalhos/{work}/editar', [WorkController::class, 'edit'])->scopeBindings()->name('symposia.works.edit');
        Route::patch('/simposios/{symposium}/trabalhos/{work}/ausente', [WorkController::class, 'markAbsent'])->scopeBindings()->name('symposia.works.mark-absent');
        Route::patch('/simposios/{symposium}/trabalhos/{work}/reativar', [WorkController::class, 'reactivate'])->scopeBindings()->name('symposia.works.reactivate');
        Route::get('/simposios/{symposium}/trabalhos/{work}/qrcode', [WorkQrCodeController::class, 'show'])->scopeBindings()->name('symposia.works.qrcode');
        Route::get('/simposios/{symposium}/trabalhos/{work}/qrcode.svg', [WorkQrCodeController::class, 'download'])->scopeBindings()->name('symposia.works.qrcode.download');
        Route::get('/simposios/{symposium}/avaliadores', [SymposiumEvaluatorController::class, 'index'])->name('symposia.evaluators.index');
        Route::get('/simposios/{symposium}/distribuicao', [AssignmentController::class, 'index'])->name('symposia.assignments.index');
        Route::get('/simposios/{symposium}/qrcodes/imprimir', [QrCodePrintController::class, 'show'])->name('symposia.qrcodes.print');
        Route::get('/simposios/{symposium}/ranking', [RankingController::class, 'show'])->name('symposia.ranking');
        Route::get('/simposios/{symposium}/ranking/exportar', [RankingController::class, 'export'])->name('symposia.ranking.export');
        Route::get('/simposios/{symposium}/relatorio-notas', [ScoreReportController::class, 'show'])->name('symposia.score-report');
        Route::get('/avaliadores', [EvaluatorController::class, 'index'])->name('evaluators.index');
        Route::get('/avaliadores/novo', [EvaluatorController::class, 'create'])->name('evaluators.create');
        Route::get('/avaliadores/{evaluator}/editar', [EvaluatorController::class, 'edit'])->name('evaluators.edit');
        Route::post('/avaliadores/{evaluator}/impersonar', [ImpersonationController::class, 'start'])->name('evaluators.impersonate');
    });

Route::post('/impersonate/sair', [ImpersonationController::class, 'leave'])
    ->middleware('auth')
    ->name('impersonate.leave');

Route::get('/avaliar/{work:uuid}', [EvaluationController::class, 'show'])
    ->middleware(['auth', 'active', 'role:evaluator'])
    ->name('evaluation.show');

Route::post('/avaliar/{work:uuid}/auto-atribuir', [EvaluationController::class, 'selfAssign'])
    ->middleware(['auth', 'active', 'role:evaluator'])
    ->name('evaluation.self-assign');

Route::post('/avaliar/{work:uuid}/ausente', [EvaluationController::class, 'markAbsent'])
    ->middleware(['auth', 'active', 'role:evaluator'])
    ->name('evaluation.mark-absent');

Route::middleware(['auth', 'active', 'role:evaluator'])
    ->prefix('avaliador')
    ->name('evaluator.')
    ->group(function (): void {
        Route::get('/trabalhos', [EvaluatorWorkController::class, 'index'])->name('works.index');
    });
