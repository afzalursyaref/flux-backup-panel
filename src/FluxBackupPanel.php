<?php

namespace Afzalursyaref\FluxBackupPanel;

class FluxBackupPanel
{
    /**
     * The Gate ability configured for a panel action.
     *
     * "download" falls back to "view", so configs published before it
     * existed keep working.
     *
     * @param  'view'|'download'|'create'|'delete'|'cleanup'  $action
     */
    public static function ability(string $action): string
    {
        $ability = config("flux-backup-panel.abilities.{$action}");

        if ($ability === null && $action === 'download') {
            $ability = config('flux-backup-panel.abilities.view');
        }

        return (string) ($ability ?? 'viewBackupPanel');
    }

    /**
     * The configured page wrapper: false (none), true (padded container) or
     * "flux-main" (a <flux:main container> for Flux sidebar layouts).
     */
    public static function container(): bool|string
    {
        $container = config('flux-backup-panel.container', false);

        if ($container === 'flux-main') {
            return 'flux-main';
        }

        return filter_var($container, FILTER_VALIDATE_BOOL);
    }

    public static function routeName(string $name): string
    {
        return config('flux-backup-panel.route.name', 'flux-backup-panel.').$name;
    }
}
