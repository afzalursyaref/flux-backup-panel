<?php

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('backup'));

it('streams a backup with download headers', function () {
    $contents = 'PK'.str_repeat("\0", 8192 * 2 + 7);
    $path = putBackup('db-2026-01-01-00-00-00.zip', $contents);

    $response = $this->actingAs($this->user())
        ->get(route('flux-backup-panel.download', ['disk' => 'backup', 'path' => $path]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/zip')
        ->assertHeader('Content-Length', (string) strlen($contents))
        ->assertDownload('db-2026-01-01-00-00-00.zip');

    expect($response->streamedContent())->toBe($contents);
});

it('returns 404 for files that are not backups', function () {
    Storage::disk('backup')->put('secret.txt', 'x');

    $this->actingAs($this->user())
        ->get(route('flux-backup-panel.download', ['disk' => 'backup', 'path' => 'secret.txt']))
        ->assertNotFound();

    $this->actingAs($this->user())
        ->get(route('flux-backup-panel.download', ['disk' => 'unknown', 'path' => 'x.zip']))
        ->assertNotFound();
});

it('requires disk and path', function () {
    $this->actingAs($this->user())
        ->getJson(route('flux-backup-panel.download'))
        ->assertUnprocessable();
});

it('checks the download ability, falling back to view', function () {
    $path = putBackup('db-2026-01-01-00-00-00.zip');
    $url = route('flux-backup-panel.download', ['disk' => 'backup', 'path' => $path]);
    $user = $this->user();

    config(['flux-backup-panel.abilities.download' => null]);
    $this->actingAs($user)->get($url)->assertOk();

    config(['flux-backup-panel.abilities.download' => 'backups.download']);
    Gate::define('backups.download', fn () => false);
    $this->actingAs($user)->get($url)->assertForbidden();
});
