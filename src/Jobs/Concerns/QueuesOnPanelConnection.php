<?php

namespace Afzalursyaref\FluxBackupPanel\Jobs\Concerns;

use Afzalursyaref\FluxBackupPanel\Support\ArtisanRunner;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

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
     * Keep the unique-job lock in the same store as the panel state.
     */
    public function uniqueVia(): Repository
    {
        return Cache::store(config('flux-backup-panel.cache.store'));
    }

    /**
     * spatie's commands catch their own errors and only return a non-zero
     * exit code, so turn that into an exception the queue can record.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function callOrFail(string $command, array $parameters, string $fallbackMessage): void
    {
        $runner = app(ArtisanRunner::class);

        if ($runner->call($command, $parameters) === 0) {
            return;
        }

        throw new RuntimeException(static::summarizeOutput($runner->output(), $fallbackMessage));
    }

    /**
     * The most useful line of a failed command's output, for the panel.
     */
    public static function summarizeOutput(string $output, string $fallback): string
    {
        $lines = collect(preg_split('/\R/', trim($output)) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values();

        $error = $lines->last(fn (string $line): bool => Str::contains($line, ['failed', 'error', 'exception'], ignoreCase: true));

        return Str::limit($error ?? $lines->last() ?? $fallback, 500);
    }
}
