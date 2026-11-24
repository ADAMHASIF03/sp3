<?php

namespace App\Support\Clic;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Writes CLiC reference data into SP3: "Apply reference data".
 *
 *   faculty           upsert on faculty_code      (uniq_faculty_code)
 *   programmes        upsert on programme_code    (courses_code)
 *   courses           upsert on course_code       (subject_code)
 *   course_programme  insert-or-ignore            (uq_course_programme)
 *   academic_sessions one row per code + type     (academic_sessions_code_type_unique)
 *
 * Rules (spec, "Import behaviour"):
 *  - Fields mapped explicitly — never create($row).
 *  - Absence ≠ delete: nothing is ever removed here.
 *  - programmes.level is written for NEW programmes only.
 *  - courses.credit_hours is not in CLiC: new courses get NULL, existing
 *    courses keep theirs.
 *  - One transaction: either all four tables change or none does.
 *  - Idempotent: applying the same plan twice changes nothing more.
 */
final class ReferenceDataWriter
{
    private const CHUNK = 500;

    /**
     * @param  array{faculty: list<array<string, ?string>>, programme: list<array<string, ?string>>, academic_session: list<array<string, ?string>>, course: list<array<string, ?string>>, course_programme: list<array{course_code: string, programme_code: string}>} $plan
     * @return array{faculty: int, programme: int, academic_session: int, course: int, course_programme: int} rows written per table
     */
    public function apply(array $plan): array
    {
        return DB::transaction(function () use ($plan) {
            // Order matters: a programme needs its faculty, a link needs both
            // the course and the programme.
            return [
                'faculty'          => $this->faculties($plan['faculty'] ?? []),
                'programme'        => $this->programmes($plan['programme'] ?? []),
                'academic_session' => $this->sessions($plan['academic_session'] ?? []),
                'course'           => $this->courses($plan['course'] ?? []),
                'course_programme' => $this->links($plan['course_programme'] ?? []),
            ];
        });
    }

    /** @param list<array<string, ?string>> $rows */
    private function faculties(array $rows): int
    {
        $values = array_map(fn ($r) => [
            'faculty_code' => $r['faculty_code'],
            'faculty_name' => $r['faculty_name'],
        ], $rows);

        foreach (array_chunk($values, self::CHUNK) as $chunk) {
            DB::table('faculty')->upsert($chunk, ['faculty_code'], ['faculty_name']);
        }

        return count($values);
    }

    /** @param list<array<string, ?string>> $rows */
    private function programmes(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        // After faculties are written, so a faculty added in this apply has an id.
        $facultyIds = $this->ids('faculty', 'faculty_code', 'faculty_id');
        $typeIds    = DB::table('programme_types')->pluck('id', 'code')->all();

        $values = [];

        foreach ($rows as $r) {
            $facultyId = $facultyIds[self::code($r['faculty_code'])] ?? null;
            $typeId    = $typeIds[$r['type']] ?? null;

            if ($facultyId === null || $typeId === null) {
                // The preview already refused these; reaching here means SP3
                // changed between preview and apply.
                throw new RuntimeException("Programme {$r['programme_code']}: faculty or programme type is missing in SP3. Run Preview again.");
            }

            $values[] = [
                'programme_code'    => $r['programme_code'],
                'programme_name'    => $r['programme_name'],
                'faculty_id'        => $facultyId,
                'programme_type_id' => $typeId,
                'level'             => $r['level'] ?? null,
            ];
        }

        foreach (array_chunk($values, self::CHUNK) as $chunk) {
            // `level` is in the INSERT values but NOT in the update list:
            // set on new programmes, left alone on existing ones.
            DB::table('programmes')->upsert($chunk, ['programme_code'], ['programme_name', 'faculty_id', 'programme_type_id']);
        }

        return count($values);
    }

    /**
     * One row per session code + programme type (academic_sessions_code_type_unique).
     *
     * New rows: year and term from CLiC, status N and evaluation closed —
     * the admin sets dates, PDP dates, the window, and switches status on.
     * Existing rows: only year and term are touched; status, dates and the
     * evaluation window are the admin's and are never overwritten.
     *
     * @param list<array<string, ?string>> $rows
     */
    private function sessions(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $typeIds = DB::table('programme_types')->pluck('id', 'code')->all();

        foreach ($rows as $r) {
            $typeId = $typeIds[$r['type']] ?? null;

            if ($typeId === null) {
                throw new RuntimeException("Session {$r['session_code']} / {$r['type']}: programme type is missing in SP3. Run Preview again.");
            }

            $where  = ['session_code' => $r['session_code'], 'programme_type_id' => $typeId];
            // Every session the CLiC fetch brings in uses student lecturer selection.
            $values = ['academic_year' => $r['academic_year'], 'term' => $r['term'], 'student_selection' => true, 'updated_at' => now()];

            $updated = DB::table('academic_sessions')->where($where)->update($values);

            if ($updated === 0 && ! DB::table('academic_sessions')->where($where)->exists()) {
                DB::table('academic_sessions')->insert($where + $values + [
                    'status'          => 'N',
                    'evaluation_open' => 'N',
                    'created_at'      => now(),
                ]);
            }
        }

        return count($rows);
    }

    /** @param list<array<string, ?string>> $rows */
    private function courses(array $rows): int
    {
        $values = array_map(fn ($r) => [
            'course_code' => $r['course_code'],
            'course_name' => $r['course_name'],
        ], $rows);

        foreach (array_chunk($values, self::CHUNK) as $chunk) {
            // credit_hours is never in the update list, so existing values stay.
            DB::table('courses')->upsert($chunk, ['course_code'], ['course_name']);
        }

        return count($values);
    }

    /** @param list<array{course_code: string, programme_code: string}> $rows */
    private function links(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $courseIds    = $this->ids('courses', 'course_code', 'course_id');
        $programmeIds = $this->ids('programmes', 'programme_code', 'programme_id');

        $values = [];

        foreach ($rows as $r) {
            $courseId    = $courseIds[self::code($r['course_code'])] ?? null;
            $programmeId = $programmeIds[self::code($r['programme_code'])] ?? null;

            if ($courseId === null || $programmeId === null) {
                throw new RuntimeException("Link {$r['course_code']} ↔ {$r['programme_code']}: course or programme is missing in SP3. Run Preview again.");
            }

            $values[] = ['course_id' => $courseId, 'programme_id' => $programmeId];
        }

        $written = 0;

        foreach (array_chunk($values, self::CHUNK) as $chunk) {
            $written += DB::table('course_programme')->insertOrIgnore($chunk);
        }

        return $written;
    }

    /** @return array<string, int> normalised code => id */
    private function ids(string $table, string $codeColumn, string $idColumn): array
    {
        return DB::table($table)
            ->whereNotNull($codeColumn)
            ->pluck($idColumn, $codeColumn)
            ->mapWithKeys(fn ($id, $code) => [self::code($code) => (int) $id])
            ->all();
    }

    private static function code(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }
}
