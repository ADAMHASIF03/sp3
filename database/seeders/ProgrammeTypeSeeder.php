<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ProgrammeType;

class ProgrammeTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
   public function run(): void
    {
        $types = [
            ['code' => 'ASASI-FM', 'name' => 'ASASI (Sepenuh Masa)',              'upstream_code' => 3],
            ['code' => 'DD-FT',    'name' => 'Diploma & Ijazah Sarjana Muda (Sepenuh Masa)', 'upstream_code' => 1],
            ['code' => 'DD-PT',    'name' => 'Diploma & Ijazah Sarjana Muda (Separuh Masa)', 'upstream_code' => 2],
        ];

        foreach ($types as $type) {
            ProgrammeType::updateOrCreate(
                ['code' => $type['code']],
                ['name' => $type['name'], 'upstream_code' => $type['upstream_code']]
            );
        }
    }
}
