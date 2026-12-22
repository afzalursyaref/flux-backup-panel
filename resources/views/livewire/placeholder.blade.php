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
    <x-flux-backup-panel::stat-panel :columns="4">
        @for ($i = 0; $i < 4; $i++)
            <div class="p-4 sm:p-5">
                <flux:skeleton.line class="h-4 w-24" />
                <flux:skeleton.line class="mt-3 h-6 w-20" />
            </div>
        @endfor
    </x-flux-backup-panel::stat-panel>
    <flux:card>
        <flux:skeleton.line class="h-40" />
    </flux:card>
</div>
