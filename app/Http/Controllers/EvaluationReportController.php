<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Spatie\Browsershot\Browsershot;

class EvaluationReportController extends Controller
{
    public function preview(Request $request)
    {
        // Use sample/dummy data for preview
        $data = $this->getSampleData();

        // Preview as HTML first (for development)
        if ($request->get('format') === 'html') {
            return view('pdf.evaluation-report', $data);
        }

        // Generate PDF for preview
        $html = view('pdf.evaluation-report', $data)->render();

        $pdf = Browsershot::html($html)
            ->format('A4')
            ->margins(10, 10, 10, 10)  // Slightly larger margins for better PDF appearance
            ->portrait()
            ->showBackground()
            ->waitUntilNetworkIdle()
            ->timeout(60)  // Add timeout for complex rendering
            ->pdf();

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="evaluation-report-preview.pdf"');
    }

    private function getSampleData()
    {
        return [
            'lecturername' => 'Dr. Sarah Johnson',
            'subjectInfo' => (object)[
                'subject_id' => 1,
                'subject_name' => 'Advanced Computer Science',
                'subject_code' => 'CS401'
            ],
            'semesterInfo' => (object)[
                'semester_id' => 1,
                'term' => '1',
                'academic_year' => '2024/2025'
            ],
            'overallStats' => [
                'total_students' => 45,
                'total_responses' => 12, // This should match number of questions
                'overall_average' => 4.15,
                'total_score' => 49.8, // This affects performance grade calculation
                'enrolled_students' => 50
            ],
            'evaluationSummary' => collect([
                (object)[
                    'question_id' => 1,
                    'question_text' => 'The lecturer demonstrates comprehensive knowledge of the subject matter.',
                    'order_no' => 1,
                    'avg_score' => 4.3,
                    'total_responses' => 45,
                    'min_score' => 3.0,
                    'max_score' => 5.0,
                    'std_deviation' => 0.8
                ],
                (object)[
                    'question_id' => 2,
                    'question_text' => 'The lecturer explains concepts clearly and effectively.',
                    'order_no' => 2,
                    'avg_score' => 4.1,
                    'total_responses' => 44,
                    'min_score' => 3.2,
                    'max_score' => 5.0,
                    'std_deviation' => 0.7
                ],
                (object)[
                    'question_id' => 3,
                    'question_text' => 'Course materials are well-organized and accessible.',
                    'order_no' => 3,
                    'avg_score' => 3.9,
                    'total_responses' => 45,
                    'min_score' => 2.8,
                    'max_score' => 5.0,
                    'std_deviation' => 0.9
                ],
                (object)[
                    'question_id' => 4,
                    'question_text' => 'The lecturer encourages student participation and questions.',
                    'order_no' => 4,
                    'avg_score' => 4.4,
                    'total_responses' => 43,
                    'min_score' => 3.5,
                    'max_score' => 5.0,
                    'std_deviation' => 0.6
                ],
                (object)[
                    'question_id' => 5,
                    'question_text' => 'Assignments and assessments are fair and relevant.',
                    'order_no' => 5,
                    'avg_score' => 4.0,
                    'total_responses' => 45,
                    'min_score' => 3.0,
                    'max_score' => 5.0,
                    'std_deviation' => 0.8
                ],
                (object)[
                    'question_id' => 6,
                    'question_text' => 'The lecturer provides helpful feedback on student work.',
                    'order_no' => 6,
                    'avg_score' => 3.8,
                    'total_responses' => 42,
                    'min_score' => 2.5,
                    'max_score' => 5.0,
                    'std_deviation' => 1.0
                ],
                (object)[
                    'question_id' => 7,
                    'question_text' => 'Classes start and end on time consistently.',
                    'order_no' => 7,
                    'avg_score' => 4.6,
                    'total_responses' => 45,
                    'min_score' => 4.0,
                    'max_score' => 5.0,
                    'std_deviation' => 0.5
                ],
                (object)[
                    'question_id' => 8,
                    'question_text' => 'The lecturer is available during office hours for consultation.',
                    'order_no' => 8,
                    'avg_score' => 4.2,
                    'total_responses' => 38,
                    'min_score' => 3.5,
                    'max_score' => 5.0,
                    'std_deviation' => 0.7
                ],
                (object)[
                    'question_id' => 9,
                    'question_text' => 'The course syllabus was clear and followed throughout the semester.',
                    'order_no' => 9,
                    'avg_score' => 4.1,
                    'total_responses' => 45,
                    'min_score' => 3.0,
                    'max_score' => 5.0,
                    'std_deviation' => 0.8
                ],
                (object)[
                    'question_id' => 10,
                    'question_text' => 'The lecturer uses effective teaching methods and strategies.',
                    'order_no' => 10,
                    'avg_score' => 3.7,
                    'total_responses' => 44,
                    'min_score' => 2.8,
                    'max_score' => 5.0,
                    'std_deviation' => 0.9
                ],
                (object)[
                    'question_id' => 11,
                    'question_text' => 'I would recommend this lecturer to other students.',
                    'order_no' => 11,
                    'avg_score' => 4.0,
                    'total_responses' => 43,
                    'min_score' => 3.2,
                    'max_score' => 5.0,
                    'std_deviation' => 0.8
                ],
                (object)[
                    'question_id' => 12,
                    'question_text' => 'Overall, I am satisfied with this lecturer\'s performance.',
                    'order_no' => 12,
                    'avg_score' => 4.2,
                    'total_responses' => 45,
                    'min_score' => 3.0,
                    'max_score' => 5.0,
                    'std_deviation' => 0.7
                ]
            ]),
            'responseRate' => 90.0, // (45/50) * 100
            'overallGrade' => 'A-'
        ];
    }
}
