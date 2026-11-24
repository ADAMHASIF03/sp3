<?php

namespace App\Livewire\Admin\Student;

use App\Models\AcademicSession;
use App\Models\Faculty;
use App\Models\Programme;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Admin → Students (PowerGrid, SP3 theme). Built the same way as
 * Admin → Lecturers (LecturerTable).
 *
 * This table changes nothing itself. The row Actions menu (a Flux dropdown,
 * actionsFromView()) only dispatches an event to the page, StudentList, which
 * confirms and acts with its own admin check.
 *
 * Only accounts with the Student role are listed (inner join on users).
 *
 * Tabs are the students who cannot evaluate yet: no subjects this session, no
 * email (no verification code, so no sign-in), never signed in. Their badges
 * count all students, not the current search. The old ?account=no_email |
 * not_activated links open the matching tab; anything else is ignored.
 *
 * No export: the list holds student emails.
 *
 * Every Livewire public property is client-writable. PowerGrid locks its own
 * keys (primaryKey, tableName, activeTab) and whitelists sort fields. $account
 * is only read once, in mount(), and only values that name a tab are used.
 * Both filters cast their value to an integer, or ignore it.
 */
final class StudentTable extends PowerGridComponent
{
    public string $tableName = 'student-table';

    public string $primaryKey = 'student_id';

    public string $sortField = 'users.name';

    /** Old link: ?account=no_email | not_activated. Read in mount() only. */
    #[Url(as: 'account', except: '')]
    public string $account = '';

    /** Tab key => label. */
    private const TABS = [
        'all'           => 'All',
        'no_subjects'   => 'No subjects this session',
        'no_email'      => 'No email',
        'not_activated' => 'Never signed in',
    ];

    /** Per request only (protected: never serialized to the browser). */
    protected ?Collection $currentIds = null;

    protected ?array $tabCounts = null;

    public function boot(): void
    {
        // Route middleware + Livewire persistent middleware already restrict
        // this to admins. Checked again here because the table is its own
        // Livewire endpoint.
        abort_unless(auth()->user()?->isAdmin(), 403);

        parent::boot();
    }

    public function mount(): void
    {
        parent::mount();

        if (in_array($this->account, ['no_email', 'not_activated'], true) && $this->tabExists($this->account)) {
            $this->activeTab = $this->account;
        }

        // From here the tabs drive the list; clear the old value from the URL.
        $this->account = '';
    }

    public function setUp(): array
    {
        $tabs = PowerGrid::tabs()->left();

        foreach (self::TABS as $key => $label) {
            $tabs->add($key, label: $label, badge: false);
        }

        $tabs->default('all');

        return [
            $tabs,

            PowerGrid::header()
                ->showSearchInput()
                ->showToggleColumns(),

            PowerGrid::footer()
                ->showPerPage(10, [10, 25, 50])
                ->showRecordCount(),
        ];
    }

    public function datasource(): Builder
    {
        $current = $this->currentSessionIds();

        // Inner join: student accounts only, and name / email / signed-in
        // state in the same query (and sorting by name). Programme and
        // faculty: eager-loaded for the current page only. Subjects this
        // session: a sub-select.
        return Student::query()
            ->join('users', 'users.id', '=', 'student.users_id')
            ->where('users.role', 'Student')
            ->select('student.*', 'users.name as user_name', 'users.email as user_email')
            ->selectRaw("CASE WHEN users.password IS NULL OR users.password = '' THEN 1 ELSE 0 END AS never_signed_in")
            ->with([
                'programme:programme_id,programme_code,programme_name,faculty_id',
                'programme.faculty:faculty_id,faculty_name',
            ])
            ->withCount([
                'enrollments as subjects_count' => fn ($q) => $q->whereIn('academic_sessions_id', $current),
            ]);
    }

    /** Name and email are searched on the user account. */
    public function relationSearch(): array
    {
        return ['user' => ['name', 'email']];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('student_id')
            ->add('name_cell', fn (Student $s) => $this->nameCell($s))
            ->add('matric_number')
            ->add('subjects_count')
            ->add('programme_cell', fn (Student $s) => $this->programmeCell($s))
            // Plain string: PowerGrid escapes it (escaping here too shows "&" as "&amp;").
            ->add('faculty_cell', fn (Student $s) => $s->programme?->faculty
                ? $s->programme->faculty->faculty_name
                : $this->badge('No faculty', 'amber'));
    }

    public function columns(): array
    {
        return [
            Column::make('Student', 'name_cell', 'users.name')
                ->sortable(),

            Column::make('Matric no.', 'matric_number', 'student.matric_number')
                ->searchable()
                ->sortable(),

            Column::make('Programme', 'programme_cell'),

            Column::make('Faculty', 'faculty_cell'),

            Column::make('Subjects this session', 'subjects_count')
                ->sortable(),

            Column::action('Actions'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('faculty_cell', 'faculty_id')
                ->dataSource($this->facultyOptions())
                ->optionValue('faculty_id')
                ->optionLabel('faculty_name')
                ->builder(function (Builder $query, mixed $value): void {
                    if (($id = $this->intOrNull($value)) !== null) {
                        $query->whereHas('programme', fn ($p) => $p->where('faculty_id', $id));
                    }
                }),

            // Only the chosen faculty's programmes (empty until one is chosen).
            Filter::select('programme_cell', 'programme_id')
                ->depends(['faculty_id'])
                ->dataSource(fn (array $depends) => $this->programmeOptions($depends['faculty_id'] ?? null))
                ->optionValue('programme_id')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    if (($id = $this->intOrNull($value)) !== null) {
                        $query->where('student.programme_id', $id);
                    }
                }),
        ];
    }

    /** Rows for the active tab. Keys come from TABS only (PowerGrid checks). */
    public function tabQuery(string $tab, mixed $query): mixed
    {
        // The user is already joined (users.*), so these read it directly.
        return match ($tab) {
            'no_subjects'   => $query->whereDoesntHave('enrollments', fn ($e) => $e->whereIn('academic_sessions_id', $this->currentSessionIds())),
            'no_email'      => $query->where(fn ($w) => $w->whereNull('users.email')->orWhere('users.email', '')),
            'not_activated' => $query->where(fn ($w) => $w->whereNull('users.password')->orWhere('users.password', '')),
            default         => $query,
        };
    }

    /** Counts over all students; a problem tab with nothing in it shows no badge. */
    public function tabBadge(string $tab): int|string|null
    {
        $count = $this->tabCounts()[$tab] ?? null;

        return ($tab === 'all' || $count) ? $count : null;
    }

    /** Row Actions menu: a Flux dropdown that only dispatches events to the page. */
    public function actionsFromView(Student $row): View
    {
        return view('livewire.admin.student.partials.student-actions', ['row' => $row]);
    }

    public function noDataLabel(): string
    {
        return 'No students found.';
    }

    /* ------------------------------------------------------------ helpers */

    /** @return array<string, int> */
    protected function tabCounts(): array
    {
        if ($this->tabCounts !== null) {
            return $this->tabCounts;
        }

        $current = $this->currentSessionIds();

        $row = DB::table('student')
            ->join('users', 'users.id', '=', 'student.users_id')
            ->where('users.role', 'Student')
            ->selectRaw('COUNT(*) AS all_count')
            ->selectRaw("SUM(CASE WHEN users.email IS NULL OR users.email = '' THEN 1 ELSE 0 END) AS no_email")
            ->selectRaw("SUM(CASE WHEN users.password IS NULL OR users.password = '' THEN 1 ELSE 0 END) AS not_activated")
            ->first();

        $enrolled = $current->isEmpty() ? 0 : DB::table('student')
            ->join('users', 'users.id', '=', 'student.users_id')
            ->where('users.role', 'Student')
            ->whereExists(fn ($q) => $q->from('subject_enrollment')
                ->whereColumn('subject_enrollment.student_id', 'student.student_id')
                ->whereIn('subject_enrollment.academic_sessions_id', $current))
            ->count();

        $all = (int) ($row->all_count ?? 0);

        return $this->tabCounts = [
            'all'           => $all,
            'no_subjects'   => $all - $enrolled,
            'no_email'      => (int) ($row->no_email ?? 0),
            'not_activated' => (int) ($row->not_activated ?? 0),
        ];
    }

    protected function currentSessionIds(): Collection
    {
        return $this->currentIds ??= AcademicSession::currentIds();
    }

    private function intOrNull(mixed $value): ?int
    {
        $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

        return $id === false ? null : $id;
    }

    /** @return Collection<int, Faculty> */
    private function facultyOptions(): Collection
    {
        return Faculty::query()->orderBy('faculty_name')->get(['faculty_id', 'faculty_name']);
    }

    /** @return Collection<int, Programme> */
    private function programmeOptions(mixed $facultyId): Collection
    {
        $id = $this->intOrNull($facultyId);

        if ($id === null) {
            return collect();
        }

        return Programme::query()
            ->where('faculty_id', $id)
            ->orderBy('programme_code')
            ->get(['programme_id', 'programme_code', 'programme_name'])
            ->each(fn (Programme $p) => $p->setAttribute('label', "{$p->programme_code} — {$p->programme_name}"));
    }

    private function nameCell(Student $s): HtmlString
    {
        return new HtmlString(Blade::render(<<<'BLADE'
            <div class="min-w-0">
                <flux:link :href="route('admin.student.show', $id)" wire:navigate class="font-medium">{{ $name }}</flux:link>
                <div class="mt-0.5 flex flex-wrap items-center gap-1 text-xs text-zinc-500 dark:text-zinc-400">
                    @if (filled($email))
                        <span>{{ $email }}</span>
                    @else
                        <flux:badge size="sm" color="red">No email · cannot sign in</flux:badge>
                    @endif
                    @if ($never)
                        <flux:badge size="sm" color="zinc">Never signed in</flux:badge>
                    @endif
                </div>
            </div>
            BLADE, [
                'id'    => $s->student_id,
                'name'  => $s->user_name ?: 'No name',
                'email' => $s->user_email,
                'never' => (bool) $s->never_signed_in,
            ]));
    }

    private function programmeCell(Student $s): HtmlString
    {
        if (! $s->programme) {
            return $this->badge('No programme', 'amber');
        }

        return new HtmlString(Blade::render(<<<'BLADE'
            <div title="{{ $name }}">
                <div class="font-medium">{{ $code }}</div>
                <div class="max-w-56 truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $name }}</div>
            </div>
            BLADE, [
                'code' => $s->programme->programme_code,
                'name' => $s->programme->programme_name,
            ]));
    }

    private function badge(string $text, string $color): HtmlString
    {
        return new HtmlString(Blade::render(
            '<flux:badge size="sm" :color="$color">{{ $text }}</flux:badge>',
            ['text' => $text, 'color' => $color],
        ));
    }
}
