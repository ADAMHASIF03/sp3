<?php

namespace App\Livewire\Admin\Lecturer;

use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Support\DepartmentTagging;
use App\Support\StaffNumber;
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
 * Admin → Lecturers (PowerGrid, SP3 theme).
 *
 * This table changes nothing itself. Each row's Actions menu (a Flux
 * dropdown, actionsFromView()) only dispatches an event to the page,
 * LecturerList, which confirms where needed and makes the change with its
 * own admin checks. So the rules for each action live in one place.
 *
 * Tabs are the quick lists admins need: the HODs, and the problems to fix
 * before evaluation week (no department, no email, never signed in...). Their badges count the whole
 * university, not the current search. The dashboard and the academic session
 * warning link here with ?tagging=untagged_teaching, so the two old URL
 * values open the matching tab; anything else is ignored.
 *
 * No export: the list holds staff emails.
 *
 * Every Livewire public property is client-writable. PowerGrid locks its own
 * keys (primaryKey, tableName, activeTab), whitelists sort fields against
 * declared columns and caps per-page via config. $tagging / $account are only
 * read once, in mount(), and only values that name a tab are used. Both
 * filters cast their value to an integer, or ignore it.
 */
final class LecturerTable extends PowerGridComponent
{
    public string $tableName = 'lecturer-table';

    public string $primaryKey = 'lecturer_id';

    public string $sortField = 'users.name';

    /** Old link: ?tagging=untagged | untagged_teaching. Read in mount() only. */
    #[Url(as: 'tagging', except: '')]
    public string $tagging = '';

    /** Old link: ?account=no_email | not_activated. Read in mount() only. */
    #[Url(as: 'account', except: '')]
    public string $account = '';

    /** Tab key => label. */
    private const TABS = [
        'all'               => 'All',
        'hod'               => 'HOD',
        'untagged_teaching' => 'No department · teaching now',
        'untagged'          => 'No department',
        'no_faculty'        => 'No faculty',
        'no_email'          => 'No email',
        'not_activated'     => 'Never signed in',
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

        $fromLink = match (true) {
            in_array($this->tagging, ['untagged', 'untagged_teaching'], true) => $this->tagging,
            in_array($this->account, ['no_email', 'not_activated'], true)   => $this->account,
            default                                                          => null,
        };

        if ($fromLink !== null && $this->tabExists($fromLink)) {
            $this->activeTab = $fromLink;
        }

        // From here the tabs drive the list; clear the old values so the URL
        // does not keep saying "untagged" after the admin picks another tab.
        $this->tagging = '';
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

        // User joined (name / email / signed-in state in the same query, and
        // sorting by name). Faculty and departments: eager-loaded for the
        // current page only. Subjects this session: a sub-select.
        return Lecturer::query()
            ->leftJoin('users', 'users.id', '=', 'lecturers.users_id')
            ->select('lecturers.*', 'users.name as user_name', 'users.email as user_email')
            ->selectRaw("CASE WHEN users.id IS NOT NULL AND (users.password IS NULL OR users.password = '') THEN 1 ELSE 0 END AS never_signed_in")
            ->with([
                'faculty:faculty_id,faculty_name',
                'department:department_id,name,head_lecturer_id',
                'headedDepartment:department_id,name,head_lecturer_id',
            ])
            ->withCount([
                'teachingAssignments as subjects_count' => fn ($q) => $q->whereIn('academic_sessions_id', $current),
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
            ->add('lecturer_id')
            ->add('name_cell', fn (Lecturer $l) => $this->nameCell($l))
            ->add('staff_number')
            ->add('subjects_count')
            // Plain string: PowerGrid escapes it. (Escaping here too showed "&" as "&amp;".)
            ->add('faculty_cell', fn (Lecturer $l) => $l->faculty
                ? $l->faculty->faculty_name
                : $this->badge('No faculty', 'amber'))
            ->add('department_cell', fn (Lecturer $l) => $this->departmentCell($l))
            ->add('access_cell', fn (Lecturer $l) => $this->accessCell($l));
    }

    public function columns(): array
    {
        return [
            Column::make('Lecturer', 'name_cell', 'users.name')
                ->sortable(),

            Column::make('Staff no.', 'staff_number', 'lecturers.staff_number')
                ->searchable()
                ->sortable(),

            Column::make('Subjects this session', 'subjects_count')
                ->sortable(),

            Column::make('Faculty', 'faculty_cell'),

            Column::make('Department', 'department_cell'),

            Column::make('Report access', 'access_cell'),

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
                        $query->where('lecturers.faculty_id', $id);
                    }
                }),

            // Only the chosen faculty's departments (empty until one is chosen).
            Filter::select('department_cell', 'department_id')
                ->depends(['faculty_id'])
                ->dataSource(fn (array $depends) => $this->departmentOptions($depends['faculty_id'] ?? null))
                ->optionValue('department_id')
                ->optionLabel('name')
                ->builder(function (Builder $query, mixed $value): void {
                    if (($id = $this->intOrNull($value)) !== null) {
                        $query->where('lecturers.department_id', $id);
                    }
                }),
        ];
    }

    /** Rows for the active tab. Keys come from TABS only (PowerGrid checks). */
    public function tabQuery(string $tab, mixed $query): mixed
    {
        return match ($tab) {
            'untagged_teaching' => $query
                ->whereNull('lecturers.department_id')
                ->whereHas('teachingAssignments', fn ($t) => $t->whereIn('academic_sessions_id', $this->currentSessionIds())),
            // HOD = appointed head of a department (departments.head_lecturer_id).
            'hod'           => $query->whereHas('headedDepartment'),
            'untagged'      => $query->whereNull('lecturers.department_id'),
            'no_faculty'    => $query->whereNull('lecturers.faculty_id'),
            // Brackets matter: without the inner where(), the OR escapes the
            // user match and every lecturer is listed.
            'no_email'      => $query->whereHas('user', fn ($u) => $u->where(fn ($w) => $w->whereNull('email')->orWhere('email', ''))),
            'not_activated' => $query->whereHas('user', fn ($u) => $u->where(fn ($w) => $w->whereNull('password')->orWhere('password', ''))),
            default         => $query,
        };
    }

    /** Whole-university counts; a problem tab with nothing in it shows no badge. */
    public function tabBadge(string $tab): int|string|null
    {
        $count = $this->tabCounts()[$tab] ?? null;

        return ($tab === 'all' || $count) ? $count : null;
    }

    /** Row Actions menu: a Flux dropdown that only dispatches events to the page. */
    public function actionsFromView(Lecturer $row): View
    {
        return view('livewire.admin.lecturer.partials.lecturer-actions', ['row' => $row]);
    }

    public function noDataLabel(): string
    {
        return 'No lecturers found.';
    }

    /* ------------------------------------------------------------ helpers */

    /** "0132" typed from a staff card finds the stored "132". */
    protected function beforeSearch(string $field, ?string $search): ?string
    {
        return $field === 'staff_number' && filled($search)
            ? StaffNumber::normalize($search)
            : $search;
    }

    /** @return array<string, int> */
    protected function tabCounts(): array
    {
        if ($this->tabCounts !== null) {
            return $this->tabCounts;
        }

        $row = DB::table('lecturers')
            ->leftJoin('users', 'users.id', '=', 'lecturers.users_id')
            ->selectRaw('COUNT(*) AS all_count')
            ->selectRaw('(SELECT COUNT(DISTINCT departments.head_lecturer_id) FROM departments WHERE departments.head_lecturer_id IS NOT NULL) AS hod')
            ->selectRaw('SUM(CASE WHEN lecturers.department_id IS NULL THEN 1 ELSE 0 END) AS untagged')
            ->selectRaw('SUM(CASE WHEN lecturers.faculty_id IS NULL THEN 1 ELSE 0 END) AS no_faculty')
            ->selectRaw("SUM(CASE WHEN users.id IS NOT NULL AND (users.email IS NULL OR users.email = '') THEN 1 ELSE 0 END) AS no_email")
            ->selectRaw("SUM(CASE WHEN users.id IS NOT NULL AND (users.password IS NULL OR users.password = '') THEN 1 ELSE 0 END) AS not_activated")
            ->first();

        return $this->tabCounts = [
            'all'               => (int) ($row->all_count ?? 0),
            'hod'               => (int) ($row->hod ?? 0),
            'untagged_teaching' => DepartmentTagging::untaggedTeachingCount($this->currentSessionIds()),
            'untagged'          => (int) ($row->untagged ?? 0),
            'no_faculty'        => (int) ($row->no_faculty ?? 0),
            'no_email'          => (int) ($row->no_email ?? 0),
            'not_activated'     => (int) ($row->not_activated ?? 0),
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

    /** @return Collection<int, Department> */
    private function departmentOptions(mixed $facultyId): Collection
    {
        $id = $this->intOrNull($facultyId);

        return $id === null
            ? collect()
            : Department::query()->where('faculty_id', $id)->orderBy('name')->get(['department_id', 'name']);
    }

    private function nameCell(Lecturer $l): HtmlString
    {
        return new HtmlString(Blade::render(<<<'BLADE'
            <div class="min-w-0">
                <flux:link :href="route('admin.lecturer.show', $id)" wire:navigate class="font-medium">{{ $name }}</flux:link>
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
                'id'    => $l->lecturer_id,
                'name'  => $l->user_name ?: 'No name',
                'email' => $l->user_email,
                'never' => (bool) $l->never_signed_in,
            ]));
    }

    private function departmentCell(Lecturer $l): HtmlString|string
    {
        if (! $l->department) {
            return $this->badge('No department', 'amber');
        }

        return new HtmlString(Blade::render(<<<'BLADE'
            <div>
                <div>{{ $name }}</div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $by }}</div>
            </div>
            BLADE, [
                'name' => $l->department->name,
                'by'   => $l->department_tagged_by === 'admin' ? 'Set by admin' : 'Self-tagged',
            ]));
    }

    private function accessCell(Lecturer $l): HtmlString|string
    {
        if (! $l->headedDepartment && ! $l->can_view_faculty_reports) {
            return '—';
        }

        return new HtmlString(Blade::render(<<<'BLADE'
            <div class="flex flex-wrap gap-1">
                @if ($hod)
                    <flux:badge size="sm" color="blue" title="HOD of {{ $hod }}">HOD</flux:badge>
                @endif
                @if ($faculty)
                    <flux:badge size="sm" color="indigo">Faculty reports</flux:badge>
                @endif
            </div>
            BLADE, [
                'hod'     => $l->headedDepartment?->name,
                'faculty' => (bool) $l->can_view_faculty_reports,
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
