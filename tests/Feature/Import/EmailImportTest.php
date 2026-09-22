<?php

use App\Livewire\Admin\Import\ImportCsv;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function emailImportUser(string $role, ?string $email = null): User
{
    $user = User::create(['name' => "{$role} " . uniqid(), 'email' => $email, 'password' => null]);
    $user->forceFill(['role' => $role])->save();

    return $user->fresh();
}

function emailImportLecturer(string $staff, ?string $email = null): User
{
    $user = emailImportUser('Lecturer', $email);
    Lecturer::create(['staff_number' => $staff, 'users_id' => $user->id]);

    return $user;
}

function emailImportStudent(string $matric, ?string $email = null): User
{
    $user = emailImportUser('Student', $email);
    Student::create(['matric_number' => $matric, 'users_id' => $user->id]);

    return $user;
}

function emailCsv(string $body): UploadedFile
{
    return UploadedFile::fake()->createWithContent('email.csv', "type,identifier,email\n" . $body);
}

beforeEach(function () {
    Storage::fake('local');
    $this->admin = emailImportUser('Admin', 'admin@uis.edu.my');
});

it('updates emails for existing lecturers and students, lowercased', function () {
    $lect = emailImportLecturer('1454');
    $stud = emailImportStudent('2552001');

    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailFile', emailCsv("lecturer,1454, Someone@UIS.edu.my \nstudent,2552001,2552001@undergrad.uis.edu.my\n"))
        ->assertSet('emailUpdateCount', 2)
        ->assertSet('emailErrorCount', 0)
        ->call('importEmail');

    expect($lect->fresh()->email)->toBe('someone@uis.edu.my')
        ->and($stud->fresh()->email)->toBe('2552001@undergrad.uis.edu.my');
});

it('counts unchanged emails and does not rewrite them', function () {
    emailImportLecturer('1454', 'someone@uis.edu.my');

    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailFile', emailCsv("lecturer,1454,someone@uis.edu.my\n"))
        ->assertSet('emailUnchangedCount', 1)
        ->assertSet('emailUpdateCount', 0);
});

it('never creates users for unknown identifiers', function () {
    $before = User::count();

    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailFile', emailCsv("student,NOPE999,nope@undergrad.uis.edu.my\n"))
        ->assertSet('emailErrorCount', 1)
        ->assertSet('emailUpdateCount', 0);

    expect(User::count())->toBe($before);
});

it('rejects invalid emails and unknown types', function () {
    emailImportLecturer('1454');

    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailFile', emailCsv("lecturer,1454,not-an-email\nstaff,1454,x@uis.edu.my\n"))
        ->assertSet('emailErrorCount', 2)
        ->assertSet('emailUpdateCount', 0);
});

it('rejects the same email used twice in the file', function () {
    emailImportLecturer('1454');
    emailImportLecturer('1455');

    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailFile', emailCsv("lecturer,1454,shared@uis.edu.my\nlecturer,1455,shared@uis.edu.my\n"))
        ->assertSet('emailUpdateCount', 1)
        ->assertSet('emailErrorCount', 1);
});

it('rejects an email that already belongs to another account', function () {
    emailImportLecturer('1454', 'taken@uis.edu.my');
    $other = emailImportLecturer('1455');

    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailFile', emailCsv("lecturer,1455,taken@uis.edu.my\n"))
        ->assertSet('emailErrorCount', 1)
        ->assertSet('emailUpdateCount', 0);

    expect($other->fresh()->email)->toBeNull();
});

it('matches staff numbers regardless of leading zeros', function () {
    $a = emailImportLecturer('0132');   // e-Campus style, stored as "132"
    $b = emailImportLecturer('700');    // CLIC style

    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailFile', emailCsv("lecturer,132,a@uis.edu.my\nlecturer,00700,b@uis.edu.my\n"))
        ->assertSet('emailErrorCount', 0)
        ->assertSet('emailUpdateCount', 2)
        ->call('importEmail');

    expect($a->fresh()->email)->toBe('a@uis.edu.my')
        ->and($b->fresh()->email)->toBe('b@uis.edu.my');
});

it('rejects a file without the required header', function () {
    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailFile', UploadedFile::fake()->createWithContent('email.csv', "a,b,c\nlecturer,1454,x@uis.edu.my\n"))
        ->assertSet('emailShowPreview', false);
});

it('forbids a non-admin from running the email import', function () {
    $lecturer = emailImportLecturer('1454');

    Livewire::actingAs($lecturer)
        ->test(ImportCsv::class)
        ->assertForbidden();
});

it('refuses a tampered import reference', function () {
    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('emailShowPreview', true)
        ->call('importEmail')
        ->assertForbidden();
});
