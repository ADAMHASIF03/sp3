<?php

namespace App\Http\Controllers;

use App\Support\ReportExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves a finished export.
 *
 * This is a public HTTP endpoint taking a user-supplied id, so it is exactly
 * the IDOR shape CLAUDE.md warns about: "Every route with a bound model needs
 * an object-level check, not just a role check."
 *
 * Three gates, in order:
 *   1. the id must be a well-formed UUID (never reaches a path otherwise)
 *   2. the cache record must exist AND carry this user's id
 *   3. the render must have finished
 *
 * A miss on any of them returns 404, not 403 — a guessed id must not reveal
 * that someone else's export exists. Evaluation scores are the thing being
 * protected here, and a lecturer must not be able to pull a colleague's report
 * by changing a UUID.
 */
class ReportDownloadController extends Controller
{
    public function __invoke(Request $request, string $export): BinaryFileResponse
    {
        abort_unless(ReportExport::isValidId($export), 404);

        $record = ReportExport::findForUser($export, (int) $request->user()->id);

        abort_if($record === null, 404);
        abort_unless(($record['status'] ?? null) === ReportExport::STATUS_READY, 404);

        $disk = Storage::disk(ReportExport::DISK);
        $path = ReportExport::path($export);

        // Cache says ready but the file is gone: the volume was recreated, or
        // the prune command raced a very slow download.
        abort_unless($disk->exists($path), 404);

        return response()->download(
            $disk->path($path),
            $record['filename'] ?? 'laporan.pdf',
            ['Content-Type' => 'application/pdf'],
        );

        // Deliberately NOT deleteFileAfterSend(): a dropped connection would
        // destroy the only copy and force a full re-render. reports:prune-exports
        // sweeps them on the schedule instead.
    }
}
