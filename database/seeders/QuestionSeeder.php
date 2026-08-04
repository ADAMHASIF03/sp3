<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Question; 

class QuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
$questions = [
    ['question_id' => 1,  'order_no' => 1,  'question_text' => "1. Jenis dan kaedah penilaian kursus adalah bersesuaian.(tugasan/ujian/amali/peperiksaan akhir/dll).\n1. Type and method of course evaluation are suitable. (assignment/test/practical/final examination /others)"],
    ['question_id' => 2,  'order_no' => 2,  'question_text' => "2. Pemarkahan yang diberikan oleh tenaga pengajar adalah telus dan adil.\n2. Marks given by the lecturer are fair and transparent."],
    ['question_id' => 3,  'order_no' => 3,  'question_text' => "1. Perancangan dan penyediaan kursus ini adalah baik.\n1. Plan and preparation for the course are good."],
    ['question_id' => 4,  'order_no' => 4,  'question_text' => "2. Tenaga pengajar berpengetahuan yang mendalam tentang kursus.\n2. The lecturer has deep knowledge of the course."],
    ['question_id' => 5,  'order_no' => 5,  'question_text' => "3. Tenaga pengajar mempunyai kemahiran dalam penyampaian kandungan kursus.\n3. The lecturer is skillfull in the teaching of course content."],
    ['question_id' => 6,  'order_no' => 6,  'question_text' => "4. Tenaga pengajar menggunakan contoh contoh yang relevan dan terkini.\n4. The lecturer uses the latest and relevant examples."],
    ['question_id' => 7,  'order_no' => 7,  'question_text' => "5. Tenaga pengajar merangsang minat pelajar dalam kursus berkenaan melalui kreativiti/inovasi.\n5. The lecturer stimulates students interest in the course through creativity and innovation."],
    ['question_id' => 8,  'order_no' => 8,  'question_text' => "6. Tenaga pengajar berinteraksi dengan pelajar dan bersedia membantu pelajar.\n6. The lecturer interacts with the students and is prepared to help them."],
    ['question_id' => 9,  'order_no' => 9,  'question_text' => "7. Tenaga pengajar mengamalkan ketepatan waktu.\n7. The lecturer practices punctuality."],
    ['question_id' => 10, 'order_no' => 10, 'question_text' => "8. Penampilan dan sahsiah tenaga pengajar adalah baik.\n8. The lecturer has good appearance and personality."],
    ['question_id' => 11, 'order_no' => 11, 'question_text' => "1. Tenaga pengajar menggunakan bahan bantu mengajar yang bersesuaian.\n1. The lecturer uses suitable teaching aids."],
    ['question_id' => 12, 'order_no' => 12, 'question_text' => "2. Tenaga pengajar menggunakan bahan pengajaran yang mencukupi.\n2. The lecturer uses sufficient teaching aids."],
];

        foreach ($questions as $q) {
            Question::updateOrCreate(
                ['question_id' => $q['question_id']],
                [
                    'question_text' => $q['question_text'],
                    'order_no'      => $q['order_no'],
                ]
            );
        }
    }
}
