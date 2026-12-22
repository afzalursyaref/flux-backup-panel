<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | The panel lives at /{prefix} and downloads at /{prefix}/download. Set
    | "enabled" to false to register the routes yourself (see README).
    |
    */

    'route' => [
        'enabled' => true,
        'prefix' => 'backup-panel',
        'name' => 'flux-backup-panel.',
        'middleware' => ['web', 'auth'],
        'domain' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Blade layout used for the full-page panel. Null uses Livewire's default
    | component layout (config "livewire.component_layout").
    |
    */

    'layout' => null,

    /*
    | How the panel is wrapped when your layout only outputs {{ $slot }}:
    | false: no wrapper (the layout already has <flux:main> or padding).
    | true: a centred container with padding.
    | "flux-main": the panel is the Flux main area (full width, like
    | <flux:main>), for Flux sidebar layouts whose pages each bring their
    | own <flux:main>, so the sidebar stays in place.
    | "flux-main-container": the same, limited to max-w-7xl like
    | <flux:main container>.
    */

    'container' => false,

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | Gate ability checked for each action. Any ability works: a Gate::define
    | name or a spatie/laravel-permission permission such as "[Backup].read".
    | By default the package defines "viewBackupPanel", which only allows
    | access in the local environment, like Laravel Pulse and Horizon.
    |
    | "download" gives access to full database dumps: map it to a stricter
    | ability than "view" when some users should only monitor backups.
    |
    */

    'abilities' => [
        'view' => 'viewBackupPanel',
        'download' => 'viewBackupPanel',
        'create' => 'viewBackupPanel',
        'delete' => 'viewBackupPanel',
        'cleanup' => 'viewBackupPanel',
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    |
    | Backups run as queued jobs. Use a connection whose "retry_after" is
    | longer than timeouts.backup, otherwise another worker picks up a
    | backup that is still running and marks it as failed. Do not use the
    | "sync" connection: the backup would run inside the web request.
    |
    */

    'queue' => [
        'connection' => env('BACKUP_PANEL_QUEUE_CONNECTION'),
        'name' => env('BACKUP_PANEL_QUEUE'),
    ],

    'timeouts' => [
        'backup' => 1800,
        'cleanup' => 600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Where the panel keeps the "running" flags, the last run details and the
    | unique-job locks. Use a store shared by all web servers and workers.
    |
    */

    'cache' => [
        'store' => env('BACKUP_PANEL_CACHE_STORE'),
        'prefix' => 'flux-backup-panel:',
        'history_days' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | Display
    |--------------------------------------------------------------------------
    */

    'date_format' => 'd M Y H:i',

    'poll_interval' => 8,

    /*
    |--------------------------------------------------------------------------
    | Schedule
    |--------------------------------------------------------------------------
    |
    | Optional scheduled backups that go through the same queued jobs as the
    | panel, so their files get the same db-/full- prefixes and the panel
    | shows them as running. Set a time to null to skip that task.
    |
    */

    'schedule' => [
        'enabled' => env('BACKUP_PANEL_SCHEDULE', false),
        'timezone' => null,
        'database_daily_at' => '02:00',
        'full_weekly' => [
            'day' => 0,
            'at' => '02:30',
        ],
        'cleanup_daily_at' => '03:00',
    ],

];
