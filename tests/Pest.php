<?php

use Afzalursyaref\FluxBackupPanel\Tests\TestCase;
use Illuminate\Support\Facades\Storage;

uses(TestCase::class)->in('Feature', 'Unit');

/**
 * Put a fake backup file on the "backup" disk and return its path.
 */
function putBackup(string $filename, string $contents = 'PK'): string
{
    $path = config('backup.backup.name').'/'.$filename;
    Storage::disk('backup')->put($path, $contents);

    return $path;
}
