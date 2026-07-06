<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="mx-auto max-w-4xl">
        <div class="skydash-card">
            <div class="skydash-card-head">
                <h2 class="skydash-card-title text-xl sm:text-2xl">Manage Lecturer</h2>
                <p class="skydash-card-sub">Update lecturer information and assign subjects</p>
            </div>

            <!-- Tabs -->
            <div class="border-b border-gray-200 dark:border-gray-700 mb-6">
                <nav class="-mb-px flex space-x-8">
                    <button wire:click="switchTab('profile')"
                            class="py-2 px-1 border-b-2 {{ $activeTab === 'profile' ? 'border-purple-500 text-purple-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} font-medium text-sm">
                        Profile Information
                    </button>
                    <button wire:click="switchTab('subjects')"
                            class="py-2 px-1 border-b-2 {{ $activeTab === 'subjects' ? 'border-purple-500 text-purple-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} font-medium text-sm">
                        Subject Assignments
                    </button>
                </nav>
            </div>

            <!-- Profile Tab Content -->
            <div class="{{ $activeTab === 'profile' ? '' : 'hidden' }}">
                <form wire:submit.prevent="update" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Lecturer Name -->
                        <div>
                            <label class="skydash-label" for="full_name">Lecturer Name</label>
                            <input type="text" wire:model="full_name" id="full_name"
                                   class="skydash-input"
                                   placeholder="Lecturer Name">
                            @error('full_name')
                                <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Staff Number -->
                        <div>
                            <label class="skydash-label" for="staff_number">Staff Number</label>
                            <input type="text" wire:model="staff_number" id="staff_number"
                                   class="skydash-input"
                                   placeholder="Staff Number">
                            @error('staff_number')
                                <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Email -->
                        <div>
                            <label class="skydash-label" for="email">Email</label>
                            <input type="email" wire:model="email" id="email"
                                   class="skydash-input"
                                   placeholder="Email Address">
                            @error('email')
                                <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Faculty -->
                        <div>
                            <label class="skydash-label" for="faculty_id">Faculty</label>
                            <select wire:model="faculty_id" id="faculty_id"
                                    class="skydash-select @error('faculty_id') skydash-select--error @enderror">
                                <option value="">Select Faculty</option>
                                @foreach ($facultys as $faculty)
                                    <option value="{{ $faculty->faculty_id }}">{{ $faculty->faculty_name }}</option>
                                @endforeach
                            </select>
                            @error('faculty_id')
                                <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="skydash-btn skydash-btn-primary">
                            <div wire:loading class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent" aria-label="loading"></div>
                            Update Profile
                        </button>
                    </div>
                </form>
            </div>

            <!-- Subject Assignment Tab Content -->
            <div class="{{ $activeTab === 'subjects' ? '' : 'hidden' }}">
                <!-- Current Assignments Display -->
                @if(count($current_assignments) > 0)
                <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg dark:bg-blue-900/20 dark:border-blue-800">
                    <h3 class="text-sm font-medium text-blue-800 dark:text-blue-400 mb-3">Current Assignments</h3>
                    <div class="space-y-2">
                        @foreach($current_assignments as $assignment)
                        <div class="flex justify-between items-center py-2 px-3 bg-white rounded border dark:bg-neutral-800">
                            <div>
                                <span class="font-medium">{{ $assignment['subject']['subject_name'] }}</span>
                                <span class="text-sm text-gray-500">({{ $assignment['subject']['subject_code'] }})</span>
                                <br>
                                <span class="text-xs text-gray-400">{{ $assignment['semester']['academic_year'] }} - {{ $assignment['semester']['term'] }}</span>
                            </div>
                            <button wire:click="removeAssignment({{ $assignment['id'] }})"
                                    class="text-red-600 hover:text-red-800 text-sm font-medium">
                                Remove
                            </button>
                        </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-blue-700 dark:text-blue-300 mt-2">
                        Total: {{ count($current_assignments) }} subject(s) assigned
                    </p>
                </div>
                @endif

                <!-- New Assignment Form -->
                <form wire:submit.prevent="assignSubjects" class="space-y-6">
                    <!-- Semester Selection -->
                   <div>
						<label class="skydash-label" for="semester">Current Semester</label>
						<input type="text"
							value="{{ $currentSemester ? $currentSemester->academic_year . " - Term " . $currentSemester->term : "No active semester" }}"
							id="semester" class="skydash-input bg-gray-100 dark:bg-gray-700" readonly>
						<p class="mt-1 text-xs text-gray-500">Lecturer can only enroll in the current active semester</p>
					</div>

                    <!-- Subject Selection -->
                    <div>
                        <label class="skydash-label">
                            Assign Subjects ({{ $min_subjects }}-{{ $max_subjects }} subjects)
                        </label>

                        <!-- Search Bar -->
                        <input wire:model.live.debounce.300ms="subjectSearch"
                               class="skydash-input mb-3"
                               placeholder="Type to search subjects by name or code...">

                        <!-- Subject Selection Area -->
                        <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-lg p-3 dark:border-neutral-700 bg-gray-50 dark:bg-neutral-800">
                            @forelse($this->getFilteredSubjects() as $subject)
                                @php
                                    $isAssigned = collect($current_assignments)->pluck('subject_id')->contains($subject->subject_id);
                                    $maxReached = count($selected_subjects) >= $max_subjects && !in_array($subject->subject_id, $selected_subjects);
                                    $isDisabled = $isAssigned || $maxReached;
                                @endphp

                                <label class="flex items-center p-3 mb-2 rounded-lg border {{ $isDisabled ? 'opacity-50 cursor-not-allowed bg-gray-100 dark:bg-neutral-700 border-gray-200' : 'hover:bg-white dark:hover:bg-neutral-700 cursor-pointer border-gray-200 hover:border-purple-300 bg-white dark:bg-neutral-800' }} transition-colors">
                                    <input type="checkbox"
                                           wire:model="selected_subjects"
                                           value="{{ $subject->subject_id }}"
                                           {{ $isDisabled ? 'disabled' : '' }}
                                           class="rounded border-gray-300 text-purple-600 focus:ring-purple-500 {{ $isDisabled ? 'cursor-not-allowed' : '' }}">
                                    <div class="ml-3 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-medium {{ $isDisabled ? 'text-gray-400' : 'text-gray-900 dark:text-white' }}">
                                                {{ $subject->subject_name }}
                                            </span>
                                            @if($isAssigned)
                                                <span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full">
                                                    Already Assigned
                                                </span>
                                            @elseif($maxReached)
                                                <span class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded-full">
                                                    Max Reached
                                                </span>
                                            @endif
                                        </div>
                                        <span class="text-xs {{ $isDisabled ? 'text-gray-400' : 'text-gray-500' }}">
                                            {{ $subject->subject_code }}
                                        </span>
                                    </div>
                                </label>
                            @empty
                                <div class="text-center py-8 text-gray-500">
                                    @if($subjectSearch)
                                        <p class="text-sm">No subjects found matching "{{ $subjectSearch }}"</p>
                                        <button type="button" wire:click="$set('subjectSearch', '')" class="text-purple-600 hover:text-purple-800 text-sm mt-2">
                                            Clear search
                                        </button>
                                    @else
                                        <p class="text-sm">No subjects available</p>
                                    @endif
                                </div>
                            @endforelse
                        </div>

                        @error('selected_subjects')
                            <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                        @enderror

                        <!-- Selection Counter with Progress -->
                        <div class="mt-3 space-y-2">
                            <div class="flex justify-between items-center">
                                <p class="text-xs text-gray-500">
                                    Selected: <span class="font-medium {{ count($selected_subjects) >= $max_subjects ? 'text-red-600' : 'text-purple-600' }}">{{ count($selected_subjects) }}</span> / {{ $max_subjects }} subject(s)
                                </p>
                                @if(count($selected_subjects) >= $max_subjects)
                                    <p class="text-xs text-red-600">
                                        Maximum limit reached
                                    </p>
                                @elseif(count($selected_subjects) > 0)
                                    <p class="text-xs text-green-600">
                                        {{ $max_subjects - count($selected_subjects) }} more available
                                    </p>
                                @endif
                            </div>
                            <!-- Progress Bar -->
                            <div class="w-full bg-gray-200 rounded-full h-2 dark:bg-gray-700">
                                <div class="h-2 rounded-full transition-all duration-300 {{ count($selected_subjects) >= $max_subjects ? 'bg-red-500' : 'bg-purple-500' }}"
                                     style="width: {{ (count($selected_subjects) / $max_subjects) * 100 }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="skydash-btn skydash-btn-primary">
                            <div wire:loading class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent" aria-label="loading"></div>
                            Assign Subjects
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
