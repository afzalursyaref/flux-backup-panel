<?php

use Afzalursyaref\FluxBackupPanel\Livewire\BackupPanel;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('keeps guests out', function () {
    $this->getJson(route('flux-backup-panel.index'))->assertUnauthorized();
    $this->getJson(route('flux-backup-panel.download', ['disk' => 'backup', 'path' => 'x.zip']))->assertUnauthorized();
});

it('forbids users without the view ability', function () {
    $this->actingAs($this->user(allowed: false))
        ->get(route('flux-backup-panel.index'))
        ->assertForbidden();

    $this->actingAs($this->user(allowed: false))
        ->get(route('flux-backup-panel.download', ['disk' => 'backup', 'path' => 'x.zip']))
        ->assertForbidden();
});

it('lets users with the view ability in', function () {
    $this->actingAs($this->user())
        ->get(route('flux-backup-panel.index'))
        ->assertOk();
});

it('only opens the default gate in the local environment', function () {
    $user = new GenericUser(['id' => 1, 'name' => 'Admin']);

    expect(Gate::forUser($user)->allows('viewBackupPanel'))->toBeFalse();

    app()->detectEnvironment(fn () => 'local');

    expect(Gate::forUser($user)->allows('viewBackupPanel'))->toBeTrue();
});

it('checks the abilities mapped in config', function () {
    config([
        'flux-backup-panel.abilities.view' => 'backups.read',
        'flux-backup-panel.abilities.create' => 'backups.create',
    ]);
    Gate::define('backups.read', fn () => true);
    Gate::define('backups.create', fn () => false);

    $user = new GenericUser(['id' => 3, 'name' => 'Reader']);

    Livewire::actingAs($user)
        ->withoutLazyLoading()
        ->test(BackupPanel::class)
        ->assertOk()
        ->call('runBackup')
        ->assertForbidden();
});

it('uses the configured route prefix and name', function () {
    expect(route('flux-backup-panel.index', absolute: false))->toBe('/backup-panel')
        ->and(route('flux-backup-panel.download', absolute: false))->toBe('/backup-panel/download');
});
