<?php

use Afzalursyaref\FluxBackupPanel\BackupManager;
use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\RunBackupJob;
use Afzalursyaref\FluxBackupPanel\Jobs\RunCleanupJob;
use Afzalursyaref\FluxBackupPanel\Livewire\BackupPanel;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('backup');
    Queue::fake();
});

function panel(?object $user = null)
{
    return Livewire::actingAs($user ?? test()->user())
        ->withoutLazyLoading()
        ->test(BackupPanel::class);
}

it('shows the KPI cards and the backup files with their types', function () {
    putBackup('db-2026-01-01-00-00-00.zip', str_repeat('a', 2048));
    putBackup('full-2026-01-02-00-00-00.zip', str_repeat('a', 1024));
    putBackup('2026-01-03-00-00-00.zip');

    panel()
        ->assertSee('Backups')
        ->assertSee('db-2026-01-01-00-00-00.zip')
        ->assertSee('full-2026-01-02-00-00-00.zip')
        ->assertSee('Files + database')
        ->assertSee('Other')
        ->assertSee('3 KB');
});

it('lists backups newest first', function () {
    $older = putBackup('db-older.zip');
    touch(Storage::disk('backup')->path($older), now()->subDay()->getTimestamp());
    putBackup('db-newer.zip');

    $files = array_column(app(BackupManager::class)->backups(), 'filename');

    expect($files)->toBe(['db-newer.zip', 'db-older.zip']);
});

it('queues a backup of the chosen type and marks it as running', function () {
    panel()
        ->call('openRunModal')
        ->set('jobType', 'only-db')
        ->call('runBackup')
        ->assertHasNoErrors();

    Queue::assertPushed(RunBackupJob::class, fn (RunBackupJob $job) => $job->type === BackupType::Database && $job->disk === null);

    $state = app(BackupState::class);
    expect($state->isRunning(BackupProcess::Backup))->toBeTrue()
        ->and($state->last(BackupProcess::Backup)['started_by'])->toBe('Admin')
        ->and($state->last(BackupProcess::Backup)['type'])->toBe('only-db');
});

it('refuses a second backup while one is running', function () {
    RunBackupJob::markStarted(BackupType::Full, 'scheduler');

    panel()->set('jobType', 'all')->call('runBackup');

    Queue::assertNothingPushed();
});

it('validates the backup type and the destination disk', function () {
    panel()
        ->set('jobType', 'everything')
        ->call('runBackup')
        ->assertHasErrors('jobType');

    panel()
        ->set('jobType', 'all')
        ->set('jobDisk', 'not-a-destination')
        ->call('runBackup')
        ->assertHasErrors('jobDisk');

    Queue::assertNothingPushed();
});

it('queues a cleanup once', function () {
    panel()->call('runCleanup');
    panel()->call('runCleanup');

    Queue::assertPushed(RunCleanupJob::class, 1);
    expect(app(BackupState::class)->isRunning(BackupProcess::Cleanup))->toBeTrue();
});

it('deletes a listed backup after confirmation', function () {
    $path = putBackup('db-2026-01-01-00-00-00.zip');

    panel()
        ->call('confirmDelete', 'backup', $path)
        ->assertSet('deletePath', $path)
        ->call('deleteBackup')
        ->assertSet('deletePath', null);

    Storage::disk('backup')->assertMissing($path);
});

it('does not let the browser change the file to delete', function () {
    panel()->set('deletePath', 'other.zip');
})->throws(CannotUpdateLockedPropertyException::class);

it('never deletes or finds files outside the backup list', function () {
    Storage::disk('backup')->put('secret.txt', 'x');
    $path = putBackup('db-2026-01-01-00-00-00.zip');
    $manager = app(BackupManager::class);

    expect($manager->find('backup', 'test-app/../secret.txt'))->toBeNull()
        ->and($manager->find('backup', 'secret.txt'))->toBeNull()
        ->and($manager->find('local', $path))->toBeNull()
        ->and($manager->delete('backup', 'secret.txt'))->toBeFalse();

    Storage::disk('backup')->assertExists('secret.txt');
});

it('escapes file names in the delete button', function () {
    $path = putBackup("db-it's-\"quoted\".zip");

    panel()->assertSeeHtml('confirmDelete('.e(Js::from('backup')).', '.e(Js::from($path)).')');
});

it('shows the last failure until the next run', function () {
    app(BackupState::class)->fail(BackupProcess::Backup, 'Backup failed because: disk full.');

    panel()->assertSee('The last backup failed')->assertSee('Backup failed because: disk full.');
});

it('speaks Indonesian when the app locale is id', function () {
    app()->setLocale('id');

    panel()->assertSee('Backup Data')->assertSee('Riwayat Backup');
});

it('keeps the polling element only while a process runs', function () {
    panel()->assertDontSeeHtml('wire:poll');

    RunCleanupJob::markStarted('Admin');

    panel()->assertSeeHtml('wire:poll.8s="refreshState"');
});
