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
            ['code' => 'ASASI-SM', 'name' => 'ASASI (SEPENUH MASA)'],
            ['code' => 'DD-SM',    'name' => 'DIPLOMA DAN DEGREE (SEPENUH MASA)'],
            ['code' => 'DD-PM',    'name' => 'DIPLOMA DAN DEGREE (SEPARUH MASA)'],
        ];

        foreach ($types as $type) {
            ProgrammeType::updateOrCreate(
                ['code' => $type['code']],
                ['name' => $type['name']]
            );
        }
    }
}
