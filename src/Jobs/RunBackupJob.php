<?php

namespace Afzalursyaref\FluxBackupPanel\Jobs;

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\Concerns\QueuesOnPanelConnection;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class RunBackupJob implements ShouldQueue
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

    public function __construct(
        public BackupType $type = BackupType::Full,
        public ?string $disk = null,
        ?string $token = null,
    ) {
        $this->token = $token ?? (string) Str::uuid();
        $this->timeout = BackupProcess::Backup->timeout();
        $this->useConfiguredQueue();
    }

    /**
     * Mark a backup as started and dispatch it. Used by the panel and the
     * scheduler, so both see and respect each other's runs.
     *
     * @return bool False when a backup is already queued or running.
     *
     * @throws Throwable When dispatching fails, or when the backup fails on a sync queue.
     */
    public static function launch(BackupType $type, string $startedBy, ?string $disk = null): bool
    {
        $state = app(BackupState::class);
        $token = $state->start(BackupProcess::Backup, $startedBy, $type->value);

        if ($token === null) {
            return false;
        }

        try {
            $job = new static($type, $disk, $token);
            $job->startedBy = $startedBy;

            app(Dispatcher::class)->dispatch($job);
        } catch (Throwable $exception) {
            $state->fail(BackupProcess::Backup, $token, $exception->getMessage() ?: __('flux-backup-panel::panel.errors.backup_failed'));

            throw $exception;
        }

        return true;
    }

    public function handle(): void
    {
        $parameters = [
            '--filename' => $this->type->prefix().now()->format('Y-m-d-H-i-s').'.zip',
            ...$this->type->commandOptions(),
        ];

        if ($this->disk !== null && $this->disk !== '') {
            $parameters['--only-to-disk'] = $this->disk;
        }

        $this->runPanelProcess(BackupProcess::Backup, 'backup:run', $parameters, __('flux-backup-panel::panel.errors.backup_failed'));
    }

    protected function claimedType(): ?string
    {
        return $this->type->value;
    }

    public function failed(?Throwable $exception): void
    {
        $this->releaseLockAfterTimeout(BackupProcess::Backup, $exception);

        app(BackupState::class)->fail(
            BackupProcess::Backup,
            $this->token,
            $exception?->getMessage() ?: __('flux-backup-panel::panel.errors.backup_failed'),
        );
    }
}
