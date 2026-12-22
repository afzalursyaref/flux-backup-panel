<?php

namespace Afzalursyaref\FluxBackupPanel\Enums;

enum BackupType: string
{
    case Full = 'all';
    case Database = 'only-db';
    case Files = 'only-files';

    /**
     * Filename prefix, so the panel can tell backup types apart.
     */
    public function prefix(): string
    {
        return match ($this) {
            self::Full => 'full-',
            self::Database => 'db-',
            self::Files => 'files-',
        };
    }

    /**
     * Options passed to the backup:run command.
     *
     * @return array<string, bool>
     */
    public function commandOptions(): array
    {
        return match ($this) {
            self::Full => [],
            self::Database => ['--only-db' => true],
            self::Files => ['--only-files' => true],
        };
    }

    public function label(): string
    {
        return __('flux-backup-panel::panel.types.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Full => 'emerald',
            self::Database => 'blue',
            self::Files => 'purple',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Full => 'circle-stack',
            self::Database => 'server',
            self::Files => 'document-duplicate',
        };
    }

    /**
     * Detect the type from a backup filename. Null means a file made outside
     * the panel (for example a plain backup:run), shown as "Other".
     */
    public static function fromFilename(string $filename): ?self
    {
        foreach (self::cases() as $type) {
            if (str_starts_with($filename, $type->prefix())) {
                return $type;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
