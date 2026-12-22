<?php

namespace Afzalursyaref\FluxBackupPanel;

use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use LogicException;

/**
 * Keeps the state of panel processes in the cache: the "running" flag, who
 * started the last run, when it finished, its warning and its error message.
 *
 * The running flag holds the token of the run that owns it, so one run can
 * never clear the flag of another.
 */
class BackupState
{
    /**
     * Mark a process as started. Atomic, so two clicks (or a click and the
     * scheduler) can never both start one.
     *
     * @return string|null The owner token, or null when the same process is already queued or running.
     */
    public function start(BackupProcess $process, string $startedBy, ?string $type = null): ?string
    {
        $token = (string) Str::uuid();

        if (! $this->store()->add($this->runningKey($process), $token, $this->runningUntil($process))) {
            return null;
        }

        $this->remember($process, 'started_at', now()->toIso8601String());
        $this->remember($process, 'started_by', $startedBy);
        $this->remember($process, 'type', $type);

        foreach (['finished_at', 'error', 'warning'] as $attribute) {
            $this->store()->forget($this->key($process, $attribute));
        }

        return $token;
    }

    /**
     * Called by a job once it holds the execution lock. The flag may have
     * expired while the job waited in the queue, or been taken by a newer
     * request that will be skipped, so the running job takes it over, and
     * the shown run details become its own.
     */
    public function claim(BackupProcess $process, string $token, ?string $startedBy = null, ?string $type = null): void
    {
        $this->store()->put($this->runningKey($process), $token, $this->runningUntil($process));

        $this->remember($process, 'started_at', now()->toIso8601String());

        if ($startedBy !== null) {
            $this->remember($process, 'started_by', $startedBy);
        }

        if ($type !== null) {
            $this->remember($process, 'type', $type);
        }

        foreach (['finished_at', 'error', 'warning'] as $attribute) {
            $this->store()->forget($this->key($process, $attribute));
        }
    }

    /**
     * @param  array{started_at?: ?string, started_by?: ?string, type?: ?string}  $run  Details of the run that finished.
     *                                                                                  A skipped request may have replaced them meanwhile.
     */
    public function finish(BackupProcess $process, string $token, ?string $warning = null, array $run = []): void
    {
        $this->rememberRun($process, $run);
        $this->remember($process, 'finished_at', now()->toIso8601String());
        $this->remember($process, 'warning', $warning);
        $this->remember($process, 'error', null);
        $this->release($process, $token);
    }

    /**
     * Record a failure. Ignored when another run holds the flag, so a late
     * failure of an old job never overwrites the state of the current run.
     */
    /**
     * @param  array{started_at?: ?string, started_by?: ?string, type?: ?string}  $run
     */
    public function fail(BackupProcess $process, string $token, string $message, array $run = []): void
    {
        $owner = $this->store()->get($this->runningKey($process));

        if ($owner !== null && $owner !== $token) {
            return;
        }

        $this->rememberRun($process, $run);

        $this->remember($process, 'error', $message);
        $this->remember($process, 'finished_at', null);
        $this->remember($process, 'warning', null);
        $this->release($process, $token);
    }

    /**
     * Clear the running flag, but only when this run owns it.
     */
    public function release(BackupProcess $process, string $token): void
    {
        if ($this->store()->get($this->runningKey($process)) === $token) {
            $this->store()->forget($this->runningKey($process));
        }
    }

    public function isRunning(BackupProcess $process): bool
    {
        return $this->store()->get($this->runningKey($process)) !== null;
    }

    /**
     * Held while a job really runs, so two jobs of one process never run at
     * the same time, whatever happened to the flag while they were queued.
     */
    public function executionLock(BackupProcess $process, string $token): Lock
    {
        $store = $this->store()->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('The flux-backup-panel cache store must support atomic locks.');
        }

        return $store->lock($this->key($process, 'executing'), $process->timeout() + 60, $token);
    }

    /**
     * @return array{started_at: ?string, started_by: ?string, type: ?string, finished_at: ?string, warning: ?string, error: ?string}
     */
    public function last(BackupProcess $process): array
    {
        return [
            'started_at' => $this->formatDate($this->store()->get($this->key($process, 'started_at'))),
            'started_by' => $this->store()->get($this->key($process, 'started_by')),
            'type' => $this->store()->get($this->key($process, 'type')),
            'finished_at' => $this->formatDate($this->store()->get($this->key($process, 'finished_at'))),
            'warning' => $this->store()->get($this->key($process, 'warning')),
            'error' => $this->store()->get($this->key($process, 'error')),
        ];
    }

    public function store(): Repository
    {
        return Cache::store(config('flux-backup-panel.cache.store'));
    }

    /**
     * @param  array{started_at?: ?string, started_by?: ?string, type?: ?string}  $run
     */
    private function rememberRun(BackupProcess $process, array $run): void
    {
        foreach (['started_at', 'started_by', 'type'] as $attribute) {
            if (($run[$attribute] ?? null) !== null) {
                $this->remember($process, $attribute, $run[$attribute]);
            }
        }
    }

    private function runningUntil(BackupProcess $process): Carbon
    {
        return now()->addSeconds($process->timeout() + 60);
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
