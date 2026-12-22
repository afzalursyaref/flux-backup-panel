@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'cube',
    // Colour the icon only when the number needs action: 'red' or 'amber'. Anything else stays neutral.
    'tone' => null,
])

@php
    $iconClasses = match ($tone) {
        'red' => 'text-red-600 dark:text-red-400',
        'amber' => 'text-amber-600 dark:text-amber-400',
        default => 'text-zinc-400',
    };
@endphp

{{-- Always inside <x-flux-backup-panel::stat-panel>, which draws the frame and the dividers. --}}
<div {{ $attributes->class('min-w-0 p-4 sm:p-5') }}>
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <flux:text size="sm" variant="subtle" class="truncate">{{ $label }}</flux:text>
            <flux:heading level="2" class="mt-1 truncate text-base! font-semibold! tabular-nums sm:text-xl!">{{ $value }}</flux:heading>
            @if ($hint)
                <flux:text variant="subtle" class="mt-0.5 truncate text-xs">{{ $hint }}</flux:text>
            @endif
        </div>
        <flux:icon :name="$icon" variant="mini" class="hidden shrink-0 sm:block {{ $iconClasses }}" />
    </div>
</div>
