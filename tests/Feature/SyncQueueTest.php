<?php

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Livewire\BackupPanel;
use Afzalursyaref\FluxBackupPanel\Support\ArtisanRunner;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('shows the failure on the page when a backup fails on a sync queue', function () {
    Storage::fake('backup');
    config(['queue.default' => 'sync']);

    $runner = $this->mock(ArtisanRunner::class);
    $runner->shouldReceive('call')->once()->andReturn(1);
    $runner->shouldReceive('output')->andReturn("Backup failed because: disk full.\n");

    Livewire::actingAs($this->user())
        ->withoutLazyLoading()
        ->test(BackupPanel::class)
        ->set('jobType', 'all')
        ->call('runBackup')
        ->assertOk()
        ->assertSee('The last backup failed')
        ->assertSee('Backup failed because: disk full.');

    expect(app(BackupState::class)->isRunning(BackupProcess::Backup))->toBeFalse();
});
