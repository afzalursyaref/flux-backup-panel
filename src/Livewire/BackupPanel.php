<?php

namespace Afzalursyaref\FluxBackupPanel\Livewire;

use Afzalursyaref\FluxBackupPanel\BackupManager;
use Afzalursyaref\FluxBackupPanel\BackupState;
use Afzalursyaref\FluxBackupPanel\Enums\BackupProcess;
use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
use Afzalursyaref\FluxBackupPanel\FluxBackupPanel;
use Afzalursyaref\FluxBackupPanel\Jobs\RunBackupJob;
use Afzalursyaref\FluxBackupPanel\Jobs\RunCleanupJob;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Lazy]
class BackupPanel extends Component
{
    public string $jobType = 'all';

    public ?string $jobDisk = null;

    #[Locked]
    public ?string $deleteDisk = null;

    #[Locked]
    public ?string $deletePath = null;

    public function mount(): void
    {
        Gate::authorize(FluxBackupPanel::ability('view'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function statuses(): array
    {
        return app(BackupManager::class)->statuses();
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function backups(): array
    {
        return app(BackupManager::class)->backups();
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function disks(): array
    {
        return app(BackupManager::class)->disks();
    }

    /**
     * Built from the computed statuses and backups, so the disks are read once.
     *
     * @return array{total_backups: int, total_disks: int, healthy_disks: int, total_size_human: string, newest: ?array<string, mixed>}
     */
    #[Computed]
    public function summary(): array
    {
        $statuses = collect($this->statuses);

        return [
            'total_backups' => count($this->backups),
            'total_disks' => $statuses->count(),
            'healthy_disks' => $statuses->where('healthy', true)->count(),
            'total_size_human' => app(BackupManager::class)->humanFileSize((int) collect($this->backups)->sum('size')),
            'newest' => $this->backups[0] ?? null,
        ];
    }

    #[Computed]
    public function backupRunning(): bool
    {
        return app(BackupState::class)->isRunning(BackupProcess::Backup);
    }

    #[Computed]
    public function cleanupRunning(): bool
    {
        return app(BackupState::class)->isRunning(BackupProcess::Cleanup);
    }

    /**
     * @return array{backup: array<string, ?string>, cleanup: array<string, ?string>}
     */
    #[Computed]
    public function lastRuns(): array
    {
        $state = app(BackupState::class);

        return [
            'backup' => $state->last(BackupProcess::Backup),
            'cleanup' => $state->last(BackupProcess::Cleanup),
        ];
    }

    public function openRunModal(): void
    {
        Gate::authorize(FluxBackupPanel::ability('create'));

        $this->jobType = BackupType::Full->value;
        $this->jobDisk = null;
        $this->resetErrorBag();

        Flux::modal('flux-backup-panel-run')->show();
    }

    public function runBackup(): void
    {
        Gate::authorize(FluxBackupPanel::ability('create'));

        $data = $this->validate([
            'jobType' => ['required', Rule::in(BackupType::values())],
            'jobDisk' => ['nullable', 'string', Rule::in($this->disks)],
        ]);

        $type = BackupType::from($data['jobType']);

        if (! RunBackupJob::markStarted($type, $this->actorName())) {
            Flux::toast(__('flux-backup-panel::panel.toasts.backup_busy'), variant: 'warning');

            return;
        }

        RunBackupJob::dispatch($type, $data['jobDisk'] ?: null);

        $this->forgetComputed();

        Flux::modal('flux-backup-panel-run')->close();
        Flux::toast(
            __('flux-backup-panel::panel.toasts.backup_queued_text', ['type' => $type->label()]),
            heading: __('flux-backup-panel::panel.toasts.backup_queued'),
            variant: 'success',
        );
    }

    public function runCleanup(): void
    {
        Gate::authorize(FluxBackupPanel::ability('cleanup'));

        if (! RunCleanupJob::markStarted($this->actorName())) {
            Flux::toast(__('flux-backup-panel::panel.toasts.cleanup_busy'), variant: 'warning');

            return;
        }

        RunCleanupJob::dispatch();

        $this->forgetComputed();

        Flux::toast(
            __('flux-backup-panel::panel.toasts.cleanup_queued_text'),
            heading: __('flux-backup-panel::panel.toasts.cleanup_queued'),
            variant: 'success',
        );
    }

    public function refreshState(): void
    {
        $this->forgetComputed();
    }

    public function confirmDelete(string $disk, string $path): void
    {
        Gate::authorize(FluxBackupPanel::ability('delete'));

        $this->deleteDisk = $disk;
        $this->deletePath = $path;

        Flux::modal('flux-backup-panel-delete')->show();
    }

    public function deleteBackup(): void
    {
        Gate::authorize(FluxBackupPanel::ability('delete'));

        if ($this->deleteDisk === null || $this->deletePath === null) {
            return;
        }

        $deleted = app(BackupManager::class)->delete($this->deleteDisk, $this->deletePath);

        $this->cancelDelete();
        $this->forgetComputed();

        Flux::toast(
            $deleted ? __('flux-backup-panel::panel.toasts.deleted') : __('flux-backup-panel::panel.toasts.delete_failed'),
            variant: $deleted ? 'success' : 'danger',
        );
    }

    public function cancelDelete(): void
    {
        $this->deleteDisk = null;
        $this->deletePath = null;

        Flux::modal('flux-backup-panel-delete')->close();
    }

    public function placeholder(): View
    {
        return $this->withPageLayout(view('flux-backup-panel::livewire.placeholder'));
    }

    public function render(): View
    {
        return $this->withPageLayout(view('flux-backup-panel::livewire.backup-panel', [
            'pollInterval' => max(2, (int) config('flux-backup-panel.poll_interval', 8)),
        ]));
    }

    /**
     * Apply the configured layout and title. Only used when the component is
     * rendered as a full page; ignored when embedded in another view.
     */
    private function withPageLayout(View $view): View
    {
        $layout = config('flux-backup-panel.layout');

        if (is_string($layout) && $layout !== '') {
            $view->layout($layout);
        }

        return $view->title(__('flux-backup-panel::panel.title'));
    }

    private function actorName(): string
    {
        $user = auth()->user();

        return (string) ($user?->name ?? $user?->email ?? $user?->getAuthIdentifier() ?? __('flux-backup-panel::panel.someone'));
    }

    private function forgetComputed(): void
    {
        unset($this->statuses, $this->backups, $this->summary, $this->backupRunning, $this->cleanupRunning, $this->lastRuns);
    }
}
