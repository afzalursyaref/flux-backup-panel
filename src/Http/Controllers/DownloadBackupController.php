<?php

namespace Afzalursyaref\FluxBackupPanel\Http\Controllers;

use Afzalursyaref\FluxBackupPanel\BackupManager;
use Afzalursyaref\FluxBackupPanel\FluxBackupPanel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\Backup\Exceptions\InvalidBackupFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadBackupController
{
    public function __invoke(Request $request, BackupManager $manager): StreamedResponse
    {
        Gate::authorize(FluxBackupPanel::ability('download'));

        $data = $request->validate([
            'disk' => ['required', 'string'],
            'path' => ['required', 'string'],
        ]);

        $backup = $manager->find($data['disk'], $data['path']);
        abort_if($backup === null, 404);

        try {
            $stream = $backup->stream();
        } catch (InvalidBackupFile) {
            abort(404);
        }

        $size = (int) $backup->sizeInBytes();

        // Backups can be large and slow clients can take longer than
        // max_execution_time, so lift the limit for this request only.
        set_time_limit(0);

        return response()->streamDownload(
            function () use ($stream): void {
                while (! feof($stream)) {
                    $chunk = fread($stream, 8192);

                    // A broken remote stream can return nothing without
                    // reaching EOF: stop instead of spinning forever.
                    if ($chunk === false || $chunk === '') {
                        break;
                    }

                    echo $chunk;
                    flush();
                }

                fclose($stream);
            },
            basename($backup->path()),
            array_filter([
                'Content-Type' => 'application/zip',
                'Content-Length' => $size > 0 ? (string) $size : null,
            ]),
        );
    }
}
