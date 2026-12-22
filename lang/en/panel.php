<?php

return [
    'title' => 'Backups',
    'description' => 'Back up the database and the files set in config/backup.php with spatie/laravel-backup. Heavy work runs on the queue.',
    'scheduler' => 'scheduler',
    'someone' => 'someone',

    'actions' => [
        'refresh' => 'Refresh',
        'cleanup' => 'Run cleanup',
        'cleanup_running' => 'Cleaning up…',
        'backup' => 'New backup',
        'backup_running' => 'Backing up…',
        'backup_first' => 'Create the first backup',
        'download' => 'Download',
        'delete' => 'Delete',
        'cancel' => 'Cancel',
        'run' => 'Run backup',
        'delete_permanently' => 'Delete permanently',
    ],

    'stats' => [
        'total_backups' => 'Backups',
        'total_backups_hint' => 'ZIP files stored',
        'healthy_disks' => 'Healthy destinations',
        'healthy_disks_ok' => 'All destinations healthy',
        'healthy_disks_problem' => 'A destination needs attention',
        'healthy_disks_none' => 'No destination configured',
        'total_size' => 'Total size',
        'total_size_hint' => 'Across all destinations',
        'newest' => 'Latest backup',
        'newest_none' => 'No backup yet',
    ],

    'banners' => [
        'backup_running' => 'A backup is running',
        'backup_running_text' => 'A queue worker is handling it. This page refreshes on its own.',
        'cleanup_running' => 'A cleanup is running',
        'cleanup_running_text' => 'Old backups are being removed according to the retention strategy.',
        'backup_failed' => 'The last backup failed',
        'backup_partial' => 'The last backup missed a destination',
        'cleanup_failed' => 'The last cleanup failed',
    ],

    'destinations' => [
        'heading' => 'Destinations',
        'healthy' => 'Healthy',
        'unhealthy' => 'Needs attention',
        'amount' => 'Backups',
        'size' => 'Size',
        'newest' => 'Latest',
        'failed_checks' => 'Health checks failed',
        'connection_error' => 'Connection error: :message',
    ],

    'activity' => [
        'backup' => 'Last backup run',
        'cleanup' => 'Last cleanup run',
        'by' => 'by :name',
        'finished' => 'Finished :date',
    ],

    'table' => [
        'heading' => 'Backup files',
        'count' => ':count file, newest first|:count files, newest first',
        'file' => 'File',
        'type' => 'Type',
        'disk' => 'Disk',
        'date' => 'Date',
        'size' => 'Size',
        'actions' => 'Actions',
        'empty' => 'No backups stored yet',
        'processing' => 'Processing…',
    ],

    'types' => [
        'all' => 'Files + database',
        'only-db' => 'Database',
        'only-files' => 'Files',
        'other' => 'Other',
    ],

    'run_modal' => [
        'heading' => 'Run a backup',
        'text' => 'The backup runs on the queue. Make sure a queue worker is running.',
        'type' => 'Backup type',
        'all' => 'Files + database (recommended)',
        'all_description' => 'The files set in config/backup.php and a database dump',
        'only-db' => 'Database only',
        'only-db_description' => 'Only the database dump. Fast and small.',
        'only-files' => 'Files only',
        'only-files_description' => 'Only the files set in config/backup.php, without the database',
        'disk' => 'Destination (optional)',
        'all_disks' => 'All destinations',
    ],

    'delete_modal' => [
        'heading' => 'Delete backup?',
        'text' => 'The file is removed from storage for good. This cannot be undone.',
        'file' => 'File to delete',
    ],

    'toasts' => [
        'backup_busy' => 'A backup is already running. Please wait until it finishes.',
        'backup_queued' => 'Backup queued',
        'backup_queued_text' => 'The :type backup is running in the background.',
        'cleanup_busy' => 'A cleanup is already running.',
        'cleanup_queued' => 'Cleanup queued',
        'cleanup_queued_text' => 'Old backups will be removed according to the retention strategy.',
        'deleted' => 'Backup deleted.',
        'delete_failed' => 'The backup could not be deleted.',
        'backup_failed' => 'The backup failed. The reason is shown on the page.',
        'cleanup_failed' => 'The cleanup failed. The reason is shown on the page.',
    ],

    'errors' => [
        'backup_failed' => 'The backup failed.',
        'cleanup_failed' => 'The cleanup failed.',
        'skipped_backup' => 'Skipped: another backup was still running.',
        'skipped_cleanup' => 'Skipped: another cleanup was still running.',
    ],
];
