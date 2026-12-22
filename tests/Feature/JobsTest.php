<?php

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\RunBackupJob;
use Afzalursyaref\FluxBackupPanel\Jobs\RunCleanupJob;
use Afzalursyaref\FluxBackupPanel\Support\ArtisanRunner;
use Illuminate\Support\Facades\Queue;
use Spatie\Backup\Events\BackupHasFailed;

function backupState(): BackupState
{
    return app(BackupState::class);
}

it('reads queue and timeout from config', function () {
    config([
        'flux-backup-panel.queue.connection' => 'database-backup',
        'flux-backup-panel.queue.name' => 'backup',
        'flux-backup-panel.timeouts.backup' => 900,
    ]);

    $job = new RunBackupJob;

    expect($job->connection)->toBe('database-backup')
        ->and($job->queue)->toBe('backup')
        ->and($job->timeout)->toBe(900)
        ->and($job->token)->not->toBe('');
});

it('leaves queue settings to the app when not configured', function () {
    $job = new RunCleanupJob;

    expect($job->connection)->toBeNull()->and($job->queue)->toBeNull();
});

it('launches a backup once and hands its token to the job', function () {
    Queue::fake();

    expect(RunBackupJob::launch(BackupType::Database, 'Admin', 'backup'))->toBeTrue()
        ->and(RunBackupJob::launch(BackupType::Full, 'Admin'))->toBeFalse();

    Queue::assertPushed(RunBackupJob::class, 1);
    Queue::assertPushed(RunBackupJob::class, fn (RunBackupJob $job) => $job->type === BackupType::Database
        && $job->disk === 'backup'
        && backupState()->store()->get('flux-backup-panel:backup:running') === $job->token);
});

it('runs backup:run with the type options and records success', function () {
    $this->mock(ArtisanRunner::class)->shouldReceive('call')->once()
        ->with('backup:run', Mockery::on(fn (array $p) => $p['--only-db'] === true
            && str_starts_with($p['--filename'], 'db-')
            && $p['--only-to-disk'] === 'backup'))
        ->andReturn(0);

    $token = backupState()->start(BackupProcess::Backup, 'Admin', 'only-db');
    app()->call([new RunBackupJob(BackupType::Database, 'backup', $token), 'handle']);

    $last = backupState()->last(BackupProcess::Backup);
    expect(backupState()->isRunning(BackupProcess::Backup))->toBeFalse()
        ->and($last['finished_at'])->not->toBeNull()
        ->and($last['warning'])->toBeNull()
        ->and($last['error'])->toBeNull();
});

it('records the error itself before the queue calls failed()', function () {
    $runner = $this->mock(ArtisanRunner::class);
    $runner->shouldReceive('call')->once()->andReturn(1);
    $runner->shouldReceive('output')->andReturn("Starting backup...\nBackup failed because: disk full.\n");

    $token = backupState()->start(BackupProcess::Backup, 'Admin');

    expect(fn () => app()->call([new RunBackupJob(token: $token), 'handle']))
        ->toThrow(RuntimeException::class, 'Backup failed because: disk full.');

    $last = backupState()->last(BackupProcess::Backup);
    expect(backupState()->isRunning(BackupProcess::Backup))->toBeFalse()
        ->and($last['finished_at'])->toBeNull()
        ->and($last['error'])->toBe('Backup failed because: disk full.');
});

it('shows the reason from spatie\'s failure event instead of a heading', function () {
    $runner = $this->mock(ArtisanRunner::class);
    $runner->shouldReceive('output')->andReturn("Error Output\n============\n");
    $runner->shouldReceive('call')->once()->andReturnUsing(function () {
        event(new BackupHasFailed(new Exception("The dump process failed.\n\nError Output\n============\nmysqldump: Access denied for user 'app'")));

        return 1;
    });

    expect(fn () => app()->call([new RunBackupJob, 'handle']))
        ->toThrow(RuntimeException::class, "The dump process failed. mysqldump: Access denied for user 'app'");
});

it('warns when a destination failed but the backup finished', function () {
    $this->mock(ArtisanRunner::class)->shouldReceive('call')->once()->andReturnUsing(function () {
        event(new BackupHasFailed(new Exception('Access denied to bucket'), 'backup', 'test-app'));

        return 0;
    });

    $token = backupState()->start(BackupProcess::Backup, 'Admin');
    app()->call([new RunBackupJob(token: $token), 'handle']);

    $last = backupState()->last(BackupProcess::Backup);
    expect($last['finished_at'])->not->toBeNull()
        ->and($last['error'])->toBeNull()
        ->and($last['warning'])->toBe('[backup] Access denied to bucket');
});

it('ignores failure events outside a panel run', function () {
    event(new BackupHasFailed(new Exception('someone else'), 'backup'));

    $this->mock(ArtisanRunner::class)->shouldReceive('call')->once()->andReturn(0);
    app()->call([new RunBackupJob, 'handle']);

    expect(backupState()->last(BackupProcess::Backup)['warning'])->toBeNull();
});

it('skips a backup while another one is executing, without touching its state', function () {
    $this->mock(ArtisanRunner::class)->shouldNotReceive('call');

    $running = backupState()->executionLock(BackupProcess::Backup, 'first');
    expect($running->get())->toBeTrue();
    backupState()->claim(BackupProcess::Backup, 'first');

    app()->call([new RunBackupJob(token: 'second'), 'handle']);

    expect(backupState()->isRunning(BackupProcess::Backup))->toBeTrue()
        ->and(backupState()->store()->get('flux-backup-panel:backup:running'))->toBe('first');
});

it('takes the running flag over when it expired while the job was queued', function () {
    $this->mock(ArtisanRunner::class)->shouldReceive('call')->once()->andReturnUsing(function () {
        expect(backupState()->store()->get('flux-backup-panel:backup:running'))->toBe('queued-job');

        return 0;
    });

    app()->call([new RunBackupJob(token: 'queued-job'), 'handle']);

    expect(backupState()->isRunning(BackupProcess::Backup))->toBeFalse();
});

it('never clears the running flag of another run', function () {
    $token = backupState()->start(BackupProcess::Backup, 'Admin');

    backupState()->release(BackupProcess::Backup, 'other');
    backupState()->fail(BackupProcess::Backup, 'other', 'late failure');

    expect(backupState()->isRunning(BackupProcess::Backup))->toBeTrue();

    backupState()->release(BackupProcess::Backup, $token);

    expect(backupState()->isRunning(BackupProcess::Backup))->toBeFalse();
});

it('records a failure and frees the panel when a sync launch fails', function () {
    $runner = $this->mock(ArtisanRunner::class);
    $runner->shouldReceive('call')->once()->andReturn(1);
    $runner->shouldReceive('output')->andReturn("Backup failed because: disk full.\n");

    expect(fn () => RunBackupJob::launch(BackupType::Full, 'Admin'))->toThrow(RuntimeException::class);

    expect(backupState()->isRunning(BackupProcess::Backup))->toBeFalse()
        ->and(backupState()->last(BackupProcess::Backup)['error'])->toBe('Backup failed because: disk full.');
});

it('turns a failed backup:clean into an error', function () {
    $runner = $this->mock(ArtisanRunner::class);
    $runner->shouldReceive('call')->once()->with('backup:clean', [])->andReturn(1);
    $runner->shouldReceive('output')->andReturn("Cleanup failed because: unreachable.\n");

    $token = backupState()->start(BackupProcess::Cleanup, 'Admin');

    expect(fn () => app()->call([new RunCleanupJob($token), 'handle']))->toThrow(RuntimeException::class, 'Cleanup failed because: unreachable.');
    expect(backupState()->isRunning(BackupProcess::Cleanup))->toBeFalse()
        ->and(backupState()->last(BackupProcess::Cleanup)['error'])->toBe('Cleanup failed because: unreachable.');
});

it('clears the previous error and warning when a new run starts', function () {
    $token = backupState()->start(BackupProcess::Backup, 'Admin');
    backupState()->finish(BackupProcess::Backup, $token, 'old warning');
    backupState()->fail(BackupProcess::Backup, $token, 'old error');

    backupState()->start(BackupProcess::Backup, 'Admin');

    expect(backupState()->last(BackupProcess::Backup)['error'])->toBeNull()
        ->and(backupState()->last(BackupProcess::Backup)['warning'])->toBeNull();
});
