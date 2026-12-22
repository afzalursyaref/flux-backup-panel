<?php

namespace Afzalursyaref\FluxBackupPanel\Jobs;

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Jobs\Concerns\QueuesOnPanelConnection;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunCleanupJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;
    use QueuesOnPanelConnection;

    public int $timeout;

    public int $tries = 1;

    public int $uniqueFor;

    public function __construct()
    {
        $this->timeout = BackupProcess::Cleanup->timeout();
        $this->uniqueFor = $this->timeout;
        $this->useConfiguredQueue();
    }

    public function uniqueId(): string
    {
        return 'flux-backup-panel:cleanup';
    }

    /**
     * @return bool False when a cleanup is already queued or running.
     */
    public static function markStarted(string $startedBy): bool
    {
        return app(BackupState::class)->start(BackupProcess::Cleanup, $startedBy);
    }

    public function handle(BackupState $state): void
    {
        $state->extend(BackupProcess::Cleanup);

        try {
            $this->callOrFail('backup:clean', [], __('flux-backup-panel::panel.errors.cleanup_failed'));

            $state->finish(BackupProcess::Cleanup);
        } finally {
            $state->release(BackupProcess::Cleanup);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(BackupState::class)->fail(
            BackupProcess::Cleanup,
            $exception?->getMessage() ?: __('flux-backup-panel::panel.errors.cleanup_failed'),
        );
    }
}
