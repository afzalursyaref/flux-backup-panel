{{-- One bordered panel for 2-4 stat cards, split by dividers. The dividers come from each item's
     left/top border shifted by 1px, so they stay tidy when the columns wrap on small screens. --}}
@props(['columns' => 4])

@php
    $columnClasses = match ((int) $columns) {
        2 => 'grid-cols-2',
        3 => 'grid-cols-1 sm:grid-cols-3',
        default => 'grid-cols-2 lg:grid-cols-4',
    };
@endphp

<div {{ $attributes->class('overflow-hidden rounded-xl border border-zinc-200 bg-white/60 dark:border-zinc-500/30 dark:bg-zinc-900/40') }}>
    <div class="-ml-px -mt-px grid {{ $columnClasses }} *:border-l *:border-t *:border-zinc-200 dark:*:border-white/10">
        {{ $slot }}
    </div>
</div>
