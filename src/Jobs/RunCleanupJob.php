<?php

namespace Afzalursyaref\FluxBackupPanel\Jobs;

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Jobs\Concerns\QueuesOnPanelConnection;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class RunCleanupJob implements ShouldQueue
{
    use Queueable;
    use QueuesOnPanelConnection;

    public int $timeout;

    public int $tries = 1;

    /**
     * Owner of the panel's running flag for this run.
     */
    public string $token;

    /**
     * Who asked for this run, shown by the panel once the job starts.
     */
    public ?string $startedBy = null;

    public function __construct(?string $token = null)
    {
        $this->token = $token ?? (string) Str::uuid();
        $this->timeout = BackupProcess::Cleanup->timeout();
        $this->useConfiguredQueue();
    }

    /**
     * Mark a cleanup as started and dispatch it.
     *
     * @return bool False when a cleanup is already queued or running.
     *
     * @throws Throwable When dispatching fails, or when the cleanup fails on a sync queue.
     */
    public static function launch(string $startedBy): bool
    {
        $state = app(BackupState::class);
        $token = $state->start(BackupProcess::Cleanup, $startedBy);

        if ($token === null) {
            return false;
        }

        try {
            $job = new static($token);
            $job->startedBy = $startedBy;

            app(Dispatcher::class)->dispatch($job);
        } catch (Throwable $exception) {
            $state->fail(BackupProcess::Cleanup, $token, $exception->getMessage() ?: __('flux-backup-panel::panel.errors.cleanup_failed'));

            throw $exception;
        }

        return true;
    }

    public function handle(): void
    {
        $this->runPanelProcess(BackupProcess::Cleanup, 'backup:clean', [], __('flux-backup-panel::panel.errors.cleanup_failed'));
    }

    protected function claimedType(): ?string
    {
        return null;
    }

    public function failed(?Throwable $exception): void
    {
        $this->releaseLockAfterTimeout(BackupProcess::Cleanup, $exception);

        app(BackupState::class)->fail(
            BackupProcess::Cleanup,
            $this->token,
            $exception?->getMessage() ?: __('flux-backup-panel::panel.errors.cleanup_failed'),
        );
    }
}
