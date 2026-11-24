<?php

namespace App\Support\Ecampus;

use App\Support\Clic\StudentEnrolmentWriter;
use Illuminate\Support\Facades\DB;

/**
 * Applies a plan from StudentCsvPreview or LecturerCsvPreview: the same
 * StudentEnrolmentWriter the CLiC fetch uses (source 'ecampus'), plus
 * switching a still-empty session row to student lecturer choice.
 * One transaction: all of it or none of it.
 *
 * Applied exactly as previewed — the plan is not recomputed — so the admin
 * only ever gets the changes they saw. The writer still re-checks, inside
 * the transaction, that an enrolment it removes has no evaluation.
 */
final class EcampusWriter
{
    /**
     * @param  array<string, list<array<string, mixed>>> $plan
     * @return array<string, int>
     */
    public function apply(array $plan): array
    {
        // Never from a CSV, whatever a stored plan file says.
        $plan['deactivate'] = [];
        $plan['reactivate'] = [];

        return DB::transaction(function () use ($plan) {
            $switched = 0;

            foreach ($plan['selection_on'] ?? [] as $row) {
                // Re-checked here: the row must still be off and still empty.
                $switched += DB::table('academic_sessions')
                    ->where('academic_sessions_id', (int) $row['academic_sessions_id'])
                    ->where('student_selection', false)
                    ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('subject_enrollment as se')
                        ->whereColumn('se.academic_sessions_id', 'academic_sessions.academic_sessions_id'))
                    ->update(['student_selection' => true, 'updated_at' => now()]);
            }

            unset($plan['selection_on']);

            $written = (new StudentEnrolmentWriter('ecampus'))->apply($plan);

            return array_filter(['sessions_switched_to_choice' => $switched] + $written);
        });
    }
}
