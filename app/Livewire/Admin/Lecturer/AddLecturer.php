<?php

namespace App\Livewire\Admin\Lecturer;

use App\Models\Faculty;
use App\Models\LecturerInvitation;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\WithFileUploads;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
use App\Services\BrevoService;
#[Title('Admin | Lecturer ')]


class AddLecturer extends Component
{
    use WithFileUploads;

    // Tab management
    public $activeTab = 'single';

    // Single lecturer properties
    public $full_name = '';
    public $personal_email = '';
    public $staff_number = '';
    public $faculty_id = '';

    // Bulk upload properties
    public $csvFile;
    public $bulkFacultyId = '';
    public $lecturers = [];
    public $validationErrors = [];
    public $uploading = false;
    public $showPreview = false;

    protected $rules = [
        'full_name' => 'required|string|max:255',
        'personal_email' => 'required|email',
        'staff_number' => 'required|string|unique:lecturers,staff_number',
        'faculty_id' => 'required|exists:faculty,faculty_id'
    ];

    protected $messages = [
        'personal_email.required' => 'Personal email is required for sending notifications.',
        'personal_email.email' => 'Please enter a valid email address.',
        'staff_number.unique' => 'This staff number is already registered or has a pending invitation.',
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
            $institutionalEmail = LecturerInvitation::generateInstitutionalEmail($this->staff_number);

            if (LecturerInvitation::isPersonalEmailInvited($this->personal_email)) {
                Toaster::error('This personal email already has a pending invitation.');
                return;
            }

            if (LecturerInvitation::isInstitutionalEmailInvited($institutionalEmail)) {
                Toaster::error('This staff number already has a pending invitation.');
                return;
            }

            if (User::where('email', $institutionalEmail)->exists()) {
                Toaster::error('An account with email ' . $institutionalEmail . ' already exists.');
                return;
            }

            $invitation = LecturerInvitation::create([
                'personal_email' => $this->personal_email,
                'institutional_email' => $institutionalEmail,
                'full_name' => $this->full_name,
                'staff_number' => $this->staff_number,
                'faculty_id' => $this->faculty_id,
                'token' => Str::random(60),
                'expires_at' => now()->addDays(7)
            ]);

        
            // ✅ Use Brevo instead of Laravel Mail
            try {
                $brevo = new BrevoService();
                $link = url('/register/lecturer/' . $invitation->token);

                $html = view('emails.lecturer-invitation', compact('invitation', 'link'))->render();

                $brevo->sendEmail(
                    $invitation->personal_email,
                    $invitation->full_name,
                    'Welcome to University System - Complete Your Registration',
                    $html
                );

                Toaster::success('Invitation sent to personal email: ' . $this->personal_email);

            } catch (\Exception $emailError) {
                Toaster::error('Invitation created but email failed: ' . $emailError->getMessage());
                Log::error('Email error: ' . $emailError->getMessage());

                $invitationLink = url('/register/lecturer/' . $invitation->token);
                Toaster::info('Manual link: ' . $invitationLink);
            }

            $this->reset(['full_name', 'personal_email', 'staff_number', 'faculty_id']);
            return redirect()->route('admin.Lecturer.Lecturerlist');

        } catch (\Exception $e) {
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

            $this->lecturers = [];
            $this->validationErrors = [];

            foreach ($csvData as $index => $row) {
                $rowNumber = $index + 2; // +2 because we removed header and index starts at 0

                if (empty($row[0]) && empty($row[1]) && empty($row[2])) {
                    continue; // Skip empty rows
                }

                $lecturerData = [
                    'full_name' => trim($row[0] ?? ''),
                    'staff_number' => trim($row[1] ?? ''),
                    'personal_email' => trim($row[2] ?? ''),
                    'row_number' => $rowNumber
                ];

                $errors = $this->validateCsvRow($lecturerData);

                if (empty($errors)) {
                    $lecturerData['institutional_email'] = LecturerInvitation::generateInstitutionalEmail($lecturerData['staff_number']);
                    $this->lecturers[] = $lecturerData;
                } else {
                    $this->validationErrors[] = [
                        'row' => $rowNumber,
                        'data' => $lecturerData,
                        'errors' => $errors
                    ];
                }
            }

            $validCount = count($this->lecturers);
            $errorCount = count($this->validationErrors);

            if ($validCount > 0) {
                Toaster::success("Found {$validCount} valid lecturers");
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

        // PRIMARY VALIDATION: Staff Number (Check BOTH tables)
        if (empty($data['staff_number'])) {
            $errors[] = "Staff number is required";
        } else {
            // Check if staff number exists in lecturer_invitation table (pending invitations)
            $existsInInvitations = LecturerInvitation::where('staff_number', $data['staff_number'])->exists();

            // Check if staff number exists in lecturer table (completed registrations)
            $existsInLecturers = Lecturer::where('staff_number', $data['staff_number'])->exists();

            if ($existsInInvitations) {
                $errors[] = "Staff number {$data['staff_number']} already has a pending invitation";
            } elseif ($existsInLecturers) {
                $errors[] = "Staff number {$data['staff_number']} is already registered";
            }

            // Check for duplicates within current CSV batch
            $existingStaffNumbers = collect($this->lecturers)->pluck('staff_number')->toArray();
            if (in_array($data['staff_number'], $existingStaffNumbers)) {
                $errors[] = "Duplicate staff number {$data['staff_number']} in CSV file";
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
            'bulkFacultyId' => 'required|exists:faculty,faculty_id'
        ]);

        if (empty($this->lecturers)) {
            Toaster::error('No valid lecturers to process');
            return;
        }

        $successCount = 0;
        $errorCount = 0;

        foreach ($this->lecturers as $lecturerData) {
            try {
                // Create invitation
                $invitation = LecturerInvitation::create([
                    'personal_email' => $lecturerData['personal_email'],
                    'institutional_email' => $lecturerData['institutional_email'],
                    'full_name' => $lecturerData['full_name'],
                    'staff_number' => $lecturerData['staff_number'],
                    'faculty_id' => $this->bulkFacultyId,
                    'token' => Str::random(60),
                    'expires_at' => now()->addDays(7)
                ]);

                // Send email
                Mail::send('emails.lecturer-invitation', compact('invitation'), function ($message) use ($invitation) {
                    $message->to($invitation->personal_email, $invitation->full_name)
                        ->subject('Welcome to University System - Complete Your Registration');
                });

                $successCount++;

            } catch (\Exception $e) {
                $errorCount++;
                Log::error("Bulk invitation error for {$lecturerData['staff_number']}: " . $e->getMessage());
            }
        }

        Toaster::success("{$successCount} invitations sent successfully!");

        if ($errorCount > 0) {
            Toaster::warning("{$errorCount} invitations failed to send");
        }

        // Reset bulk form
        $this->reset(['csvFile', 'bulkFacultyId', 'lecturers', 'validationErrors', 'showPreview']);

        return redirect()->route('admin.Lecturer.Lecturerlist');
    }

    public function resetBulkForm()
    {
        $this->reset(['csvFile', 'bulkFacultyId', 'lecturers', 'validationErrors', 'showPreview']);
    }

    public function render()
    {
        $faculties = Faculty::all();
        return view('livewire.admin.lecturer.addlecturer', [
            'faculties' => $faculties
        ]);
    }
}
