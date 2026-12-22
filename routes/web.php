<?php

use Afzalursyaref\FluxBackupPanel\FluxBackupPanel;
use Afzalursyaref\FluxBackupPanel\Http\Controllers\DownloadBackupController;
use Afzalursyaref\FluxBackupPanel\Livewire\BackupPanel;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => config('flux-backup-panel.route.prefix', 'backup-panel'),
    'as' => config('flux-backup-panel.route.name', 'flux-backup-panel.'),
    'middleware' => config('flux-backup-panel.route.middleware', ['web', 'auth']),
    'domain' => config('flux-backup-panel.route.domain'),
], function (): void {
    // Checked here as well as in mount(): a lazy page renders its placeholder
    // before mount() runs.
    Route::livewire('/', BackupPanel::class)
        ->middleware('can:'.FluxBackupPanel::ability('view'))
        ->name('index');
    Route::get('/download', DownloadBackupController::class)->name('download');
});
