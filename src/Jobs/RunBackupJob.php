<?php

namespace Afzalursyaref\FluxBackupPanel\Jobs;

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\Concerns\QueuesOnPanelConnection;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunBackupJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;
    use QueuesOnPanelConnection;

    public int $timeout;

    public int $tries = 1;

    public int $uniqueFor;

    public function __construct(
        public BackupType $type = BackupType::Full,
        public ?string $disk = null,
    ) {
        $this->timeout = BackupProcess::Backup->timeout();
        $this->uniqueFor = $this->timeout;
        $this->useConfiguredQueue();
    }

    /**
     * One key for every type: spatie empties one shared temporary folder at
     * the start of each run, so two backups at once would break each other.
     */
    public function uniqueId(): string
    {
        return 'flux-backup-panel:backup';
    }

    /**
     * Mark a backup as started before dispatching it, so the panel knows a
     * backup is queued even when the scheduler started it.
     *
     * @return bool False when a backup is already queued or running.
     */
    public static function markStarted(BackupType $type, string $startedBy): bool
    {
        return app(BackupState::class)->start(BackupProcess::Backup, $startedBy, $type->value);
    }

    public function handle(BackupState $state): void
    {
        $state->extend(BackupProcess::Backup);

        try {
            $parameters = [
                '--filename' => $this->type->prefix().now()->format('Y-m-d-H-i-s').'.zip',
                ...$this->type->commandOptions(),
            ];

            if ($this->disk !== null && $this->disk !== '') {
                $parameters['--only-to-disk'] = $this->disk;
            }

            $this->callOrFail('backup:run', $parameters, __('flux-backup-panel::panel.errors.backup_failed'));

            $state->finish(BackupProcess::Backup);
        } finally {
            // Never leave the panel stuck on "running".
            $state->release(BackupProcess::Backup);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(BackupState::class)->fail(
            BackupProcess::Backup,
            $exception?->getMessage() ?: __('flux-backup-panel::panel.errors.backup_failed'),
        );
    }
}
