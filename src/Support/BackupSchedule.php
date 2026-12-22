<?php

namespace Afzalursyaref\FluxBackupPanel\Support;

use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\RunBackupJob;
use Afzalursyaref\FluxBackupPanel\Jobs\RunCleanupJob;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/**
 * Registers the optional scheduled backups from config("flux-backup-panel.schedule").
 */
class BackupSchedule
{
    public static function register(Schedule $schedule): void
    {
        $config = (array) config('flux-backup-panel.schedule', []);

        if (! filter_var($config['enabled'] ?? false, FILTER_VALIDATE_BOOL)) {
            return;
        }

        $startedBy = __('flux-backup-panel::panel.scheduler');

        if (! empty($config['database_daily_at'])) {
            self::prepare($schedule->job(new RunBackupJob(BackupType::Database)), $config)
                ->dailyAt($config['database_daily_at'])
                ->before(fn () => RunBackupJob::markStarted(BackupType::Database, $startedBy));
        }

        if (! empty($config['full_weekly']['at'])) {
            self::prepare($schedule->job(new RunBackupJob(BackupType::Full)), $config)
                ->weeklyOn((int) ($config['full_weekly']['day'] ?? 0), $config['full_weekly']['at'])
                ->before(fn () => RunBackupJob::markStarted(BackupType::Full, $startedBy));
        }

        if (! empty($config['cleanup_daily_at'])) {
            self::prepare($schedule->job(new RunCleanupJob), $config)
                ->dailyAt($config['cleanup_daily_at'])
                ->before(fn () => RunCleanupJob::markStarted($startedBy));
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function prepare(Event $event, array $config): Event
    {
        if (! empty($config['timezone'])) {
            $event->timezone($config['timezone']);
        }

        return $event->onOneServer();
    }
}
