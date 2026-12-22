<?php

namespace Afzalursyaref\FluxBackupPanel;

use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Illuminate\Support\Collection;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use Spatie\Backup\Config\MonitoredBackupsConfig;
use Spatie\Backup\Tasks\Monitor\BackupDestinationStatus;
use Spatie\Backup\Tasks\Monitor\BackupDestinationStatusFactory;
use Throwable;

/**
 * Reads backup destinations, their health and their files through
 * spatie/laravel-backup.
 */
class BackupManager
{
    /**
     * Disk names from config("backup.backup.destination.disks").
     *
     * @return list<string>
     */
    public function disks(): array
    {
        return array_values(array_map('strval', (array) config('backup.backup.destination.disks', [])));
    }

    /**
     * @return Collection<int, BackupDestination>
     */
    public function destinations(): Collection
    {
        $backupName = (string) config('backup.backup.name');

        return collect($this->disks())
            ->map(fn (string $disk): BackupDestination => BackupDestination::create($disk, $backupName));
    }

    /**
     * Health of every monitored destination.
     *
     * @return list<array{
     *     name: string,
     *     disk: string,
     *     reachable: bool,
     *     healthy: bool,
     *     amount: int,
     *     newest_age_human: ?string,
     *     newest_date: ?string,
     *     used_storage: int,
     *     used_storage_human: string,
     *     failures: list<array{check: string, message: string}>,
     *     connection_error: ?string,
     * }>
     */
    public function statuses(): array
    {
        $config = MonitoredBackupsConfig::fromArray((array) config('backup.monitor_backups', []));

        return BackupDestinationStatusFactory::createForMonitorConfig($config)
            ->map(function (BackupDestinationStatus $status): array {
                // isHealthy() runs the health checks that fill failureMessages().
                $healthy = $status->isHealthy();
                $destination = $status->backupDestination();
                $reachable = $destination->isReachable();
                $newest = $reachable ? $destination->newestBackup() : null;
                $usedStorage = $reachable ? (int) $destination->usedStorage() : 0;

                return [
                    'name' => $destination->backupName(),
                    'disk' => $destination->diskName(),
                    'reachable' => $reachable,
                    'healthy' => $healthy,
                    'amount' => $reachable ? $destination->backups()->count() : 0,
                    'newest_age_human' => $newest?->date()->diffForHumans(),
                    'newest_date' => $newest ? $this->formatDate($newest) : null,
                    'used_storage' => $usedStorage,
                    'used_storage_human' => $this->humanFileSize($usedStorage),
                    'failures' => array_values($status->failureMessages()->toArray()),
                    'connection_error' => $destination->connectionError()?->getMessage(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Every backup file on every reachable destination, newest first.
     *
     * @return list<array{
     *     path: string,
     *     filename: string,
     *     disk: string,
     *     date: string,
     *     date_human: string,
     *     timestamp: int,
     *     size: int,
     *     size_human: string,
     *     type: ?BackupType,
     * }>
     */
    public function backups(): array
    {
        return $this->destinations()
            ->filter(fn (BackupDestination $destination): bool => $destination->isReachable())
            ->flatMap(fn (BackupDestination $destination) => $destination->backups()
                ->map(fn (Backup $backup): array => [
                    'path' => $backup->path(),
                    'filename' => basename($backup->path()),
                    'disk' => $destination->diskName(),
                    'date' => $this->formatDate($backup),
                    'date_human' => $backup->date()->diffForHumans(),
                    'timestamp' => $backup->date()->getTimestamp(),
                    'size' => (int) $backup->sizeInBytes(),
                    'size_human' => $this->humanFileSize((int) $backup->sizeInBytes()),
                    'type' => BackupType::fromFilename(basename($backup->path())),
                ]))
            ->sortByDesc('timestamp')
            ->values()
            ->all();
    }

    /**
     * Find a backup that really exists on a configured destination. The path
     * is matched against the destination's backup list and never used to
     * build a filesystem path, so "../" tricks cannot reach other files.
     */
    public function find(string $disk, string $path): ?Backup
    {
        if (! in_array($disk, $this->disks(), true)) {
            return null;
        }

        $destination = BackupDestination::create($disk, (string) config('backup.backup.name'));

        if (! $destination->isReachable()) {
            return null;
        }

        return $destination->backups()->first(fn (Backup $backup): bool => $backup->path() === $path);
    }

    public function delete(string $disk, string $path): bool
    {
        $backup = $this->find($disk, $path);

        if ($backup === null) {
            return false;
        }

        // spatie only logs a failed delete when the disk does not throw, so
        // check that the file is really gone.
        try {
            $backup->delete();
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return ! $backup->exists();
    }

    /**
     * Format a byte count without the intl extension.
     */
    public function humanFileSize(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $power), $precision).' '.$units[$power];
    }

    private function formatDate(Backup $backup): string
    {
        return $backup->date()
            ->copy()
            ->timezone(config('app.timezone'))
            ->format(config('flux-backup-panel.date_format', 'd M Y H:i'));
    }
}
