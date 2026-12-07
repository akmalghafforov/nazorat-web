<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\OversightController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportReviewController;
use App\Http\Controllers\SubstanceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::post('/locale/{locale}', [ProfileController::class, 'switchLocale'])->name('locale.switch');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::resource('institutions', InstitutionController::class);
    Route::resource('substances', SubstanceController::class)->except('show');
    Route::resource('users', UserController::class)->except(['show', 'destroy']);

    Route::resource('reports', ReportController::class)->except('update');
    Route::get('/reports/{report}/print', [ReportController::class, 'print'])->name('reports.print');
    Route::get('/reports/{report}/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/reports/{report}/xlsx', [ReportController::class, 'xlsx'])->name('reports.xlsx');
    Route::post('/reports/{report}/accept', [ReportReviewController::class, 'accept'])->name('reports.accept');
    Route::post('/reports/{report}/return', [ReportReviewController::class, 'return'])->name('reports.return');
    Route::post('/reports/{report}/reopen', [ReportReviewController::class, 'reopen'])->name('reports.reopen');

    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
    Route::get('/journal/create', [JournalController::class, 'create'])->name('journal.create');
    Route::post('/journal', [JournalController::class, 'store'])->name('journal.store');
    Route::post('/journal/{operation}/cancel', [JournalController::class, 'cancel'])->name('journal.cancel');
    Route::get('/journal/{operation}/attachment', [JournalController::class, 'attachment'])->name('journal.attachment');
    Route::get('/stock', [JournalController::class, 'stock'])->name('stock');
    Route::post('/reports/{report}/fill-from-journal', [ReportController::class, 'fillFromJournal'])->name('reports.fill');

    Route::get('/tracker', [OversightController::class, 'tracker'])->name('tracker');
    Route::get('/summary', [OversightController::class, 'summary'])->name('summary');

    Route::get('/audit', AuditController::class)->name('audit');
    Route::get('/help', HelpController::class)->name('help');
});
