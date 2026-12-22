<?php

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\RunBackupJob;
use Afzalursyaref\FluxBackupPanel\Jobs\RunCleanupJob;
use Afzalursyaref\FluxBackupPanel\Support\ArtisanRunner;
use Illuminate\Cache\FileStore;

it('uses one unique key for every backup type', function () {
    expect((new RunBackupJob(BackupType::Full))->uniqueId())
        ->toBe((new RunBackupJob(BackupType::Database))->uniqueId())
        ->toBe((new RunBackupJob(BackupType::Files))->uniqueId())
        ->and((new RunCleanupJob)->uniqueId())->not->toBe((new RunBackupJob)->uniqueId());
});

it('reads queue, timeout and cache store from config', function () {
    config([
        'flux-backup-panel.queue.connection' => 'database-backup',
        'flux-backup-panel.queue.name' => 'backup',
        'flux-backup-panel.timeouts.backup' => 900,
        'flux-backup-panel.cache.store' => 'file',
    ]);

    $job = new RunBackupJob;

    expect($job->connection)->toBe('database-backup')
        ->and($job->queue)->toBe('backup')
        ->and($job->timeout)->toBe(900)
        ->and($job->uniqueFor)->toBe(900)
        ->and($job->uniqueVia()->getStore())->toBeInstanceOf(FileStore::class);
});

it('leaves queue settings to the app when not configured', function () {
    $job = new RunCleanupJob;

    expect($job->connection)->toBeNull()->and($job->queue)->toBeNull();
});

it('runs backup:run with the type options and records success', function () {
    $this->mock(ArtisanRunner::class)->shouldReceive('call')->once()
        ->with('backup:run', Mockery::on(fn (array $p) => $p['--only-db'] === true
            && str_starts_with($p['--filename'], 'db-')
            && $p['--only-to-disk'] === 'backup'))
        ->andReturn(0);

    RunBackupJob::markStarted(BackupType::Database, 'Admin');
    app()->call([new RunBackupJob(BackupType::Database, 'backup'), 'handle']);

    $state = app(BackupState::class);
    expect($state->isRunning(BackupProcess::Backup))->toBeFalse()
        ->and($state->last(BackupProcess::Backup)['finished_at'])->not->toBeNull()
        ->and($state->last(BackupProcess::Backup)['error'])->toBeNull();
});

it('turns a failed backup:run into an error the panel shows', function () {
    $runner = $this->mock(ArtisanRunner::class);
    $runner->shouldReceive('call')->once()->andReturn(1);
    $runner->shouldReceive('output')->andReturn("Starting backup...\nBackup failed because: disk full.\n");

    RunBackupJob::markStarted(BackupType::Full, 'Admin');
    $job = new RunBackupJob;

    expect(fn () => app()->call([$job, 'handle']))->toThrow(RuntimeException::class, 'Backup failed because: disk full.');

    $job->failed(new RuntimeException('Backup failed because: disk full.'));

    $last = app(BackupState::class)->last(BackupProcess::Backup);
    expect(app(BackupState::class)->isRunning(BackupProcess::Backup))->toBeFalse()
        ->and($last['finished_at'])->toBeNull()
        ->and($last['error'])->toBe('Backup failed because: disk full.');
});

it('turns a failed backup:clean into an error', function () {
    $runner = $this->mock(ArtisanRunner::class);
    $runner->shouldReceive('call')->once()->with('backup:clean', [])->andReturn(1);
    $runner->shouldReceive('output')->andReturn("Cleanup failed because: unreachable.\n");

    expect(fn () => app()->call([new RunCleanupJob, 'handle']))->toThrow(RuntimeException::class, 'Cleanup failed because: unreachable.');
    expect(app(BackupState::class)->isRunning(BackupProcess::Cleanup))->toBeFalse();
});

it('clears the previous error when a new run starts', function () {
    $state = app(BackupState::class);
    $state->fail(BackupProcess::Backup, 'old error');

    RunBackupJob::markStarted(BackupType::Full, 'Admin');

    expect($state->last(BackupProcess::Backup)['error'])->toBeNull();
});
