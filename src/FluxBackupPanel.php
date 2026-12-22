<?php

namespace Afzalursyaref\FluxBackupPanel;

class FluxBackupPanel
{
    /**
     * The Gate ability configured for a panel action.
     *
     * @param  'view'|'create'|'delete'|'cleanup'  $action
     */
    public static function ability(string $action): string
    {
        return (string) config("flux-backup-panel.abilities.{$action}", 'viewBackupPanel');
    }

    public static function routeName(string $name): string
    {
        return config('flux-backup-panel.route.name', 'flux-backup-panel.').$name;
    }
}
