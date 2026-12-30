<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\SurveyFillController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPortalController::class, 'index'])->name('home');
Route::post('/resolve-code', [PublicPortalController::class, 'resolveShortCode'])
    ->middleware(['throttle:20,1'])
    ->name('portal.resolve_code');

Route::get('/api/regions', [SurveyFillController::class, 'regions'])->name('api.regions');

Route::middleware(['throttle:10,1'])->group(function () {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

// Rute Ekspor & Pelaporan Multi-Format (Wajib Login Admin/Operator)
Route::middleware(['auth'])->prefix('admin/exports/{survey}')->group(function () {
    Route::get('/print-statistics', [ReportExportController::class, 'printStatistics'])->name('export.print_statistics');
    Route::get('/preview-pdf', [ReportExportController::class, 'previewPdf'])->name('export.preview_pdf');
    Route::get('/pdf', [ReportExportController::class, 'downloadPdf'])->name('export.pdf');
    Route::get('/excel', [ReportExportController::class, 'downloadExcel'])->name('export.excel');
    Route::get('/csv', [ReportExportController::class, 'downloadCsv'])->name('export.csv');
    Route::get('/html', [ReportExportController::class, 'downloadHtml'])->name('export.html');
    Route::get('/spss', [ReportExportController::class, 'downloadSpss'])->name('export.spss');
});

// Rute Short URL Langsung di Domain Utama (contoh: /s-x7k9p, /m-p4r2w, /a-q8n5z)
Route::get('/{shortCode}', [SurveyFillController::class, 'show'])
    ->where('shortCode', '[a-zA-Z0-9]+\-[a-zA-Z0-9]+')
    ->name('survey.fill');

Route::post('/{shortCode}', [SurveyFillController::class, 'submit'])
    ->where('shortCode', '[a-zA-Z0-9]+\-[a-zA-Z0-9]+')
    ->middleware(['throttle:15,1'])
    ->name('survey.submit');

Route::get('/{shortCode}/selesai', [SurveyFillController::class, 'thankyou'])
    ->where('shortCode', '[a-zA-Z0-9]+\-[a-zA-Z0-9]+')
    ->name('survey.thankyou');
Route::middleware(['auth'])->prefix('admin/exports/{survey}')->group(function () {
    Route::get('/print-statistics', [ReportExportController::class, 'printStatistics'])->name('export.print_statistics');
    Route::get('/print-crosstab', [ReportExportController::class, 'printCrosstab'])->name('export.print_crosstab');
    Route::get('/preview-pdf', [ReportExportController::class, 'previewPdf'])->name('export.preview_pdf');
    Route::get('/pdf', [ReportExportController::class, 'downloadPdf'])->name('export.pdf');
    Route::get('/excel', [ReportExportController::class, 'downloadExcel'])->name('export.excel');
    Route::get('/csv', [ReportExportController::class, 'downloadCsv'])->name('export.csv');
    Route::get('/html', [ReportExportController::class, 'downloadHtml'])->name('export.html');
    Route::get('/spss', [ReportExportController::class, 'downloadSpss'])->name('export.spss');
});
