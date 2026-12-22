<?php

namespace Afzalursyaref\FluxBackupPanel\Jobs\Concerns;

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Support\ArtisanRunner;
use Afzalursyaref\FluxBackupPanel\Support\FailureRecorder;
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
            $state->release($process, $this->token);

            return;
        }

        $state->claim($process, $this->token);

        $runner = app(ArtisanRunner::class);
        $recorder = app(FailureRecorder::class);

        try {
            $recorder->begin();

            try {
                $exitCode = $runner->call($command, $parameters);
            } finally {
                $failures = $recorder->end();
            }

            if ($exitCode !== 0) {
                $reason = $failures === []
                    ? static::summarizeOutput($runner->output(), $fallbackMessage)
                    : end($failures)['message'];

                throw new RuntimeException(Str::limit($reason !== '' ? $reason : $fallbackMessage, 500));
            }

            $state->finish($process, $this->token, $this->describeFailures($failures));
        } catch (Throwable $exception) {
            $state->fail($process, $this->token, $exception->getMessage() ?: $fallbackMessage);

            throw $exception;
        } finally {
            $state->release($process, $this->token);
            $lock->release();
        }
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
