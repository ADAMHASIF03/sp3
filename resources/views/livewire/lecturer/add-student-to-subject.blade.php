<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="mx-auto max-w-4xl">
        <div class="skydash-card">
            <div class="skydash-card-head">
                <h2 class="skydash-card-title text-xl sm:text-2xl">Add Students to Subject</h2>
                <p class="skydash-card-sub">Pick a subject you teach this semester, or create a new one — then enrol students.</p>
            </div>

            @if (session()->has('success'))
                <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20">
                    <p class="text-sm font-medium text-green-800 dark:text-green-200">{{ session('success') }}</p>
                </div>
            @endif

            @unless ($locked)
                <div class="mb-6">
                    <div class="border-b border-gray-200 dark:border-neutral-700">
                        <nav class="-mb-px flex space-x-8">
                            <button type="button" wire:click="$set('mode','existing')"
                                class="whitespace-nowrap border-b-2 px-1 py-2 text-sm font-medium transition-all duration-200 {{ $mode === 'existing' ? 'border-[#9b98ff] text-[#4b49ac]' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' }}">
                                Pick existing subject
                            </button>
                            <button type="button" wire:click="$set('mode','new')"
                                class="whitespace-nowrap border-b-2 px-1 py-2 text-sm font-medium transition-all duration-200 {{ $mode === 'new' ? 'border-[#9b98ff] text-[#4b49ac]' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' }}">
                                Add new subject
                            </button>
                        </nav>
                    </div>
                </div>
            @endunless

            <div class="space-y-6">

                {{-- ===== EXISTING: searchable list of ALL subjects ===== --}}
                @if (! $locked && $mode === 'existing')
                    <div>
                        <label class="skydash-label">Which subject are you teaching this semester?</label>
                        <p class="mb-2 text-xs text-gray-500">Pick any subject — it'll be enrolled into the currently active semester for its programme type.</p>

                        <input wire:model.live.debounce.300ms="subjectSearch" class="skydash-input mb-3"
                            placeholder="Search subjects by name or code...">

                        <div class="max-h-64 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-neutral-700 dark:bg-neutral-800">
                            @forelse ($this->filteredSubjects as $s)
                                @php $isSelected = $subjectId === $s->subject_id; @endphp
                                <button type="button" wire:click="selectSubject({{ $s->subject_id }})" wire:key="subj-{{ $s->subject_id }}"
                                    class="mb-2 flex w-full items-center rounded-lg border p-3 text-left transition-colors {{ $isSelected ? 'border-purple-400 bg-white ring-1 ring-purple-300 dark:bg-neutral-700' : 'border-gray-200 bg-white hover:border-purple-300 dark:bg-neutral-800 dark:hover:bg-neutral-700' }}">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $s->subject_name }}</span>
                                            @if ($isSelected)
                                                <span class="rounded-full bg-purple-100 px-2 py-1 text-xs text-purple-800">Selected</span>
                                            @endif
                                        </div>
                                        <span class="text-xs text-gray-500">
                                            {{ $s->subject_code }} — {{ $s->programme_type_name ?? 'No programme type' }}
                                        </span>
                                    </div>
                                </button>
                            @empty
                                <div class="py-8 text-center text-gray-500">
                                    @if ($subjectSearch)
                                        <p class="text-sm">No subjects found matching "{{ $subjectSearch }}"</p>
                                        <button type="button" wire:click="$set('subjectSearch','')" class="mt-2 text-sm text-purple-600 hover:text-purple-800">Clear search</button>
                                    @else
                                        <p class="text-sm">No subjects in the system yet.</p>
                                    @endif
                                </div>
                            @endforelse
                        </div>
                        @error('subjectId') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                    </div>
                @endif

                {{-- ===== NEW: searchable course picker + new-subject fields ===== --}}
                @if (! $locked && $mode === 'new')
                    <div>
                        <label class="skydash-label">Course</label>

                        @if ($courseChoice !== '__new__')
                            <input wire:model.live.debounce.300ms="courseSearch" class="skydash-input mb-3"
                                placeholder="Search courses by name or code...">

                            <div class="max-h-56 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-neutral-700 dark:bg-neutral-800">
                                @forelse ($this->filteredCourses as $c)
                                    @php $isSel = $courseChoice === (string) $c->courses_id; @endphp
                                    <button type="button" wire:click="selectCourse({{ $c->courses_id }})" wire:key="course-{{ $c->courses_id }}"
                                        class="mb-2 flex w-full items-center rounded-lg border p-3 text-left transition-colors {{ $isSel ? 'border-purple-400 bg-white ring-1 ring-purple-300 dark:bg-neutral-700' : 'border-gray-200 bg-white hover:border-purple-300 dark:bg-neutral-800 dark:hover:bg-neutral-700' }}">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $c->courses_name }}</span>
                                            <span class="text-xs text-gray-500">({{ $c->courses_code }})</span>
                                            @if ($isSel)
                                                <span class="rounded-full bg-purple-100 px-2 py-1 text-xs text-purple-800">Selected</span>
                                            @endif
                                        </div>
                                    </button>
                                @empty
                                    <p class="py-4 text-center text-sm text-gray-500">No courses found.</p>
                                @endforelse
                            </div>

                            <button type="button" wire:click="$set('courseChoice','__new__')" class="mt-2 text-sm text-blue-600 hover:text-blue-800">
                                + Course not listed? Add a new one
                            </button>
                        @else
                            <div class="grid gap-4 rounded-lg border border-gray-200 p-4 dark:border-neutral-700 md:grid-cols-2">
                                <div>
                                    <label class="skydash-label">Course name</label>
                                    <input type="text" wire:model.live.debounce.400ms:model="newCourseName" class="skydash-input" placeholder="e.g. Diploma Computer Science">
                                    @error('newCourseName') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="skydash-label">Course code</label>
                                    <input type="text" wire:model.live.debounce.400ms:model="newCourseCode" class="skydash-input" placeholder="e.g. MS39">
                                    @error('newCourseCode') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="skydash-label">Faculty</label>
                                    <select wire:model.live.debounce.400ms="newCourseFacultyId" class="skydash-select">
                                        <option value="">Select faculty</option>
                                        @foreach ($this->faculties as $f)
                                            <option value="{{ $f->faculty_id }}">{{ $f->faculty_name }}</option>
                                        @endforeach
                                    </select>
                                    @error('newCourseFacultyId') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="skydash-label">Programme type</label>
                                    <select wire:model.live.debounce.400ms="newCourseProgrammeTypeId" class="skydash-select">
                                        <option value="">Select type</option>
                                        @foreach ($this->programmeTypes as $pt)
                                            <option value="{{ $pt->id }}">{{ $pt->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('newCourseProgrammeTypeId') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <button type="button" wire:click="$set('courseChoice','')" class="mt-2 text-sm text-blue-600 hover:text-blue-800">
                                ← Pick from existing courses instead
                            </button>
                        @endif
                        @error('courseChoice') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="skydash-label">Subject name</label>
                            <input type="text" wire:model.live.debounce.400ms="newSubjectName" class="skydash-input" placeholder="e.g. Web Programming">
                            @error('newSubjectName') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="skydash-label">Subject code</label>
                            <input type="text" wire:model.live.debounce.400ms="newSubjectCode" class="skydash-input" placeholder="e.g. TDCS3103">
                            @error('newSubjectCode') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                        </div>
                    </div>
                @endif

                {{-- ===== Resolved-semester banner ===== --}}
                @if ($this->resolvedSemester)
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-blue-900/20">
                        <p class="text-sm text-blue-800 dark:text-blue-200">
                            @if ($mode === 'new' && ! $locked)
                                Will create <strong>{{ $newSubjectName ?: 'this subject' }}</strong> and add students to
                            @else
                                Adding students to <strong>{{ $this->subject?->subject_name }}</strong> ({{ $this->subject?->subject_code }}) —
                            @endif
                            Semester {{ $this->resolvedSemester->term }}, {{ $this->resolvedSemester->academic_year }}
                        </p>
                    </div>
                @elseif (! $locked && (($mode === 'existing' && $subjectId) || ($mode === 'new' && $courseChoice !== '')))
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-900/20">
                        <p class="text-sm text-amber-800 dark:text-amber-200">
                            No active semester is set for this programme type yet. Ask the admin to activate one before enrolling.
                        </p>
                    </div>
                @endif

                {{-- ===== Upload + submit ===== --}}
                @if ($this->canUpload)
                    <div class="space-y-2">
                        <label class="skydash-label">Student list (CSV file)</label>
                        <div class="flex justify-center rounded-lg border-2 border-dashed border-gray-300 px-6 pb-6 pt-5 transition-colors hover:border-gray-400 dark:border-neutral-600">
                            <div class="space-y-1 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="text-sm text-gray-600 dark:text-neutral-400">
                                    <label for="studentFile" class="relative cursor-pointer rounded-md font-medium text-blue-600 hover:text-blue-500">
                                        <span>Upload CSV file</span>
                                        <input wire:model="studentFile" id="studentFile" type="file" accept=".csv,.txt" class="sr-only">
                                    </label>
                                    <p class="pl-1">or drag and drop</p>
                                </div>
                                <p class="text-xs text-gray-500">CSV up to 2MB</p>
                            </div>
                        </div>
                        <div wire:loading wire:target="studentFile" class="text-sm text-gray-500">Uploading…</div>
                        @if ($studentFile)
                            <p class="text-xs text-green-600">Selected: {{ $studentFile->getClientOriginalName() }}</p>
                        @endif
                        @error('studentFile') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-neutral-700 dark:bg-neutral-800">
                        <h3 class="mb-2 text-sm font-medium text-gray-800 dark:text-neutral-200">Expected CSV Format:</h3>
                        <div class="rounded border bg-white p-2 font-mono text-xs text-gray-600 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400">
                            matric_number,student_name<br>
                            2339001,JOHN DOE<br>
                            2339002,MUHAMMAD FIRDAUS
                        </div>
                        <button type="button" wire:click="downloadTemplate"
                            class="mt-3 inline-flex items-center gap-x-2 rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-white dark:border-neutral-600 dark:text-neutral-300 dark:hover:bg-neutral-700">
                            Download template
                        </button>
                    </div>

                    <div class="pt-2">
                        <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save,studentFile"
                            class="skydash-btn skydash-btn-primary skydash-btn--full">
                            <div wire:loading wire:target="save" class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                            <span wire:loading.remove wire:target="save">{{ $mode === 'new' && ! $locked ? 'Create & Enrol' : 'Enrol Students' }}</span>
                            <span wire:loading wire:target="save">Saving…</span>
                        </button>
                    </div>
                @endif

            </div>
        </div>
    </div>
</div>
