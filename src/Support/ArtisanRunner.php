<?php

namespace Afzalursyaref\FluxBackupPanel\Support;

use Illuminate\Support\Facades\Artisan;

/**
 * Thin wrapper around Artisan::call(), so jobs can be tested without
 * running spatie's real commands.
 */
class ArtisanRunner
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public function call(string $command, array $parameters = []): int
    {
        return Artisan::call($command, $parameters);
    }

    public function output(): string
    {
        return Artisan::output();
    }
}
