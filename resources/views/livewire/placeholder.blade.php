@php($container = \Afzalursyaref\FluxBackupPanel\FluxBackupPanel::container())
@php($isFluxMain = in_array($container, ['flux-main', 'flux-main-container'], true))
{{-- "flux-main": the root itself is the Flux main area (as flux:main would render it). A wrapper would become Flux's grid and push the panel below the sidebar. --}}
<div @class([
    'space-y-6',
    'mx-auto w-full max-w-7xl p-4 sm:p-6 lg:p-8' => $container === true,
    '[grid-area:main] p-6 lg:p-8 [[data-flux-container]_&]:px-0' => $isFluxMain,
    'mx-auto w-full [:where(&)]:max-w-7xl' => $container === 'flux-main-container',
]) @if ($isFluxMain) data-flux-main @endif>
    <div class="space-y-2">
        <flux:skeleton.line class="h-7 w-48" />
        <flux:skeleton.line class="h-4 w-96 max-w-full" />
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @for ($i = 0; $i < 4; $i++)
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-zinc-900">
                <flux:skeleton.line class="h-4 w-24" />
                <flux:skeleton.line class="mt-4 h-7 w-20" />
            </div>
        @endfor
    </div>
    <flux:card>
        <flux:skeleton.line class="h-40" />
    </flux:card>
</div>
