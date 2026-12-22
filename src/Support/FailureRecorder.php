<?php

namespace Afzalursyaref\FluxBackupPanel\Support;

use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;
use Spatie\Backup\Events\CleanupHasFailed;

/**
 * Collects spatie's failure events while a panel job runs a command, so the
 * panel can show the real reason of a failure, and the destinations that
 * failed while others succeeded ("continue_on_failure").
 */
class FailureRecorder
{
    private bool $recording = false;

    /** @var list<array{disk: ?string, message: string}> */
    private array $failures = [];

    public function begin(): void
    {
        $this->recording = true;
        $this->failures = [];
    }

    public function record(BackupHasFailed|CleanupHasFailed $event): void
    {
        if (! $this->recording) {
            return;
        }

        $this->failures[] = [
            'disk' => $event->diskName,
            'message' => self::clean($event->exception->getMessage()),
        ];
    }

    /**
     * A destination that succeeded (for example on a retry) is no longer a
     * failure of this run.
     */
    public function recordSuccess(BackupWasSuccessful $event): void
    {
        if (! $this->recording) {
            return;
        }

        $this->failures = array_values(array_filter(
            $this->failures,
            fn (array $failure): bool => $failure['disk'] !== $event->diskName,
        ));
    }

    /**
     * @return list<array{disk: ?string, message: string}>
     */
    public function end(): array
    {
        $failures = $this->failures;

        $this->recording = false;
        $this->failures = [];

        return $failures;
    }

    /**
     * Turn a multi-line message (such as db-dumper's "Exitcode / Output /
     * Error Output" report) into one readable line: drop the headings, their
     * "====" underlines, empty sections and stack trace lines.
     */
    public static function clean(string $message): string
    {
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R/', $message) ?: []),
            fn (string $line): bool => $line !== '',
        ));

        $kept = [];

        foreach ($lines as $index => $line) {
            $isUnderline = preg_match('/^[=\-]{3,}$/', $line) === 1;
            $isHeading = preg_match('/^[=\-]{3,}$/', $lines[$index + 1] ?? '') === 1;
            $isEmptySection = in_array($line, ['<no output>', '<no exit text>'], true);
            $isTrace = preg_match('/^#\d+ /', $line) === 1;

            if (! $isUnderline && ! $isHeading && ! $isEmptySection && ! $isTrace) {
                $kept[] = $line;
            }
        }

        return implode(' ', $kept);
    }
}
