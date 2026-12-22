<?php

use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\Jobs\RunBackupJob;
use Afzalursyaref\FluxBackupPanel\Support\BackupSchedule;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

function scheduledEvents(): array
{
    $schedule = new Schedule;
    BackupSchedule::register($schedule);

    return collect($schedule->events())
        ->mapWithKeys(fn ($event) => [$event->description.'@'.$event->expression => $event])
        ->all();
}

it('schedules nothing unless enabled', function () {
    expect(scheduledEvents())->toBeEmpty();
});

it('schedules daily database, weekly full and daily cleanup when enabled', function () {
    config(['flux-backup-panel.schedule.enabled' => true]);

    expect(array_keys(scheduledEvents()))->toEqualCanonicalizing([
        BackupSchedule::DATABASE.'@0 2 * * *',
        BackupSchedule::FULL.'@30 2 * * 0',
        BackupSchedule::CLEANUP.'@0 3 * * *',
    ]);
});

it('skips tasks whose time is null', function () {
    config([
        'flux-backup-panel.schedule.enabled' => true,
        'flux-backup-panel.schedule.full_weekly.at' => null,
        'flux-backup-panel.schedule.cleanup_daily_at' => null,
    ]);

    expect(array_keys(scheduledEvents()))->toBe([BackupSchedule::DATABASE.'@0 2 * * *']);
});

it('marks a scheduled backup as running so the panel refuses another one', function () {
    Queue::fake();
    config(['flux-backup-panel.schedule.enabled' => true]);

    scheduledEvents()[BackupSchedule::DATABASE.'@0 2 * * *']->run(app());

    Queue::assertPushed(RunBackupJob::class, fn (RunBackupJob $job) => $job->type === BackupType::Database);
    expect(app(BackupState::class)->isRunning(BackupProcess::Backup))->toBeTrue()
        ->and(app(BackupState::class)->last(BackupProcess::Backup)['started_by'])->toBe('scheduler');
});

it('does not dispatch a scheduled backup while another one is queued or running', function () {
    Queue::fake();
    config(['flux-backup-panel.schedule.enabled' => true]);
    app(BackupState::class)->start(BackupProcess::Backup, 'Admin', 'only-db');

    scheduledEvents()[BackupSchedule::FULL.'@30 2 * * 0']->run(app());

    Queue::assertNothingPushed();
});

it('lets the weekly full backup win when both are due at the same time', function () {
    config([
        'flux-backup-panel.schedule.enabled' => true,
        'flux-backup-panel.schedule.full_weekly' => ['day' => 0, 'at' => '02:00'],
    ]);

    $database = scheduledEvents()[BackupSchedule::DATABASE.'@0 2 * * *'];

    Carbon::setTestNow(Carbon::parse('2026-12-20 02:00'));
    expect($database->filtersPass(app()))->toBeFalse();

    Carbon::setTestNow(Carbon::parse('2026-12-21 02:00'));
    expect($database->filtersPass(app()))->toBeTrue();
});
