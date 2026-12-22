<?php

namespace Afzalursyaref\FluxBackupPanel\Enums;

/**
 * The heavy processes the panel runs on the queue.
 */
enum BackupProcess: string
{
    case Backup = 'backup';
    case Cleanup = 'cleanup';

    public function timeout(): int
    {
        return (int) config('flux-backup-panel.timeouts.'.$this->value, $this === self::Backup ? 1800 : 600);
    }
}
