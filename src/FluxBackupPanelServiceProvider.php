<?php

namespace Afzalursyaref\FluxBackupPanel;

use Afzalursyaref\FluxBackupPanel\Livewire\BackupPanel;
use Afzalursyaref\FluxBackupPanel\Support\BackupSchedule;
use Afzalursyaref\FluxBackupPanel\Support\FailureRecorder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;
use Spatie\Backup\Events\CleanupHasFailed;

class FluxBackupPanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/flux-backup-panel.php', 'flux-backup-panel');

        $this->app->singleton(BackupState::class);
        $this->app->singleton(BackupManager::class);
        $this->app->singleton(FailureRecorder::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'flux-backup-panel');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'flux-backup-panel');

        Event::listen([BackupHasFailed::class, CleanupHasFailed::class], [FailureRecorder::class, 'record']);
        Event::listen(BackupWasSuccessful::class, [FailureRecorder::class, 'recordSuccess']);

        Livewire::component('flux-backup-panel', BackupPanel::class);

        if (config('flux-backup-panel.route.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        // Same default as Pulse and Horizon: open locally, closed elsewhere
        // until the app maps the abilities in config or defines this gate.
        if (! Gate::has('viewBackupPanel')) {
            Gate::define('viewBackupPanel', fn ($user = null): bool => $this->app->environment('local'));
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            BackupSchedule::register($schedule);
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/flux-backup-panel.php' => config_path('flux-backup-panel.php'),
            ], 'flux-backup-panel-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/flux-backup-panel'),
            ], 'flux-backup-panel-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/flux-backup-panel'),
            ], 'flux-backup-panel-translations');
        }
    }
}
