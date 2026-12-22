<?php

namespace Afzalursyaref\FluxBackupPanel\Tests;

use Afzalursyaref\FluxBackupPanel\FluxBackupPanelServiceProvider;
use Flux\FluxServiceProvider;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Backup\BackupServiceProvider;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(__DIR__.'/views');
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            FluxServiceProvider::class,
            BackupServiceProvider::class,
            FluxBackupPanelServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('app.timezone', 'UTC');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('flux-backup-panel.layout', 'layouts.app');

        $app['config']->set('filesystems.disks.backup', [
            'driver' => 'local',
            'root' => sys_get_temp_dir().'/flux-backup-panel-tests',
        ]);

        $app['config']->set('backup.backup.name', 'test-app');
        $app['config']->set('backup.backup.destination.disks', ['backup']);
        $app['config']->set('backup.monitor_backups', [[
            'name' => 'test-app',
            'disks' => ['backup'],
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => 5000,
            ],
        ]]);
    }

    /**
     * A user allowed (or not) to use the panel through the default gate.
     */
    protected function user(bool $allowed = true, string $name = 'Admin'): GenericUser
    {
        Gate::define('viewBackupPanel', fn ($user): bool => (bool) $user->allowed);

        return new GenericUser(['id' => $allowed ? 1 : 2, 'name' => $name, 'allowed' => $allowed]);
    }
}
