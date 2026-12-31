<?php

use App\Http\Controllers\AttachmentDownloadController;
use App\Http\Controllers\DuesArrearsExportController;
use App\Http\Controllers\FinancialReportExportController;
use App\Http\Controllers\FinancialReportPrintController;
use App\Http\Controllers\MemberAuthController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublishedSummaryController;
use App\Http\Controllers\ReceiptDownloadController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::redirect('/login', '/member/login')->name('login');
Route::get('/member/login', [MemberAuthController::class, 'create'])->name('member.login');
Route::post('/member/login', [MemberAuthController::class, 'store'])->middleware('throttle:5,1')->name('member.login.store');
Route::get('/member/forgot-password', [MemberAuthController::class, 'forgot'])->name('member.password.request');
Route::post('/member/forgot-password', [MemberAuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('member.password.email');
Route::get('/member/reset-password/{token}', [MemberAuthController::class, 'resetForm'])->name('member.password.reset');
Route::post('/member/reset-password', [MemberAuthController::class, 'reset'])->middleware('throttle:5,1')->name('member.password.update');
Route::post('/member/logout', [MemberAuthController::class, 'destroy'])->middleware('auth')->name('member.logout');
Route::get('/portal/password', fn () => view('portal.password'))->middleware('auth')->name('portal.password.edit');
Route::put('/portal/password', [MemberAuthController::class, 'updatePassword'])->middleware('auth')->name('portal.password.update');
Route::get('/portal/summaries', PublishedSummaryController::class)->middleware('auth')->name('portal.summaries');
Route::get('/receipts/{receipt}', ReceiptDownloadController::class)->middleware('auth')->name('receipts.show');
Route::get('/receipts/{receipt}/share', ReceiptDownloadController::class)->middleware('signed')->name('receipts.shared');
Route::get('/portal', PortalController::class)->middleware('auth')->name('portal.dashboard');
Route::get('/reports/financial.csv', FinancialReportExportController::class)
    ->middleware(['auth', 'can:reports.view'])
    ->name('reports.financial.export');
Route::get('/reports/arrears.csv', DuesArrearsExportController::class)
    ->middleware(['auth', 'can:reports.view'])
    ->name('reports.arrears.export');
Route::get('/reports/financial/print', FinancialReportPrintController::class)
    ->middleware(['auth', 'can:reports.view'])
    ->name('reports.financial.print');
Route::get('/attachments/{attachment}/download', AttachmentDownloadController::class)
    ->middleware('auth')
    ->name('attachments.download');
