@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'cube',
    'tone' => 'zinc',
])

@php
    $toneClasses = match ($tone) {
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-600/10 dark:bg-emerald-400/10 dark:text-emerald-400 dark:ring-emerald-400/20',
        'red' => 'bg-red-50 text-red-600 ring-red-600/10 dark:bg-red-400/10 dark:text-red-400 dark:ring-red-400/20',
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-600/10 dark:bg-amber-400/10 dark:text-amber-400 dark:ring-amber-400/20',
        'blue' => 'bg-blue-50 text-blue-600 ring-blue-600/10 dark:bg-blue-400/10 dark:text-blue-400 dark:ring-blue-400/20',
        default => 'bg-zinc-50 text-zinc-500 ring-zinc-900/5 dark:bg-white/5 dark:text-zinc-400 dark:ring-white/10',
    };
@endphp

<div {{ $attributes->class('rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-zinc-900') }}>
    <div class="flex items-center justify-between gap-3">
        <div class="truncate text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</div>
        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg ring-1 ring-inset {{ $toneClasses }}">
            <flux:icon :name="$icon" variant="mini" class="size-4" />
        </div>
    </div>

    <div class="mt-3 truncate text-2xl font-semibold tracking-tight tabular-nums text-zinc-900 dark:text-white">{{ $value }}</div>

    @if ($hint)
        <div class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</div>
    @endif
</div>
