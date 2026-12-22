<?php

use Afzalursyaref\FluxBackupPanel\BackupManager;
use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\RunBackupJob;
use Afzalursyaref\FluxBackupPanel\Support\FailureRecorder;

it('maps each backup type to a filename prefix and command options', function () {
    expect(BackupType::Full->prefix())->toBe('full-')
        ->and(BackupType::Database->prefix())->toBe('db-')
        ->and(BackupType::Files->prefix())->toBe('files-')
        ->and(BackupType::Full->commandOptions())->toBe([])
        ->and(BackupType::Database->commandOptions())->toBe(['--only-db' => true])
        ->and(BackupType::Files->commandOptions())->toBe(['--only-files' => true]);
});

it('detects the type from a filename', function (string $filename, ?BackupType $expected) {
    expect(BackupType::fromFilename($filename))->toBe($expected);
})->with([
    ['full-2026-01-01-00-00-00.zip', BackupType::Full],
    ['db-2026-01-01-00-00-00.zip', BackupType::Database],
    ['files-2026-01-01-00-00-00.zip', BackupType::Files],
    ['2026-01-01-00-00-00.zip', null],
]);

it('detects the type when the app sets a filename prefix', function () {
    config(['backup.backup.destination.filename_prefix' => 'myapp-']);

    expect(BackupType::fromFilename('myapp-files-2026-01-01-00-00-00.zip'))->toBe(BackupType::Files)
        ->and(BackupType::fromFilename('db-2026-01-01-00-00-00.zip'))->toBe(BackupType::Database)
        ->and(BackupType::fromFilename('myapp-2026-01-01-00-00-00.zip'))->toBeNull();
});

it('formats file sizes without the intl extension', function (int $bytes, string $expected) {
    expect(app(BackupManager::class)->humanFileSize($bytes))->toBe($expected);
})->with([
    [0, '0 B'],
    [-5, '0 B'],
    [7, '7 B'],
    [292557, '285.7 KB'],
    [42215342, '40.26 MB'],
]);

it('keeps the most useful line of a failed command output', function () {
    $output = "Starting backup...\nDumping database...\nBackup failed because: disk full.\n";

    expect(RunBackupJob::summarizeOutput($output, 'fallback'))->toBe('Backup failed because: disk full.')
        ->and(RunBackupJob::summarizeOutput("only line\n", 'fallback'))->toBe('only line')
        ->and(RunBackupJob::summarizeOutput('', 'fallback'))->toBe('fallback');
});

it('keeps the real reason of a failed database dump', function () {
    $dumpFailed = "The dump process failed with a non-successful exit code.\nExitcode\n========\n127: Command not found\n\nOutput\n======\n<no output>\n\nError Output\n============\nsh: mysqldump: command not found";
    $output = "Starting backup...\nDumping database testing...\nBackup failed because: {$dumpFailed}.\n#0 /app/vendor/spatie/BackupJob.php(201): run()\n#1 {main}\nBackup failed because: {$dumpFailed}.\n";

    expect(RunBackupJob::summarizeOutput($output, 'fallback'))
        ->toBe('Backup failed because: The dump process failed with a non-successful exit code. 127: Command not found sh: mysqldump: command not found.')
        ->and(FailureRecorder::clean($dumpFailed))
        ->toBe('The dump process failed with a non-successful exit code. 127: Command not found sh: mysqldump: command not found');
});
