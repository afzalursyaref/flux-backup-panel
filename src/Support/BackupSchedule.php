<?php

namespace Afzalursyaref\FluxBackupPanel\Support;

use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\RunBackupJob;
use Afzalursyaref\FluxBackupPanel\Jobs\RunCleanupJob;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/**
 * Registers the optional scheduled backups from config("flux-backup-panel.schedule").
 *
 * Each task goes through the same launch() as the panel: it is skipped when
 * a run of the same process is already queued or running.
 */
class BackupSchedule
{
    public const DATABASE = 'flux-backup-panel:database-backup';

    public const FULL = 'flux-backup-panel:full-backup';

    public const CLEANUP = 'flux-backup-panel:cleanup';

    public static function register(Schedule $schedule): void
    {
        $config = (array) config('flux-backup-panel.schedule', []);

        if (! filter_var($config['enabled'] ?? false, FILTER_VALIDATE_BOOL)) {
            return;
        }

        $databaseAt = $config['database_daily_at'] ?? null;
        $fullAt = $config['full_weekly']['at'] ?? null;
        $fullDay = (int) ($config['full_weekly']['day'] ?? 0);

        if (! empty($databaseAt)) {
            $event = self::prepare(
                $schedule->call(function (): void {
                    RunBackupJob::launch(BackupType::Database, self::startedBy());
                }),
                self::DATABASE,
                $config,
            )->dailyAt($databaseAt);

            // A full backup includes the database: when both are due at the
            // same minute, let the weekly full backup run instead.
            if (! empty($fullAt) && self::sameTime($fullAt, $databaseAt)) {
                $event->skip(fn (): bool => now($event->timezone)->dayOfWeek === $fullDay % 7);
            }
        }

        if (! empty($fullAt)) {
            self::prepare(
                $schedule->call(function (): void {
                    RunBackupJob::launch(BackupType::Full, self::startedBy());
                }),
                self::FULL,
                $config,
            )->weeklyOn($fullDay, $fullAt);
        }

        if (! empty($config['cleanup_daily_at'])) {
            self::prepare(
                $schedule->call(function (): void {
                    RunCleanupJob::launch(self::startedBy());
                }),
                self::CLEANUP,
                $config,
            )->dailyAt($config['cleanup_daily_at']);
        }
    }

    /**
     * "2:00" and "02:00" are the same time.
     */
    private static function sameTime(string $first, string $second): bool
    {
        $normalize = fn (string $time): string => implode(':', array_map(
            fn (string $part): string => str_pad((string) (int) $part, 2, '0', STR_PAD_LEFT),
            explode(':', $time),
        ));

        return $normalize($first) === $normalize($second);
    }

    private static function startedBy(): string
    {
        return __('flux-backup-panel::panel.scheduler');
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function prepare(Event $event, string $name, array $config): Event
    {
        if (! empty($config['timezone'])) {
            $event->timezone($config['timezone']);
        }

        return $event->name($name)->onOneServer();
    }
}
