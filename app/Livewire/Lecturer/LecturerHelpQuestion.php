<?php

namespace App\Livewire\Lecturer;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Lecturer | FAQs')]
class LecturerHelpQuestion extends Component
{
    /**
     * FAQ content, grouped by category. `chip` is the short label on the topic filter; `icon` is a Heroicon name
     * (unused by the chip layout, kept so the content works with <x-help.faq> too).
     * Kept in render() rather than a public property so it isn't serialised into
     * the Livewire snapshot on every request.
     */
    private function faqCategories(): array
    {
        return [
            [
                'category' => 'About Lecturer Evaluation',
                'chip' => 'About',
                'icon' => 'information-circle',
                'items' => [
                    [
                        'question' => 'What is the purpose of the lecturer evaluation?',
                        'answer' => 'The lecturer evaluation is used to collect feedback from students about the quality of teaching. The feedback helps the university improve teaching and learning.',
                    ],
                    [
                        'question' => 'How can lecturer evaluation help lecturers?',
                        'answer' => 'The evaluation helps lecturers understand students’ feedback about their teaching. Lecturers can use the results to improve their teaching methods and course delivery.',
                    ],
                    [
                        'question' => 'How does the evaluation benefit students?',
                        'answer' => 'The evaluation allows students to share their experience and feedback. The feedback can help improve teaching methods, course delivery, and the learning experience.',
                    ],
                    [
                        'question' => 'How effective is the lecturer evaluation?',
                        'answer' => 'The evaluation provides useful feedback about teaching quality. The results can help lecturers and the university identify areas that need improvement.',
                    ],
                ],
            ],

            [
                'category' => 'Privacy & Confidentiality',
                'chip' => 'Privacy',
                'icon' => 'shield-check',
                'items' => [
                    [
                        'question' => 'Can I see which student gave which answer?',
                        'answer' => 'No. Results are shown to lecturers only as totals and averages for each course. Student names and matric numbers are never shown with their answers.',
                    ],
                    [
                        'question' => 'Who else can see my evaluation results?',
                        'answer' => 'Access depends on role. The system administrator can see all results, and the Head of Department appointed by the administrator can view the department report. Other lecturers cannot see your results.',
                    ],
                ],
            ],

            [
                'category' => 'Evaluation Results & Reports',
                'chip' => 'Results & reports',
                'icon' => 'chart-bar',
                'items' => [
                    [
                        'question' => 'Where can I see my evaluation results?',
                        'answer' => 'Open your dashboard and select a course to see its score, the number of respondents and the breakdown by question.',
                    ],
                    [
                        'question' => 'What is the Evaluation Score?',
                        'answer' => 'The Evaluation Score shows the overall score received from the students’ evaluation.',
                    ],
                    [
                        'question' => 'What is the Response Rate?',
                        'answer' => 'The Response Rate shows the percentage of students who have completed the evaluation compared to the total number of students.',
                    ],
                ],
            ],

            [
                'category' => 'Login & Account',
                'chip' => 'Sign-in & account',
                'icon' => 'key',
                'items' => [
                    [
                        'question' => 'How do I log in to the system?',
                        'answer' => 'Enter your staff number or university email on the login page and click Continue, then enter your password. There is no separate username — your staff number is enough.',
                    ],
                    [
                        'question' => 'This is my first time. How do I set up my account?',
                        'answer' => 'Enter your staff number or university email and click Continue. The system emails a 6-digit verification code to your university mailbox. Enter the code, then choose your password. You will be signed in straight away.',
                    ],
                    [
                        'question' => 'The verification code has not arrived. What should I do?',
                        'answer' => 'Check your spam or junk folder first. The code is valid for 10 minutes. If it still has not come, use Resend code on the same screen. If nothing arrives at all, your university email may be missing from the system — contact the Help Desk.',
                    ],
                    [
                        'question' => 'What should I do if I forget my password?',
                        'answer' => 'On the password screen, click Forgot your password? The system emails a 6-digit code to your university mailbox. Enter the code and you can choose a new password.',
                    ],
                    [
                        'question' => 'My account is locked. How long until I can try again?',
                        'answer' => 'After several wrong attempts the account is locked for 15 minutes. Wait, then try again — requesting a new verification code does not unlock it any sooner.',
                    ],
                    [
                        'question' => 'Should I share my verification code with anyone?',
                        'answer' => 'No. Nobody from the university will ever ask you for it, including the Help Desk. A code is all someone needs to take over your account.',
                    ],
                    [
                        'question' => 'How do I log out?',
                        'answer' => 'Click your profile menu and select Log Out.',
                    ],
                ],
            ],

            [
                'category' => 'Technical Support',
                'chip' => 'Support',
                'icon' => 'lifebuoy',
                'items' => [
                    [
                        'question' => 'What should I do if the system is not working?',
                        'answer' => 'Refresh the page and check your internet connection. If the problem continues, contact the Help Desk.',
                    ],
                    [
                        'question' => 'How can I contact the Help Desk?',
                        'answer' => 'Go to Help Desk → Contact Us from the sidebar to find the available contact information.',
                    ],
                ],
            ],
        ];
    }

    public function render()
    {
        return view('livewire.lecturer.lecturer-help-question', [
            'faqCategories' => $this->faqCategories(),
        ]);
    }
}
