<?php

namespace App\Console\Commands;

use App\Support\ReportExport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes generated PDFs older than their cache TTL.
 *
 * Without this, storage/app/exports grows forever inside the storage-app
 * volume. A department report is a few hundred KB; a busy evaluation window
 * across 382 courses fills a disk quietly, and the first symptom is MariaDB
 * refusing writes because the host is out of space.
 *
 * The cache entry self-expires; the file does not. This closes that gap.
 */
class PruneReportExports extends Command
{
    protected $signature = 'reports:prune-exports {--hours=2 : Delete files older than this}';

    protected $description = 'Delete generated evaluation report PDFs whose download window has closed';

    public function handle(): int
    {
        $disk   = Storage::disk(ReportExport::DISK);
        $cutoff = now()->subHours((int) $this->option('hours'))->getTimestamp();

        $deleted = 0;
        $freed   = 0;

        foreach ($disk->files('exports') as $file) {
            if ($disk->lastModified($file) >= $cutoff) {
                continue;
            }

            $freed += $disk->size($file);
            $disk->delete($file);
            $deleted++;
        }

        $this->info(sprintf('Pruned %d export(s), freed %.1f MB.', $deleted, $freed / 1048576));

        return self::SUCCESS;
    }
}
