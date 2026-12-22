<?php

namespace Afzalursyaref\FluxBackupPanel\Jobs\Concerns;

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Support\ArtisanRunner;
use Afzalursyaref\FluxBackupPanel\Support\FailureRecorder;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

trait QueuesOnPanelConnection
{
    protected function useConfiguredQueue(): void
    {
        $connection = config('flux-backup-panel.queue.connection');
        $queue = config('flux-backup-panel.queue.name');

        if (is_string($connection) && $connection !== '') {
            $this->onConnection($connection);
        }

        if (is_string($queue) && $queue !== '') {
            $this->onQueue($queue);
        }
    }

    /**
     * Run a spatie command for a panel process.
     *
     * Only one job per process runs at a time: a job that finds another one
     * running is a duplicate request and ends without doing anything.
     * spatie's commands catch their own errors and only return a non-zero
     * exit code, so a failure is turned into an exception the queue records.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function runPanelProcess(BackupProcess $process, string $command, array $parameters, string $fallbackMessage): void
    {
        $state = app(BackupState::class);
        $lock = $state->executionLock($process, $this->token);

        if (! $lock->get()) {
            // Shown only when this request still owns the flag: then the
            // user is waiting for it and would otherwise see nothing happen.
            $state->fail($process, $this->token, __('flux-backup-panel::panel.errors.skipped_'.$process->value));

            return;
        }

        $state->claim($process, $this->token, $this->startedBy, $this->claimedType());

        $run = [
            'started_at' => now()->toIso8601String(),
            'started_by' => $this->startedBy,
            'type' => $this->claimedType(),
        ];

        $runner = app(ArtisanRunner::class);
        $recorder = app(FailureRecorder::class);

        try {
            $recorder->begin();

            try {
                $exitCode = $runner->call($command, $parameters);
            } catch (Throwable $exception) {
                // For example spatie's failure notification throwing on a
                // broken mail setup: keep the real reason when we have it.
                $failures = $recorder->end();

                if ($failures === []) {
                    throw $exception;
                }

                throw new RuntimeException($this->failureReason($failures, $fallbackMessage), 0, $exception);
            }

            $failures = $recorder->end();

            if ($exitCode !== 0) {
                throw new RuntimeException($failures === []
                    ? static::summarizeOutput($runner->output(), $fallbackMessage)
                    : $this->failureReason($failures, $fallbackMessage));
            }

            $state->finish($process, $this->token, $this->describeFailures($failures), $run);
        } catch (Throwable $exception) {
            $state->fail($process, $this->token, $exception->getMessage() ?: $fallbackMessage, $run);

            throw $exception;
        } finally {
            $state->release($process, $this->token);
            $lock->release();
        }
    }

    /**
     * Release the execution lock of a job the worker killed on timeout: its
     * finally block never ran. Other failures (such as "attempted too many
     * times") may come while the original is still running, so they keep it.
     */
    protected function releaseLockAfterTimeout(BackupProcess $process, ?Throwable $exception): void
    {
        if ($exception instanceof TimeoutExceededException) {
            app(BackupState::class)->executionLock($process, $this->token)->release();
        }
    }

    /**
     * The reason of a failed run from spatie's events. Per-destination
     * reasons are more useful than the final "failed on all destinations".
     *
     * @param  list<array{disk: ?string, message: string}>  $failures
     */
    private function failureReason(array $failures, string $fallbackMessage): string
    {
        $last = $failures[array_key_last($failures)];
        $perDestination = array_values(array_filter($failures, fn (array $failure): bool => $failure['disk'] !== null));

        // A final failure that is not about a destination (for example a
        // failed dump on a retry) is the real reason; destination errors of
        // an earlier attempt would only hide it.
        $useDestinations = $perDestination !== []
            && ($last['disk'] !== null || Str::contains($last['message'], 'failed on all destinations', ignoreCase: true));

        $reason = $useDestinations
            ? (string) $this->describeFailures($perDestination)
            : $last['message'];

        return Str::limit($reason !== '' ? $reason : $fallbackMessage, 500);
    }

    /**
     * Failures of single destinations in a run that succeeded overall
     * (spatie's "continue_on_failure").
     *
     * @param  list<array{disk: ?string, message: string}>  $failures
     */
    private function describeFailures(array $failures): ?string
    {
        if ($failures === []) {
            return null;
        }

        return Str::limit(collect($failures)
            ->map(fn (array $failure): string => ($failure['disk'] ? "[{$failure['disk']}] " : '').$failure['message'])
            ->implode(' '), 500);
    }

    /**
     * The reason of a failed command, taken from its output: everything from
     * the last "... failed because:" line, without headings and traces.
     */
    public static function summarizeOutput(string $output, string $fallback): string
    {
        $lines = collect(preg_split('/\R/', trim($output)) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values();

        $start = $lines->keys()->last(fn (int $index): bool => Str::contains($lines[$index], 'failed because:', ignoreCase: true));

        if ($start !== null) {
            $reason = FailureRecorder::clean($lines->slice($start)->implode("\n"));
        } else {
            $reason = $lines->last(fn (string $line): bool => Str::contains($line, ['failed', 'error', 'exception'], ignoreCase: true))
                ?? $lines->last()
                ?? '';
        }

        return Str::limit($reason !== '' ? $reason : $fallback, 500);
    }
}
