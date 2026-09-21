<?php

/**
 * The download route takes a UUID straight from the URL and hands back a PDF
 * of evaluation scores. That is the classic IDOR shape, and CLAUDE.md is
 * explicit: "Every route with a bound model needs an object-level check, not
 * just a role check."
 *
 * These tests fix the behaviour in place so a later refactor can't quietly
 * downgrade the check to "is logged in".
 */

use App\Models\User;
use App\Support\ReportExport;
use Illuminate\Support\Facades\Storage;

function makeUser(string $role = 'Lecturer'): User
{
    $user = User::create([
        'name'     => "{$role} " . uniqid(),
        'email'    => uniqid() . '@t.local',
        'password' => 'x',
    ]);

    return $user->forceFill(['role' => $role])->fresh();
}

/** Puts a finished export on disk and in the cache, owned by $owner. */
function completedExport(User $owner, string $filename = 'laporan.pdf'): string
{
    $id = ReportExport::newId();

    ReportExport::queued($id, $owner->id, $filename);
    Storage::disk(ReportExport::DISK)->put(ReportExport::path($id), '%PDF-1.4 fake');
    ReportExport::ready($id);

    return $id;
}

beforeEach(function () {
    Storage::fake(ReportExport::DISK);

    $this->owner     = makeUser();
    $this->otherUser = makeUser();
});

it('lets the owner download their own export', function () {
    $id = completedExport($this->owner, 'LaporanSoalSelidik_ACC101.pdf');

    $this->actingAs($this->owner)
        ->get(route('reports.export.download', $id))
        ->assertOk()
        ->assertDownload('LaporanSoalSelidik_ACC101.pdf');
});

it('does not let another user download it', function () {
    $id = completedExport($this->owner);

    // 404, not 403: a wrong guess must not confirm that the export exists.
    $this->actingAs($this->otherUser)
        ->get(route('reports.export.download', $id))
        ->assertNotFound();
});

it('does not let a guest download it', function () {
    $id = completedExport($this->owner);

    $this->get(route('reports.export.download', $id))
        ->assertRedirect(route('login'));
});

it('rejects an id that is not a uuid before it reaches the filesystem', function (string $id) {
    $this->actingAs($this->owner)
        ->get('/reports/export/' . $id)
        ->assertNotFound();
})->with([
    'traversal'   => '..%2F..%2F.env',
    'plain word'  => 'exports',
    'sql-ish'     => "1'%20OR%20'1'='1",
    'empty-ish'   => '.',
]);

it('404s while the render is still queued', function () {
    $id = ReportExport::newId();
    ReportExport::queued($id, $this->owner->id, 'laporan.pdf');

    $this->actingAs($this->owner)
        ->get(route('reports.export.download', $id))
        ->assertNotFound();
});

it('404s when the export failed', function () {
    $id = ReportExport::newId();
    ReportExport::queued($id, $this->owner->id, 'laporan.pdf');
    ReportExport::failed($id, 'Chromium crashed');

    $this->actingAs($this->owner)
        ->get(route('reports.export.download', $id))
        ->assertNotFound();
});

it('404s when the cache entry is ready but the file is gone', function () {
    $id = completedExport($this->owner);

    Storage::disk(ReportExport::DISK)->delete(ReportExport::path($id));

    $this->actingAs($this->owner)
        ->get(route('reports.export.download', $id))
        ->assertNotFound();
});

it('does not expose another user record through findForUser', function () {
    $id = completedExport($this->owner);

    expect(ReportExport::findForUser($id, $this->otherUser->id))->toBeNull()
        ->and(ReportExport::findForUser($id, $this->owner->id))->not->toBeNull();
});
