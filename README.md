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

The test suite runs on PHP 8.3 and 8.5, with Laravel 12 and 13.

## Contents

- [Installation](#installation)
- [Configuration](#configuration)
- [Authorization](#authorization)
- [Routes](#routes)
- [How it works](#how-it-works)
- [Scheduled backups](#scheduled-backups)
- [Migrating from an in-app panel](#migrating-from-an-in-app-panel)
- [Troubleshooting](#troubleshooting)
- [Customizing](#customizing)
- [Testing](#testing)

## Installation

```bash
composer require afzalursyaref/flux-backup-panel
php artisan vendor:publish --tag=flux-backup-panel-config
```

To install straight from the Git repository (for example before a release is on Packagist, or from a fork), add it to `composer.json` first:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/afzalursyaref/flux-backup-panel" }
],
```

```bash
composer require afzalursyaref/flux-backup-panel:dev-main
```

To work on the package next to an app, use a `path` repository instead (`"type": "path", "url": "../flux-backup-panel"`). Do not deploy an app whose `composer.json` points to a local path.

Make sure spatie/laravel-backup is configured (`config/backup.php`), then:

1. **Tailwind**: let Tailwind scan the package views. In `resources/css/app.css`:

   ```css
   @source '../../vendor/afzalursyaref/flux-backup-panel/resources/views';
   ```

2. **Toasts**: add `<flux:toast />` to your layout if it is not there yet. Toasts need Flux 2.15+ (free) or Flux Pro. The panel also shows the running and failed states on the page, so it still works without them.

3. **Layout**: set `layout` in `config/flux-backup-panel.php` to your app layout, for example `layouts.app`. Null uses Livewire's default layout. If your layout only outputs `{{ $slot }}` and each page adds its own `<flux:main container>`, set `container` to `'flux-main'` (full width, like `<flux:main>`) or `'flux-main-container'` (like `<flux:main container>`) so the panel sits next to your Flux sidebar. Set it to `true` for a plain centred container with padding.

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

## Configuration

All options live in `config/flux-backup-panel.php`:

| Key | Default | Description |
|---|---|---|
| `route.enabled` | `true` | Register the panel and download routes. Set to `false` to register them yourself (see [Routes](#routes)). |
| `route.prefix` | `backup-panel` | URL of the panel. |
| `route.name` | `flux-backup-panel.` | Route name prefix. The panel links to `{name}index` and `{name}download`. |
| `route.middleware` | `['web', 'auth']` | Middleware for both routes. The `view` ability is added to the panel route. |
| `route.domain` | `null` | Optional route domain. |
| `layout` | `null` | Blade layout of the full page. Null uses `livewire.component_layout`. |
| `container` | `false` | Page wrapper: `false` (none), `true` (centred container with padding) `'flux-main'` (full-width `<flux:main>`) or `'flux-main-container'` (`<flux:main container>`), for Flux sidebar layouts whose pages bring their own. |
| `abilities.*` | `viewBackupPanel` | Gate ability per action: `view`, `download`, `create`, `delete`, `cleanup`. |
| `queue.connection` | `null` | Queue connection of the jobs. Null uses the app default. |
| `queue.name` | `null` | Queue name of the jobs. Null uses the connection default. |
| `timeouts.backup` | `1800` | Job timeout in seconds. Also how long the panel treats a backup as running. |
| `timeouts.cleanup` | `600` | Same, for cleanups. |
| `cache.store` | `null` | Cache store for the running flags, last-run details and locks. Must support atomic locks and be shared by all servers. |
| `cache.prefix` | `flux-backup-panel:` | Prefix of the cache keys. |
| `cache.history_days` | `7` | How long the last-run details and errors are kept. |
| `date_format` | `d M Y H:i` | Date format in the panel, in the app time zone. |
| `poll_interval` | `8` | Seconds between status checks while a process runs (minimum 2). |
| `schedule.*` | off | See [Scheduled backups](#scheduled-backups). |

Environment variables:

| Variable | Config key |
|---|---|
| `BACKUP_PANEL_QUEUE_CONNECTION` | `queue.connection` |
| `BACKUP_PANEL_QUEUE` | `queue.name` |
| `BACKUP_PANEL_CACHE_STORE` | `cache.store` |
| `BACKUP_PANEL_SCHEDULE` | `schedule.enabled` |

What gets backed up, where it goes, the retention rules and the health checks all come from spatie's `config/backup.php`. The panel only starts the commands and shows the result.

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

## How it works

- **Backup types.** The run modal offers a full backup, a database-only backup and a files-only backup. The panel names the files `full-…`, `db-…` and `files-…` so it can show the type. A file made outside the panel, for example by a plain `php artisan backup:run`, is shown as "Other". spatie's `filename_prefix` is supported.
- **One run at a time.** Starting a backup sets a "running" flag in the cache, so a second click, another user or the scheduler is refused while one is queued or running. The job also holds a lock while it runs, so two backups never run at the same time even when the queue delivers a job late. Cleanups follow the same rule, separately from backups.
- **Results.** When a job ends, the panel shows when it finished, or spatie's reason when it failed. The result stays visible for `cache.history_days` or until the next run.
- **Status checks.** While a process runs, the page asks for its status every `poll_interval` seconds. It reads only the cache, and reads the disks again only when the status changes.
- **Health.** The destination cards and the "healthy disks" figure come from spatie's `monitor_backups` health checks, the same ones as `php artisan backup:monitor`.

## Scheduled backups

Turn on with `BACKUP_PANEL_SCHEDULE=true`. By default this runs a database backup every day at 02:00, a full backup on Sundays at 02:30 and a cleanup every day at 03:00. Set a time to `null` to skip that task. Scheduled runs go through the same queued jobs, so their files get the same `db-` / `full-` prefixes and the panel shows them as running.

Only one backup runs at a time. If a backup is still queued or running when another one is due, the later one is skipped rather than run in parallel. When the daily database backup and the weekly full backup are set to the same time, only the full backup runs on that day.

If a destination fails while others succeed (spatie's `continue_on_failure`), the panel shows the run as finished with a warning naming the failed destination.

## Migrating from an in-app panel

If the app already has its own backup page and jobs:

1. Install the package with `route.prefix` set to a temporary URL, for example `admin/backup-new`, and map `abilities` to the permissions the old page uses.
2. Point `queue.connection` and `queue.name` at the connection the old job uses, or at a new one with a long `retry_after` (see [Installation](#installation)).
3. Compare both pages, then remove the old page, its route, its download controller and its jobs.
4. Remove the old backup entries from `routes/console.php`. Either turn on `BACKUP_PANEL_SCHEDULE` and set the times in config, or keep calling `backup:run` / `backup:clean` yourself. Do not run both schedules at once: two backups at the same time break each other.
5. Set `route.prefix` back to the old URL. Links that used the old route name need the new name, `flux-backup-panel.index` by default.

Backup files made by the old page stay on the disks and keep showing in the panel. Files without a `full-`, `db-` or `files-` prefix are shown as "Other".

## Troubleshooting

**The panel stays on "running".** No worker is processing the job's queue. Start one for the connection and queue in your config (with Horizon, add a supervisor for that queue). The flag clears on its own after `timeouts.backup` + 60 seconds. To clear it at once:

```bash
php artisan cache:forget flux-backup-panel:backup:running   # or flux-backup-panel:cleanup:running
```

Add the store name as a second argument when `cache.store` is not the default store.

**A backup failed with "mysqldump: command not found" (or `pg_dump`).** The worker cannot find the dump program. Install it, or set `dump.dump_binary_path` for the connection in `config/database.php`. The worker may run with a different `PATH` from your shell.

**A destination shows "Needs attention".** One of spatie's health checks failed, usually `MaximumAgeInDays` (no recent backup) or `MaximumStorageInMegabytes`. The card lists the check and its message. Run a backup or change the limits in `config/backup.php`.

**A backup runs again or is marked as failed while it is still running.** The queue connection's `retry_after` is shorter than the backup. Use a connection with a `retry_after` longer than `timeouts.backup`.

**The panel has no padding, or Flux components look unstyled.** Set `container` to `'flux-main'` (Flux sidebar layouts) or `true` when your layout only outputs `{{ $slot }}`. Check the Tailwind `@source` line and rebuild your assets.

**Toasts do not appear.** Add `<flux:toast />` to the layout. Toasts need Flux 2.15+ (free) or Flux Pro. The results are also shown on the page.

## Customizing

```bash
php artisan vendor:publish --tag=flux-backup-panel-views
php artisan vendor:publish --tag=flux-backup-panel-translations
```

## Testing

```bash
composer install
composer test
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

MIT
