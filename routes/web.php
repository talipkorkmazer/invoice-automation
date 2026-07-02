<?php

use App\Http\Controllers\DownloadController;
use App\Http\Controllers\OAuthController;
use App\Http\Middleware\EnsureTwoFactorConfirmed;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware(['auth', EnsureTwoFactorConfirmed::class])->group(function (): void {
    Route::get('/oauth/parasut/start', [OAuthController::class, 'parasutStart'])->name('oauth.parasut.start');
    Route::get('/oauth/parasut/callback', [OAuthController::class, 'parasutCallback'])->name('oauth.parasut.callback');
    Route::post('/oauth/parasut/disconnect', [OAuthController::class, 'parasutDisconnect'])->name('oauth.parasut.disconnect');
    Route::post('/oauth/parasut/test', [OAuthController::class, 'parasutTest'])->name('oauth.parasut.test');

    Route::get('/oauth/google/start', [OAuthController::class, 'googleStart'])->name('oauth.google.start');
    Route::get('/oauth/google/callback', [OAuthController::class, 'googleCallback'])->name('oauth.google.callback');
    Route::post('/oauth/google/disconnect', [OAuthController::class, 'googleDisconnect'])->name('oauth.google.disconnect');
    Route::post('/oauth/google/test-email', [OAuthController::class, 'googleTestEmail'])->name('oauth.google.test-email');

    Route::get('/admin/invoice-runs/{invoiceRun}/pdf', [DownloadController::class, 'invoicePdf'])->name('admin.invoice-runs.pdf');
    Route::get('/admin/backups/{backup}', [DownloadController::class, 'backup'])
        ->where('backup', '.*')
        ->name('admin.backups.download');
});
