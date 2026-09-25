<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Makes the database itself refuse duplicate students and faculties.
 *
 * - student.matric_number: the old index was (matric_number, users_id), which never
 *   blocks a duplicate because every new student gets a new users row.
 * - faculty.faculty_code: had no index at all.
 *
 * Refuses to run if duplicates already exist (compared trimmed, case-insensitive,
 * the way MySQL's unique index will compare them). It never merges or deletes —
 * clean those rows up first, then run it again.
 */
return new class extends Migration
{
    public function up(): void
    {
        $problems = array_merge(
            $this->findDuplicates('student', 'student_id', 'matric_number'),
            $this->findDuplicates('faculty', 'faculty_id', 'faculty_code'),
        );

        if ($problems) {
            throw new RuntimeException(
                count($problems) . " duplicate value(s) found. Remove the duplicates first, then run the migration again:\n" .
                implode("\n", array_slice($problems, 0, 50)) .
                (count($problems) > 50 ? "\n  ... and " . (count($problems) - 50) . ' more' : '')
            );
        }

        Schema::table('student', function (Blueprint $table) {
            $table->unique('matric_number', 'uniq_student_matric_number');
        });

        Schema::table('faculty', function (Blueprint $table) {
            $table->unique('faculty_code', 'uniq_faculty_code');
        });
    }

    public function down(): void
    {
        Schema::table('student', function (Blueprint $table) {
            $table->dropUnique('uniq_student_matric_number');
        });

        Schema::table('faculty', function (Blueprint $table) {
            $table->dropUnique('uniq_faculty_code');
        });
    }

    /** @return array<int, string> one line per duplicated value */
    private function findDuplicates(string $table, string $pk, string $column): array
    {
        $groups = [];

        foreach (DB::table($table)->whereNotNull($column)->get([$pk, $column]) as $r) {
            $groups[strtoupper(trim($r->{$column}))][] = $r;
        }

        $lines = [];
        foreach ($groups as $value => $rows) {
            if (count($rows) > 1) {
                $lines[] = "  {$table}.{$column} '{$value}': " . implode(', ', array_map(
                    fn ($r) => "{$pk} {$r->{$pk}}", $rows
                ));
            }
        }

        return $lines;
    }
};
