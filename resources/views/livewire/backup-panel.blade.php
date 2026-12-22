@php
    use Afzalursyaref\FluxBackupPanel\Enums\BackupType;
    use Afzalursyaref\FluxBackupPanel\FluxBackupPanel;
    use Illuminate\Support\Facades\Gate;
    use Illuminate\Support\Js;

    $summary = $this->summary;
    $allHealthy = $summary['total_disks'] > 0 && $summary['healthy_disks'] === $summary['total_disks'];
    $diskHint = match (true) {
        $summary['total_disks'] === 0 => __('flux-backup-panel::panel.stats.healthy_disks_none'),
        $allHealthy => __('flux-backup-panel::panel.stats.healthy_disks_ok'),
        default => __('flux-backup-panel::panel.stats.healthy_disks_problem'),
    };
    $lastBackup = $this->lastRuns['backup'];
    $lastCleanup = $this->lastRuns['cleanup'];
    $canCreate = Gate::allows(FluxBackupPanel::ability('create'));
    $canDelete = Gate::allows(FluxBackupPanel::ability('delete'));
    $canCleanup = Gate::allows(FluxBackupPanel::ability('cleanup'));
    $canDownload = Gate::allows(FluxBackupPanel::ability('download'));
    $container = FluxBackupPanel::container();
@endphp

@php($isFluxMain = in_array($container, ['flux-main', 'flux-main-container'], true))
{{-- "flux-main": the root itself is the Flux main area (as flux:main would render it). A wrapper would become Flux's grid and push the panel below the sidebar. --}}
<div @class([
    'space-y-6',
    'mx-auto w-full max-w-7xl p-4 sm:p-6 lg:p-8' => $container === true,
    '[grid-area:main] p-6 lg:p-8 [[data-flux-container]_&]:px-0' => $isFluxMain,
    'mx-auto w-full [:where(&)]:max-w-7xl' => $container === 'flux-main-container',
]) @if ($isFluxMain) data-flux-main @endif>
    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading level="1" size="xl">{{ __('flux-backup-panel::panel.title') }}</flux:heading>
            <flux:text class="mt-1" size="sm">{{ __('flux-backup-panel::panel.description') }}</flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="refreshState" wire:target="refreshState">
                {{ __('flux-backup-panel::panel.actions.refresh') }}
            </flux:button>

            @if ($canCleanup)
                <flux:button size="sm" variant="ghost" icon="trash" wire:click="runCleanup" wire:target="runCleanup" :disabled="$this->cleanupRunning">
                    {{ $this->cleanupRunning ? __('flux-backup-panel::panel.actions.cleanup_running') : __('flux-backup-panel::panel.actions.cleanup') }}
                </flux:button>
            @endif

            @if ($canCreate)
                <flux:button size="sm" variant="primary" icon="cloud-arrow-up" wire:click="openRunModal" :disabled="$this->backupRunning">
                    {{ $this->backupRunning ? __('flux-backup-panel::panel.actions.backup_running') : __('flux-backup-panel::panel.actions.backup') }}
                </flux:button>
            @endif
        </div>
    </div>

    {{-- Banners --}}
    @if ($this->backupRunning)
        <flux:callout variant="warning" icon="bolt">
            <flux:callout.heading>{{ __('flux-backup-panel::panel.banners.backup_running') }}</flux:callout.heading>
            <flux:callout.text>{{ __('flux-backup-panel::panel.banners.backup_running_text') }}</flux:callout.text>
        </flux:callout>
    @elseif ($lastBackup['error'])
        <flux:callout variant="danger" icon="x-circle">
            <flux:callout.heading>{{ __('flux-backup-panel::panel.banners.backup_failed') }}</flux:callout.heading>
            <flux:callout.text>{{ $lastBackup['error'] }}</flux:callout.text>
        </flux:callout>
    @elseif ($lastBackup['warning'])
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('flux-backup-panel::panel.banners.backup_partial') }}</flux:callout.heading>
            <flux:callout.text>{{ $lastBackup['warning'] }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($this->cleanupRunning)
        <flux:callout variant="warning" icon="trash">
            <flux:callout.heading>{{ __('flux-backup-panel::panel.banners.cleanup_running') }}</flux:callout.heading>
            <flux:callout.text>{{ __('flux-backup-panel::panel.banners.cleanup_running_text') }}</flux:callout.text>
        </flux:callout>
    @elseif ($lastCleanup['error'])
        <flux:callout variant="danger" icon="x-circle">
            <flux:callout.heading>{{ __('flux-backup-panel::panel.banners.cleanup_failed') }}</flux:callout.heading>
            <flux:callout.text>{{ $lastCleanup['error'] }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($this->backupRunning || $this->cleanupRunning)
        <div wire:poll.{{ $pollInterval }}s="poll" class="hidden"></div>
    @endif

    {{-- KPI --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-flux-backup-panel::stat-card
            :label="__('flux-backup-panel::panel.stats.total_backups')"
            :value="number_format($summary['total_backups'])"
            :hint="__('flux-backup-panel::panel.stats.total_backups_hint')"
            icon="archive-box"
        />
        <x-flux-backup-panel::stat-card
            :label="__('flux-backup-panel::panel.stats.healthy_disks')"
            :value="$summary['healthy_disks'].' / '.$summary['total_disks']"
            :hint="$diskHint"
            :icon="$allHealthy ? 'shield-check' : 'shield-exclamation'"
            :tone="$allHealthy ? 'emerald' : 'red'"
        />
        <x-flux-backup-panel::stat-card
            :label="__('flux-backup-panel::panel.stats.total_size')"
            :value="$summary['total_size_human']"
            :hint="__('flux-backup-panel::panel.stats.total_size_hint')"
            icon="circle-stack"
            tone="blue"
        />
        <x-flux-backup-panel::stat-card
            :label="__('flux-backup-panel::panel.stats.newest')"
            :value="$summary['newest']['date_human'] ?? '—'"
            :hint="$summary['newest'] ? $summary['newest']['date'].' · '.$summary['newest']['size_human'] : __('flux-backup-panel::panel.stats.newest_none')"
            icon="clock"
        />
    </div>

    {{-- Destinations --}}
    @if (count($this->statuses) > 0)
        <div class="space-y-3">
            <flux:heading level="2" size="lg">{{ __('flux-backup-panel::panel.destinations.heading') }}</flux:heading>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($this->statuses as $status)
                    <div wire:key="destination-{{ $status['disk'] }}-{{ md5($status['name']) }}">
                    <flux:card class="h-full space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <flux:icon name="circle-stack" variant="mini" class="size-4 text-zinc-400" />
                                    <flux:heading level="3">{{ $status['disk'] }}</flux:heading>
                                </div>
                                <flux:text size="sm" class="mt-0.5 truncate font-mono">{{ $status['name'] }}</flux:text>
                            </div>

                            @if ($status['healthy'])
                                <flux:badge color="emerald" size="sm" icon="check-circle">{{ __('flux-backup-panel::panel.destinations.healthy') }}</flux:badge>
                            @else
                                <flux:badge color="red" size="sm" icon="exclamation-triangle">{{ __('flux-backup-panel::panel.destinations.unhealthy') }}</flux:badge>
                            @endif
                        </div>

                        <dl class="grid grid-cols-3 gap-3">
                            <div>
                                <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('flux-backup-panel::panel.destinations.amount') }}</dt>
                                <dd class="mt-0.5 font-semibold tabular-nums text-zinc-900 dark:text-white">{{ number_format($status['amount']) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('flux-backup-panel::panel.destinations.size') }}</dt>
                                <dd class="mt-0.5 font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $status['used_storage_human'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('flux-backup-panel::panel.destinations.newest') }}</dt>
                                <dd class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-white">{{ $status['newest_age_human'] ?? '—' }}</dd>
                            </div>
                        </dl>

                        @if (count($status['failures']) > 0)
                            <div class="rounded-lg border border-red-200 bg-red-50 p-3 dark:border-red-400/20 dark:bg-red-400/10">
                                <div class="text-xs font-semibold text-red-700 dark:text-red-300">{{ __('flux-backup-panel::panel.destinations.failed_checks') }}</div>
                                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs text-red-700 dark:text-red-300">
                                    @foreach ($status['failures'] as $failure)
                                        <li><span class="font-mono">{{ $failure['check'] }}</span> — {{ $failure['message'] }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($status['connection_error'])
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-700 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-300">
                                {{ __('flux-backup-panel::panel.destinations.connection_error', ['message' => $status['connection_error']]) }}
                            </div>
                        @endif
                    </flux:card>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Last activity --}}
    @if ($lastBackup['started_at'] || $lastCleanup['started_at'])
        <div class="grid grid-cols-1 gap-4 rounded-xl border border-zinc-200 bg-zinc-50 p-4 text-sm sm:grid-cols-2 dark:border-white/10 dark:bg-white/5">
            @foreach (['backup' => $lastBackup, 'cleanup' => $lastCleanup] as $process => $run)
                @if ($run['started_at'])
                    <div wire:key="activity-{{ $process }}">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('flux-backup-panel::panel.activity.'.$process) }}</div>
                        <div class="mt-0.5 font-medium text-zinc-900 dark:text-white">{{ $run['started_at'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ __('flux-backup-panel::panel.activity.by', ['name' => $run['started_by'] ?? __('flux-backup-panel::panel.someone')]) }}
                            @if ($run['type'] && BackupType::tryFrom($run['type']))
                                · {{ BackupType::from($run['type'])->label() }}
                            @endif
                        </div>
                        @if ($run['finished_at'])
                            <div class="mt-0.5 text-xs text-emerald-600 dark:text-emerald-400">{{ __('flux-backup-panel::panel.activity.finished', ['date' => $run['finished_at']]) }}</div>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    {{-- Files --}}
    <flux:card class="relative space-y-4">
        <div wire:loading.flex wire:target="refreshState,deleteBackup,runBackup,runCleanup" class="absolute inset-0 z-10 items-center justify-center rounded-xl bg-white/70 dark:bg-zinc-900/70">
            <div class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                <flux:icon.loading class="size-5" />
                {{ __('flux-backup-panel::panel.table.processing') }}
            </div>
        </div>

        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <flux:heading level="2" size="lg">{{ __('flux-backup-panel::panel.table.heading') }}</flux:heading>
            <flux:text size="sm">{{ trans_choice('flux-backup-panel::panel.table.count', count($this->backups), ['count' => count($this->backups)]) }}</flux:text>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('flux-backup-panel::panel.table.file') }}</flux:table.column>
                <flux:table.column>{{ __('flux-backup-panel::panel.table.type') }}</flux:table.column>
                <flux:table.column>{{ __('flux-backup-panel::panel.table.disk') }}</flux:table.column>
                <flux:table.column>{{ __('flux-backup-panel::panel.table.date') }}</flux:table.column>
                <flux:table.column align="end">{{ __('flux-backup-panel::panel.table.size') }}</flux:table.column>
                <flux:table.column align="end">{{ __('flux-backup-panel::panel.table.actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->backups as $backup)
                    <flux:table.row :key="'backup-'.$backup['disk'].'-'.md5($backup['path'])">
                        <flux:table.cell>
                            <span class="font-mono text-xs">{{ $backup['filename'] }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($backup['type'])
                                <flux:badge size="sm" :color="$backup['type']->color()" :icon="$backup['type']->icon()">{{ $backup['type']->label() }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="zinc" icon="archive-box">{{ __('flux-backup-panel::panel.types.other') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="zinc">{{ $backup['disk'] }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="text-sm">{{ $backup['date'] }}</div>
                            <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $backup['date_human'] }}</div>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <span class="text-sm tabular-nums">{{ $backup['size_human'] }}</span>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex items-center justify-end gap-1">
                                @if ($canDownload)
                                    <flux:button
                                        size="xs"
                                        variant="ghost"
                                        icon="arrow-down-tray"
                                        :href="route(FluxBackupPanel::routeName('download'), ['disk' => $backup['disk'], 'path' => $backup['path']])"
                                    >
                                        {{ __('flux-backup-panel::panel.actions.download') }}
                                    </flux:button>
                                @endif

                                @if ($canDelete)
                                    <flux:button
                                        size="xs"
                                        variant="ghost"
                                        icon="trash"
                                        class="text-red-600! dark:text-red-400!"
                                        wire:click="confirmDelete({{ Js::from($backup['disk']) }}, {{ Js::from($backup['path']) }})"
                                    >
                                        {{ __('flux-backup-panel::panel.actions.delete') }}
                                    </flux:button>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6">
                            <div class="py-10 text-center">
                                <flux:icon name="archive-box-x-mark" class="mx-auto size-10 text-zinc-300 dark:text-zinc-600" />
                                <flux:text class="mt-2">{{ __('flux-backup-panel::panel.table.empty') }}</flux:text>
                                @if ($canCreate)
                                    <flux:button size="sm" variant="primary" icon="cloud-arrow-up" class="mt-4" wire:click="openRunModal">
                                        {{ __('flux-backup-panel::panel.actions.backup_first') }}
                                    </flux:button>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    {{-- Run modal --}}
    @if ($canCreate)
        <flux:modal name="flux-backup-panel-run" class="md:w-lg">
            <form wire:submit="runBackup" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('flux-backup-panel::panel.run_modal.heading') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('flux-backup-panel::panel.run_modal.text') }}</flux:text>
                </div>

                <flux:radio.group wire:model="jobType" :label="__('flux-backup-panel::panel.run_modal.type')">
                    @foreach (BackupType::cases() as $type)
                        <flux:radio
                            :value="$type->value"
                            :label="__('flux-backup-panel::panel.run_modal.'.$type->value)"
                            :description="__('flux-backup-panel::panel.run_modal.'.$type->value.'_description')"
                        />
                    @endforeach
                </flux:radio.group>

                @if (count($this->disks) > 1)
                    <flux:select wire:model="jobDisk" :label="__('flux-backup-panel::panel.run_modal.disk')">
                        <flux:select.option value="">{{ __('flux-backup-panel::panel.run_modal.all_disks') }}</flux:select.option>
                        @foreach ($this->disks as $disk)
                            <flux:select.option :value="$disk">{{ $disk }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif

                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('flux-backup-panel::panel.actions.cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="cloud-arrow-up">{{ __('flux-backup-panel::panel.actions.run') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    {{-- Delete modal --}}
    @if ($canDelete)
        <flux:modal name="flux-backup-panel-delete" class="md:w-96">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('flux-backup-panel::panel.delete_modal.heading') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('flux-backup-panel::panel.delete_modal.text') }}</flux:text>
                </div>

                @if ($deletePath)
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-white/10 dark:bg-white/5">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('flux-backup-panel::panel.delete_modal.file') }}</div>
                        <div class="mt-1 break-all font-mono text-xs">{{ basename($deletePath) }}</div>
                        <flux:badge size="sm" color="zinc" class="mt-2">{{ $deleteDisk }}</flux:badge>
                    </div>
                @endif

                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:button variant="ghost" wire:click="cancelDelete">{{ __('flux-backup-panel::panel.actions.cancel') }}</flux:button>
                    <flux:button variant="danger" icon="trash" wire:click="deleteBackup">{{ __('flux-backup-panel::panel.actions.delete_permanently') }}</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
