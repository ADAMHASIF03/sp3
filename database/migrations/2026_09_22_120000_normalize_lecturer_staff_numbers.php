<?php

use App\Support\StaffNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One rule for staff numbers: stored WITHOUT leading zeros ("0132" → "132").
 * See App\Support\StaffNumber.
 *
 * 1. Refuses to run if two lecturers would end up with the same number
 *    (e.g. "0700" and "700" — the same person imported from e-Campus and CLIC).
 *    Those must be cleaned up first; this migration never merges or deletes.
 * 2. Strips the zeros.
 * 3. Adds a unique index so a duplicate can never be created again.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('lecturers')
            ->whereNotNull('staff_number')
            ->get(['lecturer_id', 'staff_number']);

        $groups = [];
        foreach ($rows as $r) {
            $groups[StaffNumber::normalize($r->staff_number)][] = $r;
        }

        $clashes = array_filter($groups, fn ($g) => count($g) > 1);

        if ($clashes) {
            $lines = [];
            foreach ($clashes as $norm => $g) {
                $lines[] = "  {$norm}: " . implode(', ', array_map(
                    fn ($r) => "lecturer_id {$r->lecturer_id} ('{$r->staff_number}')", $g
                ));
            }

            throw new RuntimeException(
                count($clashes) . " staff number(s) would collide after removing leading zeros. " .
                "Remove the duplicate lecturers first, then run the migration again:\n" .
                implode("\n", array_slice($lines, 0, 50)) .
                (count($lines) > 50 ? "\n  ... and " . (count($lines) - 50) . ' more' : '')
            );
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $r) {
                $norm = StaffNumber::normalize($r->staff_number);
                if ($norm !== $r->staff_number) {
                    DB::table('lecturers')
                        ->where('lecturer_id', $r->lecturer_id)
                        ->update(['staff_number' => $norm]);
                }
            }
        });

        Schema::table('lecturers', function (Blueprint $table) {
            $table->unique('staff_number', 'uniq_lecturers_staff_number');
        });
    }

    public function down(): void
    {
        // The removed zeros cannot be restored; only the index is dropped.
        Schema::table('lecturers', function (Blueprint $table) {
            $table->dropUnique('uniq_lecturers_staff_number');
        });
    }
};
