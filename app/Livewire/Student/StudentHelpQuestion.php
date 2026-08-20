<?php

namespace App\Livewire\Student;

use Livewire\Component;

class StudentHelpQuestion extends Component
{
    // Grouped by category — senang nak tambah/kemaskini ikut kategori
    public array $faqCategories = [
        [
            'category' => 'About Lecturer Evaluation',
            'items' => [
                [
                    'question' => 'What is the purpose of the lecturer evaluation?',
                    'answer'   => 'The lecturer evaluation is used to collect feedback from students about the quality of teaching. The feedback helps the university improve teaching and learning.',
                ],
                [
                    'question' => 'How does the evaluation benefit students?',
                    'answer'   => 'The evaluation allows students to share their experience and feedback. The feedback can help improve teaching methods, course delivery, and the learning experience.',
                ],
                [
                    'question' => 'How effective is the lecturer evaluation?',
                    'answer'   => 'The evaluation provides useful feedback about teaching quality. The results can help lecturers and the university identify areas that need improvement.',
                ],
                [
                    'question' => 'Why should students complete the evaluation?',
                    'answer'   => 'Students should complete the evaluation because their feedback helps lecturers understand what works well and what can be improved.',
                ],
            ],
        ],

        [
            'category' => 'Privacy & Confidentiality',
            'items' => [
                [
                    'question' => 'Does the lecturer know my identity?',
                    'answer'   => "No. Students' individual identities should not be shown to lecturers when viewing evaluation results. Evaluation results should be handled according to the university's privacy and data management rules.",
                ],
                [
                    'question' => 'Will I be punished for giving negative feedback?',
                    'answer'   => 'No. Students should be able to give honest and respectful feedback. Negative feedback is used to identify areas that may need improvement.',
                ],
                [
                    'question' => 'Is my evaluation data safe?',
                    'answer'   => 'The system limits access to evaluation information based on user roles. Users should also keep their account passwords private.',
                ],
            ],
        ],

        [
            'category' => 'Completing an Evaluation',
            'items' => [
                [
                    'question' => 'How do I evaluate a lecturer?',
                    'answer'   => 'Go to Evaluate from the sidebar. Select the course or lecturer that you want to evaluate, answer the questions, and submit the evaluation.',
                ],
                [
                    'question' => 'What should I do before submitting my evaluation?',
                    'answer'   => 'Check all your answers before clicking Submit. Make sure your feedback is honest, clear, and respectful.',
                ],
                [
                    'question' => 'Can I change my answers after submitting?',
                    'answer'   => 'No. Once an evaluation has been submitted, the answers cannot be changed.',
                ],
                [
                    'question' => 'Can I evaluate the same lecturer more than once?',
                    'answer'   => 'No. Each assigned lecturer or course should normally be evaluated once for the evaluation period.',
                ],
                [
                    'question' => 'How do I know if I have completed my evaluation?',
                    'answer'   => 'The system will show the evaluation status. A completed evaluation should be marked as Completed.',
                ],
            ],
        ],

        [
            'category' => 'Evaluation Period',
            'items' => [
                [
                    'question' => 'When can I complete the lecturer evaluation?',
                    'answer'   => 'Students can complete the evaluation during the evaluation period set by the administrator.',
                ],
                [
                    'question' => 'What happens if I miss the evaluation period?',
                    'answer'   => 'You may not be able to submit the evaluation after the evaluation period ends. If you have an important reason, contact the relevant faculty or Help Desk.',
                ],
                [
                    'question' => 'What if I miss evaluating a particular lecturer?',
                    'answer'   => 'If the evaluation period is still open, you can complete the missing evaluation. If the period has ended, contact the Help Desk or relevant administrator for assistance.',
                ],
                [
                    'question' => 'Can I evaluate a lecturer after the evaluation period ends?',
                    'answer'   => 'No. The evaluation can only be submitted while the evaluation period is open.',
                ],
            ],
        ],

        [
            'category' => 'Course & Lecturer Information',
            'items' => [
                [
                    'question' => 'What if my course information is incorrect?',
                    'answer'   => 'Contact the relevant faculty or administrator. The administrator can check and update the course information in the system.',
                ],
                [
                    'question' => 'What if my lecturer is missing from the system?',
                    'answer'   => 'Contact the Help Desk or administrator. The administrator can check the lecturer and teaching assignment information.',
                ],
                [
                    'question' => 'What if the course information or lecturer list is not updated?',
                    'answer'   => 'Please report the issue to the relevant administrator. The administrator can check and update the course or lecturer information.',
                ],
            ],
        ],

        [
            'category' => 'Login & Account',
            'items' => [
                [
                    'question' => 'What should I do if I forget my password?',
                    'answer'   => 'Use the available password reset option. If you cannot reset your password, contact the Help Desk.',
                ],
                [
                    'question' => 'How do I change my password?',
                    'answer'   => 'Go to Settings and select the password option. Enter your current password and new password, then save the changes.',
                ],
                [
                    'question' => "Why can't I access certain features?",
                    'answer'   => 'Some features are only available to specific user roles. Your access depends on your role and the permissions assigned to your account.',
                ],
            ],
        ],

        [
            'category' => 'Technical Support',
            'items' => [
                [
                    'question' => 'What should I do if I cannot submit my evaluation?',
                    'answer'   => 'Check your internet connection and make sure all required questions have been answered. If the problem continues, contact the Help Desk.',
                ],
                [
                    'question' => 'What should I do if the system is not working?',
                    'answer'   => 'Refresh the page and check your internet connection. If the problem continues, contact the Help Desk and provide details about the problem.',
                ],
                [
                    'question' => 'What should I do if a page shows an error?',
                    'answer'   => 'Try refreshing the page or logging in again. If the error continues, take a screenshot and contact the Help Desk.',
                ],
                [
                    'question' => 'How can I contact the Help Desk?',
                    'answer'   => 'Go to Help Desk → Contact Us from the sidebar. You can use the available email or phone number to contact the support team.',
                ],
            ],
        ],
    ];

    public function render()
    {
        return view('livewire.student.student-help-question');
    }
}