<?php

namespace App\Livewire\Admin\Student;

use App\Models\Course;
use App\Models\StudentInvitation;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithFileUploads;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
use App\Services\BrevoService;
use Exception;

#[Title('Admin | Student ')]

class AddStudent extends Component
{
    use WithFileUploads;

    // Tab management
    public $activeTab = 'single';

    // Single student properties
    public $full_name = '';
    public $personal_email = '';
    public $matric_number = '';
    public $courses_id = '';

    // Bulk upload properties
    public $csvFile;
    public $bulkCoursesId = '';
    public $students = [];
    public $validationErrors = [];
    public $uploading = false;
    public $showPreview = false;

    protected $rules = [
        'full_name' => 'required|string|max:255',
        'personal_email' => 'required|email',
        'matric_number' => 'required|string|unique:student,matric_number',
        'courses_id' => 'required|exists:courses,courses_id'
    ];

    protected $messages = [
        'personal_email.required' => 'Personal email is required for sending notifications.',
        'personal_email.email' => 'Please enter a valid email address.',
        'matric_number.unique' => 'This student number is already registered or has a pending invitation.',
    ];

    public function updated($propertyName)
    {
        if ($this->activeTab === 'single') {
            $this->validateOnly($propertyName);
        }
    }

    public function switchTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetValidation();
    }

    public function sendInvitation()
{
    $this->validate();

    try {
        $institutionalEmail = StudentInvitation::generateInstitutionalEmail($this->matric_number);

        if (StudentInvitation::isPersonalEmailInvited($this->personal_email)) {
            Toaster::error('This personal email already has a pending invitation.');
            return;
        }

        if (StudentInvitation::isInstitutionalEmailInvited($institutionalEmail)) {
            Toaster::error('This matric number already has a pending invitation.');
            return;
        }

        if (User::where('email', $institutionalEmail)->exists()) {
            Toaster::error('An account with email ' . $institutionalEmail . ' already exists.');
            return;
        }

        $invitation = StudentInvitation::create([
            'personal_email' => $this->personal_email,
            'institutional_email' => $institutionalEmail,
            'full_name' => $this->full_name,
            'matric_number' => $this->matric_number,
            'courses_id' => $this->courses_id,
            'token' => Str::random(60),
            'expires_at' => now()->addDays(7)
        ]);



        // ✅ Use Brevo instead of Laravel Mail
        try {
            $brevo = new BrevoService();
            $link = url('/register/student/' . $invitation->token);

            $html = view('emails.student-invitation', compact('invitation', 'link'))->render();

            $brevo->sendEmail(
                $invitation->personal_email,
                $invitation->full_name,
                'Welcome to University System - Complete Your Registration',
                $html
            );

            Toaster::success('Invitation sent to personal email: ' . $this->personal_email);

        } catch (Exception $emailError) {
            Toaster::error('Invitation created but email failed: ' . $emailError->getMessage());
            Log::error('Email error: ' . $emailError->getMessage());

            $invitationLink = url('/register/student/' . $invitation->token);
            Toaster::info('Manual link: ' . $invitationLink);
        }

        $this->reset(['full_name', 'personal_email', 'matric_number', 'courses_id']);
        return redirect()->route('admin.student.studentlist');

    } catch (Exception $e) {
        Toaster::error('Failed to create invitation: ' . $e->getMessage());
        Log::error('Invitation error: ' . $e->getMessage());
    }
}

    public function updatedCsvFile()
    {
        $this->validate([
            'csvFile' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $this->processCsv();
    }

    public function processCsv()
    {
        if (!$this->csvFile) {
            return;
        }

        $this->uploading = true;

        try {
            $path = $this->csvFile->getRealPath();
            $csvData = array_map('str_getcsv', file($path));

            // Remove header row
            $header = array_shift($csvData);

            $this->students = [];
            $this->validationErrors = [];

            foreach ($csvData as $index => $row) {
                $rowNumber = $index + 2; // +2 because we removed header and index starts at 0

                if (empty($row[0]) && empty($row[1]) && empty($row[2])) {
                    continue; // Skip empty rows
                }

                $studentData = [
                    'full_name' => trim($row[0] ?? ''),
                    'matric_number' => trim($row[1] ?? ''),
                    'personal_email' => trim($row[2] ?? ''),
                    'row_number' => $rowNumber
                ];

                $errors = $this->validateCsvRow($studentData);

                if (empty($errors)) {
                    $studentData['institutional_email'] = StudentInvitation::generateInstitutionalEmail($studentData['matric_number']);
                    $this->students[] = $studentData;
                } else {
                    $this->validationErrors[] = [
                        'row' => $rowNumber,
                        'data' => $studentData,
                        'errors' => $errors
                    ];
                }
            }

            $validCount = count($this->students);
            $errorCount = count($this->validationErrors);

            if ($validCount > 0) {
                Toaster::success("Found {$validCount} valid students");
                $this->showPreview = true;
            }

            if ($errorCount > 0) {
                Toaster::warning("Found {$errorCount} rows with errors");
            }

        } catch (\Exception $e) {
            Toaster::error('Error processing CSV: ' . $e->getMessage());
        }

        $this->uploading = false;
    }

    private function validateCsvRow($data)
    {
        $errors = [];

        // PRIMARY VALIDATION: Matric Number (Check BOTH tables)
        if (empty($data['matric_number'])) {
            $errors[] = "Matric number is required";
        } else {
            // Check if matric number exists in student_invitation table (pending invitations)
            $existsInInvitations = StudentInvitation::where('matric_number', $data['matric_number'])->exists();

            // Check if matric number exists in student table (completed registrations)
            $existsInStudents = \App\Models\Student::where('matric_number', $data['matric_number'])->exists();

            if ($existsInInvitations) {
                $errors[] = "Matric number {$data['matric_number']} already has a pending invitation";
            } elseif ($existsInStudents) {
                $errors[] = "Matric number {$data['matric_number']} is already registered";
            }

            // Check for duplicates within current CSV batch
            $existingMatrics = collect($this->students)->pluck('matric_number')->toArray();
            if (in_array($data['matric_number'], $existingMatrics)) {
                $errors[] = "Duplicate matric number {$data['matric_number']} in CSV file";
            }
        }

        // SECONDARY VALIDATIONS: Basic required fields
        if (empty($data['full_name'])) {
            $errors[] = "Full name is required";
        }

        if (empty($data['personal_email'])) {
            $errors[] = "Personal email is required";
        } elseif (!filter_var($data['personal_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }

        return $errors;
    }

    public function sendBulkInvitations()
    {
        $this->validate([
            'bulkCoursesId' => 'required|exists:courses,courses_id'
        ]);

        if (empty($this->students)) {
            Toaster::error('No valid students to process');
            return;
        }

        $successCount = 0;
        $errorCount = 0;

        foreach ($this->students as $studentData) {
            try {
                // Create invitation
                $invitation = StudentInvitation::create([
                    'personal_email' => $studentData['personal_email'],
                    'institutional_email' => $studentData['institutional_email'],
                    'full_name' => $studentData['full_name'],
                    'matric_number' => $studentData['matric_number'],
                    'courses_id' => $this->bulkCoursesId,
                    'token' => Str::random(60),
                    'expires_at' => now()->addDays(7)
                ]);

                // Send email
                Mail::send('emails.student-invitation', compact('invitation'), function ($message) use ($invitation) {
                    $message->to($invitation->personal_email, $invitation->full_name)
                        ->subject('Welcome to University System - Complete Your Registration');
                });

                $successCount++;

            } catch (\Exception $e) {
                $errorCount++;
                Log::error("Bulk invitation error for {$studentData['matric_number']}: " . $e->getMessage());
            }
        }

        Toaster::success("{$successCount} invitations sent successfully!");

        if ($errorCount > 0) {
            Toaster::warning("{$errorCount} invitations failed to send");
        }

        // Reset bulk form
        $this->reset(['csvFile', 'bulkCoursesId', 'students', 'validationErrors', 'showPreview']);

        return redirect()->route('admin.student.studentlist');
    }

    public function resetBulkForm()
    {
        $this->reset(['csvFile', 'bulkCoursesId', 'students', 'validationErrors', 'showPreview']);
    }

    public function render()
    {
        $courses = Course::all();
        return view('livewire.admin.student.addstudent', ['courses' => $courses]);
    }
}
