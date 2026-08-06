<?php

namespace App\Console\Commands;

use App\Models\Course;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestImport extends Command
{
    protected $signature = 'test:import';
    protected $description = 'Import courses CSV directly, bypassing HTTP';

    public function handle()
    {
        $path = storage_path('app/courses.csv');

        if (! file_exists($path)) {
            $this->error("Not found: {$path}");
            return 1;
        }

        $csv = array_map('str_getcsv', file($path));
        array_shift($csv);

        $payload = collect($csv)
            ->filter(fn ($r) => ! empty(array_filter($r)))
            ->map(fn ($r) => [
                'course_code'  => trim($r[0]),
                'course_name'  => trim($r[1]),
                'credit_hours' => trim($r[2] ?? '') !== '' ? (int) trim($r[2]) : null,
            ]);

        $this->info("Parsed {$payload->count()} rows. Writing...");

        $start = microtime(true);

        DB::transaction(function () use ($payload) {
            $payload->chunk(500)->each(fn ($chunk) =>
                Course::upsert($chunk->all(), ['course_code'], ['course_name', 'credit_hours'])
            );
        });

        $elapsed = round(microtime(true) - $start, 2);

        $this->info(Course::count() . " rows in DB. Took {$elapsed}s.");
        return 0;
    }
}
