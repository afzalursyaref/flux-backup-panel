# Flux Backup Panel

A backup panel for Laravel apps that use [spatie/laravel-backup](https://github.com/spatie/laravel-backup), built with Livewire 4 and the **free** edition of [Flux UI](https://fluxui.dev).

- Run full, database-only or files-only backups from the browser. They run as queued jobs, so the page never blocks.
- See every destination's health, the stored files, and download or delete them.
- Only one backup runs at a time (spatie shares one temporary folder between runs).
- Failed backups show spatie's error message instead of "finished".
- Optional scheduled backups that show up in the panel as running.
- English and Indonesian translations.

## Requirements

PHP 8.3+, Laravel 12 or 13, Livewire 4, Flux 2.13+ (free), spatie/laravel-backup 10.

## Installation

```bash
composer require afzalursyaref/flux-backup-panel
php artisan vendor:publish --tag=flux-backup-panel-config
```

Make sure spatie/laravel-backup is configured (`config/backup.php`), then:

1. **Tailwind**: let Tailwind scan the package views. In `resources/css/app.css`:

   ```css
   @source '../../vendor/afzalursyaref/flux-backup-panel/resources/views';
   ```

2. **Toasts**: add `<flux:toast />` to your layout if it is not there yet. Toasts need Flux 2.15+ (free) or Flux Pro. The panel also shows the running and failed states on the page, so it still works without them.

3. **Layout**: set `layout` in `config/flux-backup-panel.php` to your app layout, for example `layouts.app`. Null uses Livewire's default layout. If your layout only outputs `{{ $slot }}` and each page adds its own `<flux:main container>` or padding, set `container` to `true` so the panel gets a centred container with padding.

4. **Queue**: run a worker. Backups can take a while, so give them a connection whose `retry_after` is longer than `timeouts.backup` (1800 seconds by default):

   ```php
   // config/queue.php
   'database-backup' => [
       'driver' => 'database',
       'table' => 'jobs',
       'queue' => 'backup',
       'retry_after' => 1900,
   ],
   ```

   ```env
   BACKUP_PANEL_QUEUE_CONNECTION=database-backup
   BACKUP_PANEL_QUEUE=backup
   ```

   ```bash
   php artisan queue:work database-backup --queue=backup --timeout=1800
   ```

   With Redis or Horizon, add a separate connection with a long `retry_after`, and a Horizon supervisor that watches its queue (Horizon only runs the queues you list):

   ```php
   // config/queue.php
   'redis-backup' => [
       'driver' => 'redis',
       'connection' => 'default',
       'queue' => 'backup',
       'retry_after' => 1900,
   ],

   // config/horizon.php, in each environment
   'supervisor-backup' => [
       'connection' => 'redis-backup',
       'queue' => ['backup'],
       'maxProcesses' => 1,
       'timeout' => 1800,
   ],
   ```

   The worker also needs the database dump program (`mysqldump`, `pg_dump`, ...) on its `PATH`, or `dump.dump_binary_path` set for the connection in `config/database.php`. The panel shows the dump error when it is missing.

   Do not use the `sync` connection: the backup would run inside the web request and could hit the request time limit. The cache store in `cache.store` must support atomic locks (redis, database, file, memcached, dynamodb and array all do) and be shared by every web server and worker.

The panel is now at `/backup-panel`.

## Authorization

Each action checks a Gate ability from `config/flux-backup-panel.php`:

```php
'abilities' => [
    'view' => 'viewBackupPanel',
    'download' => 'viewBackupPanel',
    'create' => 'viewBackupPanel',
    'delete' => 'viewBackupPanel',
    'cleanup' => 'viewBackupPanel',
],
```

Out of the box `viewBackupPanel` only allows access in the `local` environment, like Pulse and Horizon. Define the gate yourself:

```php
Gate::define('viewBackupPanel', fn (User $user) => $user->isAdmin());
```

`download` gives access to full database dumps, so give it only to users who may read all your data. When it is missing from a published config it falls back to `view`.

Or map each action to your own abilities, for example spatie/laravel-permission permissions:

```php
'abilities' => [
    'view' => '[Backup].read',
    'download' => '[Backup].download',
    'create' => '[Backup].create',
    'delete' => '[Backup].delete',
    'cleanup' => '[Backup].cleanup',
],
```

## Routes

Change `route.prefix`, `route.name` and `route.middleware` in the config. To place the panel inside your own route group, set `route.enabled` to `false` and register the routes yourself, keeping the route names the panel links to:

```php
use Afzalursyaref\FluxBackupPanel\Http\Controllers\DownloadBackupController;
use Afzalursyaref\FluxBackupPanel\Livewire\BackupPanel;

Route::middleware(['auth', 'can:viewBackupPanel'])->prefix('admin/backup')->name('flux-backup-panel.')->group(function () {
    Route::livewire('/', BackupPanel::class)->name('index');
    Route::get('/download', DownloadBackupController::class)->name('download');
});
```

You can also embed the panel in any page with `<livewire:flux-backup-panel />`.

## Scheduled backups

Turn on with `BACKUP_PANEL_SCHEDULE=true`. By default this runs a database backup every day at 02:00, a full backup on Sundays at 02:30 and a cleanup every day at 03:00. Set a time to `null` to skip that task. Scheduled runs go through the same queued jobs, so their files get the same `db-` / `full-` prefixes and the panel shows them as running.

Only one backup runs at a time. If a backup is still queued or running when another one is due, the later one is skipped rather than run in parallel. When the daily database backup and the weekly full backup are set to the same time, only the full backup runs on that day.

If a destination fails while others succeed (spatie's `continue_on_failure`), the panel shows the run as finished with a warning naming the failed destination.

## Customizing

```bash
php artisan vendor:publish --tag=flux-backup-panel-views
php artisan vendor:publish --tag=flux-backup-panel-translations
```

## Testing

```bash
composer test
```

## License

MIT
