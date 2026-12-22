<?php

namespace Afzalursyaref\FluxBackupPanel;

use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps the state of panel processes in the cache: the "running" flag, who
 * started the last run, when it finished and its error message.
 */
class BackupState
{
    /**
     * Mark a process as started. Atomic, so two clicks (or a click and the
     * scheduler) can never both start one.
     *
     * @return bool False when the same process is already queued or running.
     */
    public function start(BackupProcess $process, string $startedBy, ?string $type = null): bool
    {
        if (! $this->store()->add($this->runningKey($process), true, now()->addSeconds($process->timeout() + 60))) {
            return false;
        }

        $this->remember($process, 'started_at', now()->toIso8601String());
        $this->remember($process, 'started_by', $startedBy);
        $this->remember($process, 'type', $type);
        $this->store()->forget($this->key($process, 'finished_at'));
        $this->store()->forget($this->key($process, 'error'));

        return true;
    }

    /**
     * Keep the flag alive once a worker picks the job up: it may have waited
     * in the queue for a while.
     */
    public function extend(BackupProcess $process): void
    {
        $this->store()->put($this->runningKey($process), true, now()->addSeconds($process->timeout() + 60));
    }

    public function finish(BackupProcess $process): void
    {
        $this->remember($process, 'finished_at', now()->toIso8601String());
        $this->release($process);
    }

    public function fail(BackupProcess $process, string $message): void
    {
        $this->remember($process, 'error', $message);
        $this->release($process);
    }

    public function release(BackupProcess $process): void
    {
        $this->store()->forget($this->runningKey($process));
    }

    public function isRunning(BackupProcess $process): bool
    {
        return (bool) $this->store()->get($this->runningKey($process), false);
    }

    /**
     * @return array{started_at: ?string, started_by: ?string, type: ?string, finished_at: ?string, error: ?string}
     */
    public function last(BackupProcess $process): array
    {
        return [
            'started_at' => $this->formatDate($this->store()->get($this->key($process, 'started_at'))),
            'started_by' => $this->store()->get($this->key($process, 'started_by')),
            'type' => $this->store()->get($this->key($process, 'type')),
            'finished_at' => $this->formatDate($this->store()->get($this->key($process, 'finished_at'))),
            'error' => $this->store()->get($this->key($process, 'error')),
        ];
    }

    public function store(): Repository
    {
        return Cache::store(config('flux-backup-panel.cache.store'));
    }

    private function remember(BackupProcess $process, string $attribute, mixed $value): void
    {
        if ($value === null) {
            $this->store()->forget($this->key($process, $attribute));

            return;
        }

        $this->store()->put(
            $this->key($process, $attribute),
            $value,
            now()->addDays((int) config('flux-backup-panel.cache.history_days', 7)),
        );
    }

    private function runningKey(BackupProcess $process): string
    {
        return $this->key($process, 'running');
    }

    private function key(BackupProcess $process, string $attribute): string
    {
        return config('flux-backup-panel.cache.prefix', 'flux-backup-panel:').$process->value.':'.$attribute;
    }

    private function formatDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return Carbon::parse($value)
            ->timezone(config('app.timezone'))
            ->format(config('flux-backup-panel.date_format', 'd M Y H:i'));
    }
}
