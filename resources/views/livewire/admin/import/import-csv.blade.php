<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="mx-auto max-w-4xl">
        <div class="skydash-card">
            <div class="skydash-card-head">
                <h2 class="skydash-card-title text-xl sm:text-2xl">Import Reference Data</h2>
                <p class="skydash-card-sub">Upload CSV files in order — each step depends on the ones above it.</p>
            </div>
            <div class="hs-accordion-group mt-6" data-hs-accordion-always-open>

                {{-- ==================== 1. FACULTY ==================== --}}
                <div class="hs-accordion border-t pt-2" id="acc-faculty" style="border-color: var(--skydash-row-border);">
                    <button class="hs-accordion-toggle flex w-full items-center justify-between gap-x-3 py-4 text-start"
                            aria-expanded="false" aria-controls="acc-faculty-content">
                        <span class="flex items-center gap-x-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--skydash-primary-600)] text-sm font-semibold text-white">1</span>
                            <span>
                                <span class="block text-lg font-semibold text-gray-800 dark:text-neutral-200" >Faculty</span>
                                <span class="block text-xs text-muted">
                                    Header row required, exact column names, comma-separated.
        Existing faculties are matched on <code class="font-mono">faculty_code</code> and updated;
        new codes are added. Nothing is deleted.
                                </span>
                                <span class="block text-xs text-gray-500 dark:text-neutral-400">Columns: faculty_code, faculty_name</span>
                            </span>
                        </span>
                        <svg class="hs-accordion-active:rotate-180 size-5 shrink-0 text-gray-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="acc-faculty-content" wire:ignore.self class="hs-accordion-content hidden w-full overflow-hidden transition-[height] duration-300" role="region">
                        <div class="pb-6">
                            @if (!$facultyShowPreview)
                                <div class="space-y-2">
                                    <label class="skydash-label">CSV File</label>
                                    <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg transition-colors hover:border-[var(--skydash-primary-600)]" style="border-color: var(--skydash-row-border);">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="text-sm text-gray-600 dark:text-neutral-400">
                                                <label for="facultyFile" class="relative cursor-pointer rounded-md font-medium text-[var(--skydash-primary-600)] hover:opacity-80">
                                                    <span>Upload faculty.csv</span>
                                                    <input wire:model="facultyFile" id="facultyFile" type="file" accept=".csv,.txt" class="sr-only">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">CSV up to 2MB</p>
                                        </div>
                                    </div>
                                    @error('facultyFile') <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span> @enderror

                                    <div class="mt-4 p-4 rounded-lg border" style="border-color: var(--skydash-row-border);">
                                        <h4 class="text-sm font-medium text-gray-800 dark:text-neutral-200 mb-2">Expected format:</h4>
                                        <div class="text-xs text-gray-600 dark:text-neutral-400 font-mono p-2 rounded border overflow-x-auto" style="border-color: var(--skydash-row-border);">
                                            faculty_code,faculty_name<br>S7,FACULTY OF EDUCATION<br>S8,FACULTY OF COMPUTING
                                        </div>
                                        <button type="button" wire:click="downloadTemplate('faculty')" class="mt-3 inline-flex items-center gap-x-2 rounded-lg border px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-neutral-300" style="border-color: var(--skydash-row-border);">Download template</button>
                                    </div>

                                    <div wire:loading wire:target="facultyFile" class="flex items-center justify-center py-4">
                                        <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]"></div>
                                        <span class="ml-2 text-sm text-gray-600 dark:text-neutral-400">Parsing CSV...</span>
                                    </div>
                                </div>
                            @endif



                            @if (!empty($facultyErrors))
                                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/20">
                                    <h4 class="font-medium text-red-800 dark:text-red-400 mb-3">{{ count($facultyErrors) }} row(s) skipped</h4>
                                    <div class="max-h-40 overflow-y-auto">
                                        <table class="min-w-full">
                                            <tbody class="divide-y divide-red-200">
                                                @foreach ($facultyErrors as $error)
                                                    <tr>
                                                        <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 align-top">Row {{ $error['row'] }}</td>
                                                        <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400 align-top">{{ $error['data']['faculty_code'] ?: 'Empty' }}</td>
                                                        <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400">
                                                            <ul class="list-disc list-inside">@foreach ($error['errors'] as $err)<li>{{ $err }}</li>@endforeach</ul>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            @if ($facultyShowPreview && !empty($facultyRows))
                                <div class="space-y-6">
                                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/20">
                                        <h4 class="font-medium text-green-800 dark:text-green-400 mb-3">{{ count($facultyRows) }} faculty row(s) ready to import</h4>
                                        <div class="max-h-60 overflow-y-auto border rounded" style="border-color: var(--skydash-row-border);">
                                            <table class="skydash-table">
                                                <thead class="skydash-thead"><tr><th class="text-start">Row</th><th class="text-start">Faculty Code</th><th class="text-start">Faculty Name</th></tr></thead>
                                                <tbody class="skydash-tbody">
                                                    @foreach (array_slice($facultyRows, 0, 10) as $row)
                                                        <tr><td class="text-sm">{{ $row['row_number'] }}</td><td class="text-sm font-semibold">{{ $row['faculty_code'] }}</td><td class="text-sm">{{ $row['faculty_name'] }}</td></tr>
                                                    @endforeach
                                                    @if (count($facultyRows) > 10)<tr><td colspan="3" class="text-center text-sm text-gray-500">... and {{ count($facultyRows) - 10 }} more rows</td></tr>@endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="flex gap-4">
                                        <button wire:click="importFaculty" wire:loading.attr="disabled" wire:target="importFaculty" class="skydash-btn skydash-btn-primary">
                                            <div wire:loading wire:target="importFaculty" class="inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                                            <span wire:loading.remove wire:target="importFaculty">Import {{ count($facultyRows) }} Faculty</span>
                                            <span wire:loading wire:target="importFaculty">Importing...</span>
                                        </button>
                                        <button wire:click="$set('facultyShowPreview', false)" class="skydash-btn skydash-btn-secondary">Cancel</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ==================== 2. DEPARTMENT ==================== --}}
                <div class="hs-accordion border-t pt-2" id="acc-department" style="border-color: var(--skydash-row-border);">
                    <button class="hs-accordion-toggle flex w-full items-center justify-between gap-x-3 py-4 text-start"
                            aria-expanded="false" aria-controls="acc-department-content">
                        <span class="flex items-center gap-x-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--skydash-primary-600)] text-sm font-semibold text-white">2</span>
                            <span>
                                <span class="block text-lg font-semibold text-gray-800 dark:text-neutral-200">Department</span>
                                <span class="block text-xs text-muted">
                                    Matched on <code class="font-mono">department_code</code> and updated; new codes are added.
                                    Every department must belong to an existing faculty.
                                </span>
                                <span class="block text-xs text-gray-500 dark:text-neutral-400">Columns: department_code, department_name, faculty_code · needs step 1</span>
                            </span>
                        </span>
                        <svg class="hs-accordion-active:rotate-180 size-5 shrink-0 text-gray-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="acc-department-content" wire:ignore.self class="hs-accordion-content hidden w-full overflow-hidden transition-[height] duration-300" role="region">
                        <div class="pb-6">
                            @if (!$departmentShowPreview)
                                <div class="space-y-2">
                                    <label class="skydash-label">CSV File</label>
                                    <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg transition-colors hover:border-[var(--skydash-primary-600)]" style="border-color: var(--skydash-row-border);">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="text-sm text-gray-600 dark:text-neutral-400">
                                                <label for="departmentFile" class="relative cursor-pointer rounded-md font-medium text-[var(--skydash-primary-600)] hover:opacity-80">
                                                    <span>Upload department.csv</span>
                                                    <input wire:model="departmentFile" id="departmentFile" type="file" accept=".csv,.txt" class="sr-only">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">CSV up to 2MB</p>
                                        </div>
                                    </div>
                                    @error('departmentFile') <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span> @enderror

                                    <div class="mt-4 p-4 rounded-lg border" style="border-color: var(--skydash-row-border);">
                                        <h4 class="text-sm font-medium text-gray-800 dark:text-neutral-200 mb-2">Expected format:</h4>
                                        <div class="text-xs text-gray-600 dark:text-neutral-400 font-mono p-2 rounded border overflow-x-auto" style="border-color: var(--skydash-row-border);">
                                            department_code,department_name,faculty_code<br>JPA,JABATAN PERAKAUNAN,S7<br>JEK,JABATAN EKONOMI &amp; KEWANGAN,S7
                                        </div>
                                        <button type="button" wire:click="downloadTemplate('department')" class="mt-3 inline-flex items-center gap-x-2 rounded-lg border px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-neutral-300" style="border-color: var(--skydash-row-border);">Download template</button>
                                    </div>

                                    <div wire:loading wire:target="departmentFile" class="flex items-center justify-center py-4">
                                        <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]"></div>
                                        <span class="ml-2 text-sm text-gray-600 dark:text-neutral-400">Parsing CSV...</span>
                                    </div>
                                </div>
                            @endif

                            @if (!empty($departmentErrors))
                                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/20">
                                    <h4 class="font-medium text-red-800 dark:text-red-400 mb-3">{{ count($departmentErrors) }} row(s) skipped</h4>
                                    <div class="max-h-40 overflow-y-auto">
                                        <table class="min-w-full"><tbody class="divide-y divide-red-200">
                                            @foreach ($departmentErrors as $error)
                                                <tr>
                                                    <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 align-top">Row {{ $error['row'] }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400 align-top">{{ $error['data']['department_code'] ?: '(no code)' }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400"><ul class="list-disc list-inside">@foreach ($error['errors'] as $err)<li>{{ $err }}</li>@endforeach</ul></td>
                                                </tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                </div>
                            @endif

                            @if ($departmentShowPreview && !empty($departmentRows))
                                <div class="space-y-6">
                                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/20">
                                        <h4 class="font-medium text-green-800 dark:text-green-400 mb-3">{{ count($departmentRows) }} row(s) ready — {{ collect($departmentRows)->where('is_new', true)->count() }} new, {{ collect($departmentRows)->where('is_new', false)->count() }} update</h4>
                                        <div class="max-h-60 overflow-y-auto border rounded" style="border-color: var(--skydash-row-border);">
                                            <table class="skydash-table">
                                                <thead class="skydash-thead"><tr><th class="text-start">Row</th><th class="text-start">Code</th><th class="text-start">Name</th><th class="text-start">Faculty</th><th class="text-start">Status</th></tr></thead>
                                                <tbody class="skydash-tbody">
                                                    @foreach (array_slice($departmentRows, 0, 10) as $row)
                                                        <tr>
                                                            <td class="text-sm">{{ $row['row_number'] }}</td>
                                                            <td class="text-sm font-semibold">{{ $row['department_code'] }}</td>
                                                            <td class="skydash-td--wrap max-w-[20rem] text-sm">{{ $row['department_name'] }}</td>
                                                            <td class="text-sm">{{ $row['faculty_code'] }}</td>
                                                            <td class="text-sm">
                                                                @if ($row['is_new'])<span class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-500">New</span>
                                                                @else<span class="inline-flex rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800 dark:bg-blue-800/30 dark:text-blue-400">Update</span>@endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    @if (count($departmentRows) > 10)<tr><td colspan="5" class="text-center text-sm text-gray-500">... and {{ count($departmentRows) - 10 }} more rows</td></tr>@endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="flex gap-4">
                                        <button wire:click="importDepartment" wire:loading.attr="disabled" wire:target="importDepartment" class="skydash-btn skydash-btn-primary">
                                            <div wire:loading wire:target="importDepartment" class="inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                                            <span wire:loading.remove wire:target="importDepartment">Import {{ count($departmentRows) }} Department(s)</span>
                                            <span wire:loading wire:target="importDepartment">Importing...</span>
                                        </button>
                                        <button wire:click="$set('departmentShowPreview', false)" class="skydash-btn skydash-btn-secondary">Cancel</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ==================== 3. PROGRAMME ==================== --}}
                <div class="hs-accordion border-t pt-2" id="acc-programme" style="border-color: var(--skydash-row-border);">
                    <button class="hs-accordion-toggle flex w-full items-center justify-between gap-x-3 py-4 text-start"
                            aria-expanded="false" aria-controls="acc-programme-content">
                        <span class="flex items-center gap-x-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--skydash-primary-600)] text-sm font-semibold text-white">3</span>
                            <span>
                                <span class="block text-lg font-semibold text-gray-800 dark:text-neutral-200">Programme</span>
                                <span class="block text-xs text-gray-500 dark:text-neutral-400">Columns: programme_code, programme_name, level, faculty_code, programme_type_name · needs step 1</span>
                            </span>
                        </span>
                        <svg class="hs-accordion-active:rotate-180 size-5 shrink-0 text-gray-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="acc-programme-content" wire:ignore.self class="hs-accordion-content hidden w-full overflow-hidden transition-[height] duration-300" role="region">
                        <div class="pb-6">
                            @if (!$programmeShowPreview)
                                <div class="space-y-2">
                                    <label class="skydash-label">CSV File</label>
                                    <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg transition-colors hover:border-[var(--skydash-primary-600)]" style="border-color: var(--skydash-row-border);">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="text-sm text-gray-600 dark:text-neutral-400">
                                                <label for="programmeFile" class="relative cursor-pointer rounded-md font-medium text-[var(--skydash-primary-600)] hover:opacity-80">
                                                    <span>Upload programme.csv</span>
                                                    <input wire:model="programmeFile" id="programmeFile" type="file" accept=".csv,.txt" class="sr-only">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">CSV up to 2MB</p>
                                        </div>
                                    </div>
                                    @error('programmeFile') <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span> @enderror

                                    <div class="mt-4 p-4 rounded-lg border" style="border-color: var(--skydash-row-border);">
                                        <h4 class="text-sm font-medium text-gray-800 dark:text-neutral-200 mb-2">Expected format:</h4>
                                        <div class="text-xs text-gray-600 dark:text-neutral-400 font-mono p-2 rounded border overflow-x-auto" style="border-color: var(--skydash-row-border);">
                                            programme_code,programme_name,level,faculty_code,programme_type_name<br>BE02,IJAZAH SARJANA MUDA PENDIDIKAN ISLAM DENGAN MULTIMEDIA (KEPUJIAN),Ijazah Sarjana Muda,S7,Diploma &amp; Ijazah Sarjana Muda (Sepenuh Masa)
                                        </div>
                                        <button type="button" wire:click="downloadTemplate('programme')" class="mt-3 inline-flex items-center gap-x-2 rounded-lg border px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-neutral-300" style="border-color: var(--skydash-row-border);">Download template</button>
                                    </div>

                                    <div wire:loading wire:target="programmeFile" class="flex items-center justify-center py-4">
                                        <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]"></div>
                                        <span class="ml-2 text-sm text-gray-600 dark:text-neutral-400">Parsing CSV...</span>
                                    </div>
                                </div>
                            @endif

                            @if (!empty($programmeErrors))
                                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/20">
                                    <h4 class="font-medium text-red-800 dark:text-red-400 mb-3">{{ count($programmeErrors) }} row(s) skipped</h4>
                                    <div class="max-h-40 overflow-y-auto">
                                        <table class="min-w-full"><tbody class="divide-y divide-red-200">
                                            @foreach ($programmeErrors as $error)
                                                <tr>
                                                    <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 align-top">Row {{ $error['row'] }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400 align-top">{{ $error['data']['programme_code'] ?: '(no code)' }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400"><ul class="list-disc list-inside">@foreach ($error['errors'] as $err)<li>{{ $err }}</li>@endforeach</ul></td>
                                                </tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                </div>
                            @endif

                            @if ($programmeShowPreview && !empty($programmeRows))
                                <div class="space-y-6">
                                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/20">
                                        <h4 class="font-medium text-green-800 dark:text-green-400 mb-3">{{ count($programmeRows) }} programme row(s) ready to import</h4>
                                        <div class="max-h-60 overflow-y-auto border rounded" style="border-color: var(--skydash-row-border);">
                                            <table class="skydash-table">
                                                <thead class="skydash-thead"><tr><th class="text-start">Code</th><th class="text-start">Name</th><th class="text-start">Level</th><th class="text-start">Faculty</th><th class="text-start">Status</th></tr></thead>
                                                <tbody class="skydash-tbody">
                                                    @foreach (array_slice($programmeRows, 0, 10) as $row)
                                                        <tr>
                                                            <td class="text-sm font-semibold">{{ $row['programme_code'] }}</td>
                                                            <td class="skydash-td--wrap max-w-[20rem] text-sm">{{ $row['programme_name'] }}</td>
                                                            <td class="text-sm">{{ $row['level'] ?: '—' }}</td>
                                                            <td class="text-sm">{{ $row['faculty_code'] }}</td>
                                                            <td class="text-sm">
                                                                @if ($row['is_new'])<span class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-500">New</span>
                                                                @else<span class="inline-flex rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800 dark:bg-blue-800/30 dark:text-blue-400">Update</span>@endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    @if (count($programmeRows) > 10)<tr><td colspan="5" class="text-center text-sm text-gray-500">... and {{ count($programmeRows) - 10 }} more rows</td></tr>@endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="flex gap-4">
                                        <button wire:click="importProgramme" wire:loading.attr="disabled" wire:target="importProgramme" class="skydash-btn skydash-btn-primary">
                                            <div wire:loading wire:target="importProgramme" class="inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                                            <span wire:loading.remove wire:target="importProgramme">Import {{ count($programmeRows) }} Programme(s)</span>
                                            <span wire:loading wire:target="importProgramme">Importing...</span>
                                        </button>
                                        <button wire:click="$set('programmeShowPreview', false)" class="skydash-btn skydash-btn-secondary">Cancel</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ==================== 4. COURSE (with credit_hours) ==================== --}}
                <div class="hs-accordion border-t pt-2" id="acc-course" style="border-color: var(--skydash-row-border);">
                    <button class="hs-accordion-toggle flex w-full items-center justify-between gap-x-3 py-4 text-start"
                            aria-expanded="false" aria-controls="acc-course-content">
                        <span class="flex items-center gap-x-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--skydash-primary-600)] text-sm font-semibold text-white">4</span>
                            <span>
                                <span class="block text-lg font-semibold text-gray-800 dark:text-neutral-200">Course</span>
                                <span class="block text-xs text-gray-500 dark:text-neutral-400">Columns: course_code, course_name, credit_hours</span>
                            </span>
                        </span>
                        <svg class="hs-accordion-active:rotate-180 size-5 shrink-0 text-gray-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="acc-course-content" wire:ignore.self class="hs-accordion-content hidden w-full overflow-hidden transition-[height] duration-300" role="region">
                        <div class="pb-6">
                            @if (!$courseShowPreview)
                                <div class="space-y-2">
                                    <label class="skydash-label">CSV File</label>
                                    <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg transition-colors hover:border-[var(--skydash-primary-600)]" style="border-color: var(--skydash-row-border);">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="text-sm text-gray-600 dark:text-neutral-400">
                                                <label for="courseFile" class="relative cursor-pointer rounded-md font-medium text-[var(--skydash-primary-600)] hover:opacity-80">
                                                    <span>Upload course.csv</span>
                                                    <input wire:model="courseFile" id="courseFile" type="file" accept=".csv,.txt" class="sr-only">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">CSV up to 2MB</p>
                                        </div>
                                    </div>
                                    @error('courseFile') <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span> @enderror

                                    <div class="mt-4 p-4 rounded-lg border" style="border-color: var(--skydash-row-border);">
                                        <h4 class="text-sm font-medium text-gray-800 dark:text-neutral-200 mb-2">Expected format:</h4>
                                        <div class="text-xs text-gray-600 dark:text-neutral-400 font-mono p-2 rounded border overflow-x-auto" style="border-color: var(--skydash-row-border);">
                                            course_code,course_name,credit_hours<br>PBIM3073,PEDAGOGI PENDIDIKAN ISLAM I,3
                                        </div>
                                        <button type="button" wire:click="downloadTemplate('course')" class="mt-3 inline-flex items-center gap-x-2 rounded-lg border px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-neutral-300" style="border-color: var(--skydash-row-border);">Download template</button>
                                    </div>

                                    <div wire:loading wire:target="courseFile" class="flex items-center justify-center py-4">
                                        <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]"></div>
                                        <span class="ml-2 text-sm text-gray-600 dark:text-neutral-400">Parsing CSV...</span>
                                    </div>
                                </div>
                            @endif

                            @if (!empty($courseErrors))
                                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/20">
                                    <h4 class="font-medium text-red-800 dark:text-red-400 mb-3">{{ count($courseErrors) }} row(s) skipped</h4>
                                    <div class="max-h-40 overflow-y-auto">
                                        <table class="min-w-full"><tbody class="divide-y divide-red-200">
                                            @foreach ($courseErrors as $error)
                                                <tr>
                                                    <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 align-top">Row {{ $error['row'] }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400 align-top">{{ $error['data']['course_code'] ?: '(no code)' }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400"><ul class="list-disc list-inside">@foreach ($error['errors'] as $err)<li>{{ $err }}</li>@endforeach</ul></td>
                                                </tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                </div>
                            @endif

                            @if ($courseShowPreview)
                                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/20">

                                    <div class="flex items-baseline justify-between mb-3">
                                        <h4 class="font-medium text-green-800 dark:text-green-400">
                                            {{ $courseValidCount }} valid row(s) ready
                                        </h4>
                                        <span class="text-xs text-green-700 dark:text-green-500">
                                            {{ $courseNewCount }} new,
                                            {{ $courseValidCount - $courseNewCount }} will be updated
                                        </span>
                                    </div>

                                    <div class="max-h-64 overflow-y-auto">
                                        <table class="min-w-full">
                                            <tbody class="divide-y divide-green-200">
                                                @foreach ($coursePreview as $row)
                                                    <tr>
                                                        <td class="px-3 py-2 text-sm align-top">{{ $row['course_code'] }}</td>
                                                        <td class="px-3 py-2 text-xs align-top">{{ $row['course_name'] }}</td>
                                                        <td class="px-3 py-2 text-xs align-top">{{ $row['credit_hours'] ?: '—' }}</td>
                                                        <td class="px-3 py-2 text-xs align-top">
                                                            @if ($row['is_new'])
                                                                <span class="text-green-700 dark:text-green-400">New</span>
                                                            @else
                                                                <span class="text-gray-500">Update</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($courseValidCount > count($coursePreview))
                                        <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                                            Showing first {{ count($coursePreview) }} of {{ $courseValidCount }} rows.
                                        </p>
                                    @endif

                                    <flux:button wire:click="importCourse" wire:loading.attr="disabled" variant="primary" class="mt-4">
                                        Import {{ $courseValidCount }} course(s)
                                    </flux:button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ==================== 5. COURSE → PROGRAMME LINKS ==================== --}}
                <div class="hs-accordion border-t pt-2" id="acc-link" style="border-color: var(--skydash-row-border);">
                    <button class="hs-accordion-toggle flex w-full items-center justify-between gap-x-3 py-4 text-start"
                            aria-expanded="false" aria-controls="acc-link-content">
                        <span class="flex items-center gap-x-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--skydash-primary-600)] text-sm font-semibold text-white">5</span>
                            <span>
                                <span class="block text-lg font-semibold text-gray-800 dark:text-neutral-200">Course &rarr; Programme Links</span>
                                <span class="block text-xs text-gray-500 dark:text-neutral-400">Columns: course_code, programme_code · one row per link · needs steps 2 &amp; 3</span>
                            </span>
                        </span>
                        <svg class="hs-accordion-active:rotate-180 size-5 shrink-0 text-gray-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="acc-link-content" wire:ignore.self class="hs-accordion-content hidden w-full overflow-hidden transition-[height] duration-300" role="region">
                        <div class="pb-6">
                            @if (!$linkShowPreview)
                                <div class="space-y-2">
                                    <label class="skydash-label">CSV File</label>
                                    <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg transition-colors hover:border-[var(--skydash-primary-600)]" style="border-color: var(--skydash-row-border);">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="text-sm text-gray-600 dark:text-neutral-400">
                                                <label for="linkFile" class="relative cursor-pointer rounded-md font-medium text-[var(--skydash-primary-600)] hover:opacity-80">
                                                    <span>Upload course_programme.csv</span>
                                                    <input wire:model="linkFile" id="linkFile" type="file" accept=".csv,.txt" class="sr-only">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">CSV up to 2MB</p>
                                        </div>
                                    </div>
                                    @error('linkFile') <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span> @enderror

                                    <div class="mt-4 p-4 rounded-lg border" style="border-color: var(--skydash-row-border);">
                                        <h4 class="text-sm font-medium text-gray-800 dark:text-neutral-200 mb-2">Expected format:</h4>
                                        <div class="text-xs text-gray-600 dark:text-neutral-400 font-mono p-2 rounded border overflow-x-auto" style="border-color: var(--skydash-row-border);">
                                            course_code,programme_code<br>PBIM3073,BE02<br>PBIM3073,MS39
                                        </div>
                                        <button type="button" wire:click="downloadTemplate('course_programme')" class="mt-3 inline-flex items-center gap-x-2 rounded-lg border px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-neutral-300" style="border-color: var(--skydash-row-border);">Download template</button>
                                    </div>

                                    <div wire:loading wire:target="linkFile" class="flex items-center justify-center py-4">
                                        <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]"></div>
                                        <span class="ml-2 text-sm text-gray-600 dark:text-neutral-400">Parsing CSV...</span>
                                    </div>
                                </div>
                            @endif

                            @if (!empty($linkErrors))
                                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/20">
                                    <h4 class="font-medium text-red-800 dark:text-red-400 mb-3">{{ count($linkErrors) }} row(s) skipped</h4>
                                    <div class="max-h-40 overflow-y-auto">
                                        <table class="min-w-full"><tbody class="divide-y divide-red-200">
                                            @foreach ($linkErrors as $error)
                                                <tr>
                                                    <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 align-top">Row {{ $error['row'] }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400 align-top">{{ $error['data']['course_code'] ?: '?' }} &rarr; {{ $error['data']['programme_code'] ?: '?' }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400"><ul class="list-disc list-inside">@foreach ($error['errors'] as $err)<li>{{ $err }}</li>@endforeach</ul></td>
                                                </tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                </div>
                            @endif

                           @if ($linkShowPreview && $linkValidCount > 0)
                                <div class="space-y-6">
                                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/20">
                                        <h4 class="font-medium text-green-800 dark:text-green-400 mb-3">
                                            {{ number_format($linkValidCount) }} link(s) ready —
                                            {{ number_format($linkNewCount) }} new,
                                            {{ number_format($linkValidCount - $linkNewCount) }} already linked
                                        </h4>

                                        <div class="max-h-60 overflow-y-auto border rounded" style="border-color: var(--skydash-row-border);">
                                            <table class="skydash-table">
                                                <thead class="skydash-thead">
                                                    <tr>
                                                        <th class="text-start">Course</th>
                                                        <th class="text-start">Programme</th>
                                                        <th class="text-start">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="skydash-tbody">
                                                    @foreach ($linkPreview as $row)
                                                        <tr>
                                                            <td class="text-sm font-semibold">{{ $row['course_code'] }}</td>
                                                            <td class="text-sm">{{ $row['programme_code'] }}</td>
                                                            <td class="text-sm">
                                                                @if ($row['is_new'])
                                                                    <span class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-500">New</span>
                                                                @else
                                                                    <span class="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800/30 dark:text-gray-400">Exists</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>

                                       @if ($linkErrorCount > 0)
                                        <h4 ...>
                                            {{ number_format($linkErrorCount) }} row(s) skipped
                                            @if ($linkErrorCount > count($linkErrors))
                                                <span class="text-sm font-normal">(showing first {{ count($linkErrors) }})</span>
                                            @endif
                                        </h4>
                                        @endif
                                    </div>

                                    <div class="flex gap-4">
                                        <button wire:click="importLink" wire:loading.attr="disabled" wire:target="importLink" class="skydash-btn skydash-btn-primary">
                                            <div wire:loading wire:target="importLink" class="inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                                            <span wire:loading.remove wire:target="importLink">Import {{ number_format($linkValidCount) }} Link(s)</span>
                                            <span wire:loading wire:target="importLink">Importing...</span>
                                        </button>
                                        <button wire:click="cancelLink" class="skydash-btn skydash-btn-secondary">Cancel</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ==================== 6. ACADEMIC SESSION (with pdp dates) ==================== --}}
                <div class="hs-accordion border-t pt-2" id="acc-session" style="border-color: var(--skydash-row-border);">
                    <button class="hs-accordion-toggle flex w-full items-center justify-between gap-x-3 py-4 text-start"
                            aria-expanded="false" aria-controls="acc-session-content">
                        <span class="flex items-center gap-x-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--skydash-primary-600)] text-sm font-semibold text-white">6</span>
                            <span>
                                <span class="block text-lg font-semibold text-gray-800 dark:text-neutral-200">Academic Session</span>
                                <span class="block text-xs text-gray-500 dark:text-neutral-400">Columns: session_code, academic_year, term, programme_type_name, start_date, end_date, pdp_start_date, pdp_end_date</span>
                            </span>
                        </span>
                        <svg class="hs-accordion-active:rotate-180 size-5 shrink-0 text-gray-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="acc-session-content" wire:ignore.self class="hs-accordion-content hidden w-full overflow-hidden transition-[height] duration-300" role="region">
                        <div class="pb-6">
                            @if (!$sessionShowPreview)
                                <div class="space-y-2">
                                    <label class="skydash-label">CSV File</label>
                                    <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg transition-colors hover:border-[var(--skydash-primary-600)]" style="border-color: var(--skydash-row-border);">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="text-sm text-gray-600 dark:text-neutral-400">
                                                <label for="sessionFile" class="relative cursor-pointer rounded-md font-medium text-[var(--skydash-primary-600)] hover:opacity-80">
                                                    <span>Upload academic_session.csv</span>
                                                    <input wire:model="sessionFile" id="sessionFile" type="file" accept=".csv,.txt" class="sr-only">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">CSV up to 2MB</p>
                                        </div>
                                    </div>
                                    @error('sessionFile') <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span> @enderror

                                    <div class="mt-4 p-4 rounded-lg border" style="border-color: var(--skydash-row-border);">
                                        <h4 class="text-sm font-medium text-gray-800 dark:text-neutral-200 mb-2">Expected format:</h4>
                                        <div class="text-xs text-gray-600 dark:text-neutral-400 font-mono p-2 rounded border overflow-x-auto" style="border-color: var(--skydash-row-border);">
                                            session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date<br>1271,2026/2027,1,"Diploma &amp; Ijazah Sarjana Muda (Sepenuh Masa)",2026-09-01,2027-01-31,2026-09-15,2026-12-20
                                        </div>
                                        <button type="button" wire:click="downloadTemplate('academic_session')" class="mt-3 inline-flex items-center gap-x-2 rounded-lg border px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-neutral-300" style="border-color: var(--skydash-row-border);">Download template</button>
                                    </div>

                                    <div wire:loading wire:target="sessionFile" class="flex items-center justify-center py-4">
                                        <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]"></div>
                                        <span class="ml-2 text-sm text-gray-600 dark:text-neutral-400">Parsing CSV...</span>
                                    </div>
                                </div>
                            @endif

                            @if (!empty($sessionErrors))
                                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/20">
                                    <h4 class="font-medium text-red-800 dark:text-red-400 mb-3">{{ count($sessionErrors) }} row(s) skipped</h4>
                                    <div class="max-h-40 overflow-y-auto">
                                        <table class="min-w-full"><tbody class="divide-y divide-red-200">
                                            @foreach ($sessionErrors as $error)
                                                <tr>
                                                    <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 align-top">Row {{ $error['row'] }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400 align-top">{{ $error['data']['session_code'] ?: '(no code)' }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400"><ul class="list-disc list-inside">@foreach ($error['errors'] as $err)<li>{{ $err }}</li>@endforeach</ul></td>
                                                </tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                </div>
                            @endif

                            @if ($sessionShowPreview && !empty($sessionRows))
                                <div class="space-y-6">
                                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/20">
                                        <h4 class="font-medium text-green-800 dark:text-green-400 mb-3">{{ count($sessionRows) }} row(s) ready — {{ collect($sessionRows)->where('is_new', true)->count() }} new, {{ collect($sessionRows)->where('is_new', false)->count() }} update</h4>
                                        <div class="max-h-60 overflow-y-auto border rounded" style="border-color: var(--skydash-row-border);">
                                            <table class="skydash-table">
                                                <thead class="skydash-thead"><tr><th class="text-start">Code</th><th class="text-start">Year</th><th class="text-start">Term</th><th class="text-start">Type</th><th class="text-start">Session Dates</th><th class="text-start">P&amp;P Period</th><th class="text-start">Status</th></tr></thead>
                                                <tbody class="skydash-tbody">
                                                    @foreach (array_slice($sessionRows, 0, 10) as $row)
                                                        <tr>
                                                            <td class="text-sm font-semibold">{{ $row['session_code'] }}</td>
                                                            <td class="text-sm">{{ $row['academic_year'] }}</td>
                                                            <td class="text-sm">{{ $row['term'] }}</td>
                                                            <td class="skydash-td--wrap max-w-[14rem] text-sm">{{ $row['programme_type_name'] }}</td>
                                                            <td class="text-sm">{{ $row['start_date'] ?: '—' }} → {{ $row['end_date'] ?: '—' }}</td>
                                                            <td class="text-sm">{{ $row['pdp_start_date'] ?: '—' }} → {{ $row['pdp_end_date'] ?: '—' }}</td>
                                                            <td class="text-sm">
                                                                @if ($row['is_new'])<span class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-500">New</span>
                                                                @else<span class="inline-flex rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800 dark:bg-blue-800/30 dark:text-blue-400">Update</span>@endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    @if (count($sessionRows) > 10)<tr><td colspan="7" class="text-center text-sm text-gray-500">... and {{ count($sessionRows) - 10 }} more rows</td></tr>@endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="flex gap-4">
                                        <button wire:click="importSession" wire:loading.attr="disabled" wire:target="importSession" class="skydash-btn skydash-btn-primary">
                                            <div wire:loading wire:target="importSession" class="inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                                            <span wire:loading.remove wire:target="importSession">Import {{ count($sessionRows) }} Session(s)</span>
                                            <span wire:loading wire:target="importSession">Importing...</span>
                                        </button>
                                        <button wire:click="$set('sessionShowPreview', false)" class="skydash-btn skydash-btn-secondary">Cancel</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ==================== 7. ENROLLMENT ==================== --}}
                <div class="hs-accordion border-t pt-2" id="acc-enroll" style="border-color: var(--skydash-row-border);">
                    <button class="hs-accordion-toggle flex w-full items-center justify-between gap-x-3 py-4 text-start"
                            aria-expanded="false" aria-controls="acc-enroll-content">
                        <span class="flex items-center gap-x-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--skydash-primary-600)] text-sm font-semibold text-white">7</span>
                            <span>
                                <span class="block text-lg font-semibold text-gray-800 dark:text-neutral-200">Enrollment &amp; Teaching Assignments</span>
                                <span class="block text-xs text-muted">
                                    One row per student-lecturer pairing. Creates missing students and lecturers and adds
                                    what is not there yet — nothing already in the system is removed or overwritten.
                                </span>
                                <span class="block text-xs text-gray-500 dark:text-neutral-400">Needs steps 1–6</span>
                            </span>
                        </span>
                        <svg class="hs-accordion-active:rotate-180 size-5 shrink-0 text-gray-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="acc-enroll-content" wire:ignore.self class="hs-accordion-content hidden w-full overflow-hidden transition-[height] duration-300" role="region">
                        <div class="pb-6">
                            @if (! $enrollShowPreview)
                                <div class="space-y-2">
                                    <label class="skydash-label">CSV File</label>
                                    <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg transition-colors hover:border-[var(--skydash-primary-600)]" style="border-color: var(--skydash-row-border);">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="text-sm text-gray-600 dark:text-neutral-400">
                                                <label for="enrollFile" class="relative cursor-pointer rounded-md font-medium text-[var(--skydash-primary-600)] hover:opacity-80">
                                                    <span>Upload enrollment.csv</span>
                                                    <input wire:model="enrollFile" id="enrollFile" type="file" accept=".csv,.txt" class="sr-only">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">CSV up to 20MB</p>
                                        </div>
                                    </div>
                                    @error('enrollFile') <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span> @enderror

                                    <div class="mt-4 p-4 rounded-lg border" style="border-color: var(--skydash-row-border);">
                                        <h4 class="text-sm font-medium text-gray-800 dark:text-neutral-200 mb-2">Expected format:</h4>
                                        <div class="text-xs text-gray-600 dark:text-neutral-400 font-mono p-2 rounded border overflow-x-auto whitespace-nowrap" style="border-color: var(--skydash-row-border);">
                                           session_code,course_code,staff_number,lecturer_name,lecturer_faculty_code,matric_number,student_name,programme_code,lecturer_department_code<br>1271,PBIM3073,1454,KAMARULNIZAM BIN SANI,S7,23BE02223,NURUL SYAFIQAH BINTI OTHMAN,BE02,JPA
                                        </div>
                                        <button type="button" wire:click="downloadTemplate('enrollment')" class="mt-3 inline-flex items-center gap-x-2 rounded-lg border px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-neutral-300" style="border-color: var(--skydash-row-border);">Download template</button>
                                    </div>

                                    <div wire:loading wire:target="enrollFile" class="flex items-center justify-center py-4">
                                        <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]"></div>
                                        <span class="ml-2 text-sm text-gray-600 dark:text-neutral-400">Parsing CSV...</span>
                                    </div>
                                </div>
                            @else
                                {{-- Summary: every row of the file is in exactly one of these boxes --}}
                                <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 dark:border-green-900 dark:bg-green-900/20">
                                        <p class="text-xs uppercase text-green-700 dark:text-green-400">To add</p>
                                        <p class="text-2xl font-semibold text-green-800 dark:text-green-300">{{ number_format($enrollNewRowCount) }}</p>
                                        <p class="text-xs text-green-700 dark:text-green-400">row(s) that bring something new</p>
                                    </div>
                                    <div class="rounded-lg border px-4 py-3" style="border-color: var(--skydash-row-border);">
                                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-400">Already up to date</p>
                                        <p class="text-2xl font-semibold text-gray-800 dark:text-neutral-200">{{ number_format($enrollUnchangedRowCount) }}</p>
                                        <p class="text-xs text-gray-500 dark:text-neutral-400">
                                            row(s) already in the system
                                            @if ($enrollDuplicateRowCount > 0)
                                                · {{ number_format($enrollDuplicateRowCount) }} repeated in this file
                                            @endif
                                        </p>
                                    </div>
                                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 dark:border-red-900 dark:bg-red-900/20">
                                        <p class="text-xs uppercase text-red-700 dark:text-red-400">Rejected</p>
                                        <p class="text-2xl font-semibold text-red-800 dark:text-red-300">{{ number_format($enrollErrorCount) }}</p>
                                        <p class="text-xs text-red-700 dark:text-red-400">row(s) that cannot be imported</p>
                                    </div>
                                </div>

                                {{-- What exactly would be created / updated, per record type --}}
                                @if (! empty($enrollStats) && $enrollValidCount > 0)
                                    <div class="mb-6 overflow-hidden rounded border" style="border-color: var(--skydash-row-border);">
                                        <table class="skydash-table">
                                            <thead class="skydash-thead">
                                                <tr>
                                                    <th class="text-start">Records</th>
                                                    <th class="text-end">New</th>
                                                    <th class="text-end">Updated</th>
                                                    <th class="text-end">Unchanged</th>
                                                </tr>
                                            </thead>
                                            <tbody class="skydash-tbody">
                                                @foreach ([
                                                    'students'    => 'Students',
                                                    'lecturers'   => 'Lecturers',
                                                    'assignments' => 'Teaching assignments',
                                                    'enrollments' => 'Subject enrollments',
                                                    'pairings'    => 'Student ↔ lecturer pairings',
                                                ] as $key => $label)
                                                    <tr>
                                                        <td class="text-sm">{{ $label }}</td>
                                                        <td class="text-end text-sm font-semibold {{ ($enrollStats[$key]['new'] ?? 0) > 0 ? 'text-green-700 dark:text-green-400' : 'text-gray-400' }}">{{ number_format($enrollStats[$key]['new'] ?? 0) }}</td>
                                                        <td class="text-end text-sm {{ ($enrollStats[$key]['updated'] ?? 0) > 0 ? 'font-semibold text-amber-700 dark:text-amber-400' : 'text-gray-400' }}">{{ number_format($enrollStats[$key]['updated'] ?? 0) }}</td>
                                                        <td class="text-end text-sm text-gray-500">{{ number_format($enrollStats[$key]['unchanged'] ?? 0) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <p class="border-t px-3 py-2 text-xs text-gray-500 dark:text-neutral-400" style="border-color: var(--skydash-row-border);">
                                            "Updated" is a lecturer who already exists but had no faculty; it is filled in from this file.
                                            Existing students, names, emails and departments are never changed by this import.
                                        </p>
                                    </div>
                                @endif
                            @endif

                            {{-- Why rows were rejected: the codes that are missing from the system --}}
                            @if (! empty($enrollMissing))
                                <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-900/20">
                                    <h4 class="mb-1 font-medium text-amber-800 dark:text-amber-300">Not found in the system</h4>
                                    <p class="mb-3 text-xs text-amber-700 dark:text-amber-400">
                                        Add these first, then upload the file again. Rows that use them were rejected.
                                    </p>
                                    <div class="space-y-3">
                                        @foreach ($enrollMissing as $group)
                                            <div>
                                                <p class="text-sm font-medium text-amber-800 dark:text-amber-300">
                                                    {{ $group['title'] }}
                                                    <span class="text-xs font-normal">
                                                        · {{ number_format($group['distinct']) }} code(s) · {{ number_format($group['rows']) }} row(s)
                                                    </span>
                                                </p>
                                                <div class="mt-1 flex flex-wrap gap-1.5">
                                                    @foreach ($group['items'] as $item)
                                                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-300 bg-white px-2 py-0.5 text-xs text-amber-900 dark:border-amber-800 dark:bg-transparent dark:text-amber-200">
                                                            {{ $item['label'] }}
                                                            <span class="text-amber-600 dark:text-amber-400">&times;{{ number_format($item['rows']) }}</span>
                                                        </span>
                                                    @endforeach
                                                    @if ($group['distinct'] > count($group['items']))
                                                        <span class="text-xs text-amber-700 dark:text-amber-400">… and {{ number_format($group['distinct'] - count($group['items'])) }} more</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Every rejected row with its reason (first 100) --}}
                            @if (! empty($enrollErrors))
                                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/20">
                                    <h4 class="font-medium text-red-800 dark:text-red-400 mb-3">
                                        {{ number_format($enrollErrorCount) }} row(s) rejected
                                        @if ($enrollErrorCount > count($enrollErrors)) <span class="text-xs font-normal">(showing first {{ count($enrollErrors) }})</span> @endif
                                    </h4>
                                    <div class="max-h-60 overflow-y-auto">
                                        <table class="min-w-full"><tbody class="divide-y divide-red-200">
                                            @foreach ($enrollErrors as $error)
                                                <tr>
                                                    <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 align-top whitespace-nowrap">Row {{ $error['row'] }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400 align-top">{{ $error['data']['matric_number'] ?: '?' }} / {{ $error['data']['course_code'] ?: '?' }} / {{ $error['data']['staff_number'] ?: '?' }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400"><ul class="list-disc list-inside">@foreach ($error['errors'] as $err)<li>{{ $err }}</li>@endforeach</ul></td>
                                                </tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                </div>
                            @endif

                            @if ($enrollShowPreview)
                                <div class="space-y-6">
                                    @if (! empty($enrollPreview))
                                        <div class="max-h-60 overflow-auto border rounded" style="border-color: var(--skydash-row-border);">
                                            <table class="skydash-table">
                                                <thead class="skydash-thead"><tr><th class="text-start">Row</th><th class="text-start">Session</th><th class="text-start">Course</th><th class="text-start">Lecturer</th><th class="text-start">Student</th><th class="text-start">Programme</th><th class="text-start">Will add</th></tr></thead>
                                                <tbody class="skydash-tbody">
                                                    @foreach ($enrollPreview as $row)
                                                        <tr>
                                                            <td class="text-sm">{{ $row['row'] }}</td>
                                                            <td class="text-sm">{{ $row['session_code'] }}</td>
                                                            <td class="text-sm font-semibold">{{ $row['course_code'] }}</td>
                                                            <td class="skydash-td--wrap max-w-[14rem] text-sm">{{ $row['lecturer_name'] }}<span class="block text-xs text-gray-500">{{ $row['staff_number'] }}</span></td>
                                                            <td class="skydash-td--wrap max-w-[14rem] text-sm">{{ $row['student_name'] }}<span class="block text-xs text-gray-500">{{ $row['matric_number'] }}</span></td>
                                                            <td class="text-sm">{{ $row['programme_code'] }}</td>
                                                            <td class="skydash-td--wrap max-w-[14rem] text-xs text-green-700 dark:text-green-400">{{ $row['adds'] }}</td>
                                                        </tr>
                                                    @endforeach
                                                    @if ($enrollNewRowCount > count($enrollPreview))
                                                        <tr><td colspan="7" class="text-center text-sm text-gray-500">... and {{ number_format($enrollNewRowCount - count($enrollPreview)) }} more</td></tr>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif

                                    <div class="flex gap-4">
                                        @if ($enrollNewRowCount > 0)
                                            <button wire:click="importEnroll" wire:loading.attr="disabled" wire:target="importEnroll" class="skydash-btn skydash-btn-primary">
                                                <div wire:loading wire:target="importEnroll" class="inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                                                <span wire:loading.remove wire:target="importEnroll">Import {{ number_format($enrollNewRowCount) }} Row(s)</span>
                                                <span wire:loading wire:target="importEnroll">Importing...</span>
                                            </button>
                                        @endif
                                        <button wire:click="cancelEnroll" class="skydash-btn skydash-btn-secondary">
                                            {{ $enrollNewRowCount > 0 ? 'Cancel' : 'Close' }}
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ==================== 8. EMAIL (LOGIN) ==================== --}}
                <div class="hs-accordion border-t pt-2" id="acc-email" style="border-color: var(--skydash-row-border);">
                    <button class="hs-accordion-toggle flex w-full items-center justify-between gap-x-3 py-4 text-start"
                            aria-expanded="false" aria-controls="acc-email-content">
                        <span class="flex items-center gap-x-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--skydash-primary-600)] text-sm font-semibold text-white">8</span>
                            <span>
                                <span class="block text-lg font-semibold text-gray-800 dark:text-neutral-200">Email</span>
                                <span class="block text-xs text-muted">
                                    Where login verification codes are sent. Updates existing students and lecturers only —
                                    matched on matric/staff number, never creates accounts.
                                </span>
                                <span class="block text-xs text-gray-500 dark:text-neutral-400">Columns: type, identifier, email · needs step 7</span>
                            </span>
                        </span>
                        <svg class="hs-accordion-active:rotate-180 size-5 shrink-0 text-gray-500 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="acc-email-content" wire:ignore.self class="hs-accordion-content hidden w-full overflow-hidden transition-[height] duration-300" role="region">
                        <div class="pb-6">

                            {{-- Who still cannot receive a code --}}
                            @if ($lecturersWithoutEmail > 0 || $studentsWithoutEmail > 0)
                                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-900/20 dark:text-amber-300">
                                    Without email (cannot activate their account):
                                    <strong>{{ $lecturersWithoutEmail }}</strong> lecturer(s),
                                    <strong>{{ $studentsWithoutEmail }}</strong> student(s).
                                </div>
                            @endif

                            @if (! $emailShowPreview)
                                <div class="space-y-2">
                                    <label class="skydash-label">CSV File</label>
                                    <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-dashed rounded-lg transition-colors hover:border-[var(--skydash-primary-600)]" style="border-color: var(--skydash-row-border);">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="text-sm text-gray-600 dark:text-neutral-400">
                                                <label for="emailFile" class="relative cursor-pointer rounded-md font-medium text-[var(--skydash-primary-600)] hover:opacity-80">
                                                    <span>Upload email.csv</span>
                                                    <input wire:model="emailFile" id="emailFile" type="file" accept=".csv,.txt" class="sr-only">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">CSV up to 2MB</p>
                                        </div>
                                    </div>
                                    @error('emailFile') <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span> @enderror

                                    <div class="mt-4 p-4 rounded-lg border" style="border-color: var(--skydash-row-border);">
                                        <h4 class="text-sm font-medium text-gray-800 dark:text-neutral-200 mb-2">Expected format:</h4>
                                        <div class="text-xs text-gray-600 dark:text-neutral-400 font-mono p-2 rounded border overflow-x-auto" style="border-color: var(--skydash-row-border);">
                                            type,identifier,email<br>lecturer,1454,someone@uis.edu.my<br>student,2552001,2552001@undergrad.uis.edu.my
                                        </div>
                                        <button type="button" wire:click="downloadTemplate('email')" class="mt-3 inline-flex items-center gap-x-2 rounded-lg border px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-neutral-300" style="border-color: var(--skydash-row-border);">Download template</button>
                                    </div>

                                    <div wire:loading wire:target="emailFile" class="flex items-center justify-center py-4">
                                        <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]"></div>
                                        <span class="ml-2 text-sm text-gray-600 dark:text-neutral-400">Parsing CSV...</span>
                                    </div>
                                </div>
                            @else
                                {{-- Summary --}}
                                <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 dark:border-green-900 dark:bg-green-900/20">
                                        <p class="text-xs uppercase text-green-700 dark:text-green-400">To update</p>
                                        <p class="text-2xl font-semibold text-green-800 dark:text-green-300">{{ number_format($emailUpdateCount) }}</p>
                                    </div>
                                    <div class="rounded-lg border px-4 py-3" style="border-color: var(--skydash-row-border);">
                                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-400">Unchanged</p>
                                        <p class="text-2xl font-semibold text-gray-800 dark:text-neutral-200">{{ number_format($emailUnchangedCount) }}</p>
                                    </div>
                                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 dark:border-red-900 dark:bg-red-900/20">
                                        <p class="text-xs uppercase text-red-700 dark:text-red-400">Rejected</p>
                                        <p class="text-2xl font-semibold text-red-800 dark:text-red-300">{{ number_format($emailErrorCount) }}</p>
                                    </div>
                                </div>
                            @endif

                            @if (! empty($emailErrors))
                                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/20">
                                    <h4 class="font-medium text-red-800 dark:text-red-400 mb-3">
                                        {{ $emailErrorCount }} row(s) rejected
                                        @if ($emailErrorCount > count($emailErrors)) <span class="text-xs font-normal">(showing first {{ count($emailErrors) }})</span> @endif
                                    </h4>
                                    <div class="max-h-60 overflow-y-auto">
                                        <table class="min-w-full"><tbody class="divide-y divide-red-200">
                                            @foreach ($emailErrors as $error)
                                                <tr>
                                                    <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 align-top whitespace-nowrap">Row {{ $error['row'] }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400 align-top">{{ $error['data']['type'] ?: '?' }} / {{ $error['data']['identifier'] ?: '?' }} / {{ $error['data']['email'] ?: '?' }}</td>
                                                    <td class="px-3 py-2 text-xs text-red-700 dark:text-red-400"><ul class="list-disc list-inside">@foreach ($error['errors'] as $err)<li>{{ $err }}</li>@endforeach</ul></td>
                                                </tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                </div>
                            @endif

                            @if ($emailShowPreview)
                                <div class="space-y-6">
                                    @if (! empty($emailPreview))
                                        <div class="max-h-60 overflow-y-auto border rounded" style="border-color: var(--skydash-row-border);">
                                            <table class="skydash-table">
                                                <thead class="skydash-thead"><tr><th class="text-start">Row</th><th class="text-start">Type</th><th class="text-start">Identifier</th><th class="text-start">Current</th><th class="text-start">New email</th></tr></thead>
                                                <tbody class="skydash-tbody">
                                                    @foreach ($emailPreview as $row)
                                                        <tr>
                                                            <td class="text-sm">{{ $row['row'] }}</td>
                                                            <td class="text-sm">{{ ucfirst($row['type']) }}</td>
                                                            <td class="text-sm font-semibold">{{ $row['identifier'] }}</td>
                                                            <td class="text-sm text-gray-500">{{ $row['current'] ?? '—' }}</td>
                                                            <td class="text-sm">{{ $row['email'] }}</td>
                                                        </tr>
                                                    @endforeach
                                                    @if ($emailUpdateCount > count($emailPreview))
                                                        <tr><td colspan="5" class="text-center text-sm text-gray-500">... and {{ $emailUpdateCount - count($emailPreview) }} more</td></tr>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif

                                    <div class="flex gap-4">
                                        @if ($emailUpdateCount > 0)
                                            <button wire:click="importEmail" wire:loading.attr="disabled" wire:target="importEmail" class="skydash-btn skydash-btn-primary">
                                                <div wire:loading wire:target="importEmail" class="inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                                                <span wire:loading.remove wire:target="importEmail">Update {{ number_format($emailUpdateCount) }} Email(s)</span>
                                                <span wire:loading wire:target="importEmail">Importing...</span>
                                            </button>
                                        @endif
                                        <button wire:click="cancelEmail" class="skydash-btn skydash-btn-secondary">
                                            {{ $emailUpdateCount > 0 ? 'Cancel' : 'Close' }}
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
