<?php

namespace App\Livewire\Student;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Student | FAQs')]
class StudentHelpQuestion extends Component
{
    /**
     * FAQ content, grouped by category — senang nak tambah/kemaskini ikut kategori.
     * `icon` is any Heroicon name (rendered by <flux:icon>). Kept out of public
     * properties so it isn't serialised into the Livewire snapshot.
     */
    private function faqCategories(): array
    {
        return [
            [
                'category' => 'About Lecturer Evaluation',
                'icon'     => 'information-circle',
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
                'icon'     => 'shield-check',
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
                'icon'     => 'pencil-square',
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
                'icon'     => 'calendar-days',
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
                'icon'     => 'academic-cap',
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
                'icon'     => 'key',
                'items' => [
                    [
                        'question' => 'How do I log in?',
                        'answer'   => 'Enter your matric number or university email on the login page and click Continue, then enter your password. Your matric number is all you need — there is no separate username.',
                    ],
                    [
                        'question' => 'This is my first time. How do I set up my account?',
                        'answer'   => 'Enter your matric number and click Continue. The system emails a 6-digit verification code to your university mailbox. Enter the code, then choose your password. You will be signed in straight away.',
                    ],
                    [
                        'question' => 'The verification code has not arrived. What should I do?',
                        'answer'   => 'Check your spam or junk folder first. The code is valid for 10 minutes. If it still has not come, use Resend code on the same screen. If nothing arrives at all, your university email may be missing from the system — contact the Help Desk.',
                    ],
                    [
                        'question' => 'What should I do if I forget my password?',
                        'answer'   => 'On the password screen, click Forgot your password? The system emails a 6-digit code to your university mailbox. Enter the code and you can choose a new password.',
                    ],
                    [
                        'question' => 'How do I change my password?',
                        'answer'   => 'Go to Settings and select the password option. Enter your current password and new password, then save the changes. Your password needs at least 8 characters, one capital letter and one number.',
                    ],
                    [
                        'question' => 'My account is locked. How long until I can try again?',
                        'answer'   => 'After several wrong attempts the account is locked for 15 minutes. Wait, then try again — requesting a new verification code does not unlock it any sooner.',
                    ],
                    [
                        'question' => 'Should I share my verification code with anyone?',
                        'answer'   => 'No. Nobody from the university will ever ask you for it, including the Help Desk. A code is all someone needs to take over your account.',
                    ],
                    [
                        'question' => "Why can't I access certain features?",
                        'answer'   => 'Some features are only available to specific user roles. Your access depends on your role and the permissions assigned to your account.',
                    ],
                ],
            ],

            [
                'category' => 'Technical Support',
                'icon'     => 'lifebuoy',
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
    }

    public function render()
    {
        return view('livewire.student.student-help-question', [
            'faqCategories' => $this->faqCategories(),
        ]);
    }
}
