<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
	<div class="mx-auto max-w-4xl">
		<div class="skydash-card">
			<div class="skydash-card-head">
				<h2 class="skydash-card-title text-xl sm:text-2xl">Manage Student</h2>
				<p class="skydash-card-sub">Update Student information and assign subjects</p>
			</div>

			<!-- Tabs -->
			<div class="mb-6 border-b border-gray-200 dark:border-gray-700">
				<nav class="-mb-px flex space-x-8">
					<button wire:click="switchTab('profile')"
						class="{{ $activeTab === "profile" ? "border-purple-500 text-purple-600" : "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300" }} border-b-2 px-1 py-2 text-sm font-medium">
						Profile Information
					</button>
					<button wire:click="switchTab('subjects')"
						class="{{ $activeTab === "subjects" ? "border-purple-500 text-purple-600" : "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300" }} border-b-2 px-1 py-2 text-sm font-medium">
						Subject Assignments
					</button>
				</nav>
			</div>

			<!-- Profile Tab Content -->
			<div class="{{ $activeTab === "profile" ? "" : "hidden" }}">
				<form wire:submit.prevent="update" class="space-y-6">
					<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
						<!-- Student Name -->
						<div>
							<label class="skydash-label" for="full_name">Student Name</label>
							<input type="text" wire:model="full_name" id="full_name" class="skydash-input" placeholder="Student Name">
							@error("full_name")
								<span class="mt-1 block text-sm text-red-500">{{ $message }}</span>
							@enderror
						</div>

						<!-- Matric Number -->
						<div>
							<label class="skydash-label" for="matric_number">Matric Number</label>
							<input type="text" wire:model="matric_number" id="matric_number" class="skydash-input"
								placeholder="Matric Number">
							@error("matric_number")
								<span class="mt-1 block text-sm text-red-500">{{ $message }}</span>
							@enderror
						</div>

						<!-- Email -->
						<div>
							<label class="skydash-label" for="email">Email</label>
							<input type="email" wire:model="email" id="email" class="skydash-input" placeholder="Email Address">
							@error("email")
								<span class="mt-1 block text-sm text-red-500">{{ $message }}</span>
							@enderror
						</div>

						<!-- Courses -->
						<div>
							<label class="skydash-label" for="courses_id">Courses</label>
							<select wire:model="courses_id" id="courses_id"
								class="skydash-select @error("courses_id") skydash-select--error @enderror">
								<option value="">Select Courses</option>
								@foreach ($courses as $course)
									<option value="{{ $course->courses_id }}">{{ $course->courses_name }}</option>
								@endforeach
							</select>
							@error("courses_id")
								<span class="mt-1 block text-sm text-red-500">{{ $message }}</span>
							@enderror
						</div>
					</div>

					<div class="pt-2">
						<button type="submit" class="skydash-btn skydash-btn-primary">
							<div wire:loading
								class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent"
								aria-label="loading"></div>
							Update Profile
						</button>
					</div>
				</form>
			</div>

			<!-- Subject Assignment Tab Content -->
			<div class="{{ $activeTab === "subjects" ? "" : "hidden" }}">
				<!-- Current Assignments Display -->
				@if (count($current_subject) > 0)
					<div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-blue-900/20">
						<h3 class="mb-3 text-sm font-medium text-blue-800 dark:text-blue-400">Current Subject Enrollments</h3>
						<div class="space-y-2">
							@foreach ($current_subject as $assignment)
								<div class="flex items-center justify-between rounded border bg-white px-3 py-2 dark:bg-neutral-800">
									<div>
										<span class="font-medium">{{ $assignment["subject"]["subject_name"] }}</span>
										<span class="text-sm text-gray-500">({{ $assignment["subject"]["subject_code"] }})</span>
										<br>
										<span class="text-xs text-gray-400">{{ $assignment["semester"]["academic_year"] }} -
											{{ $assignment["semester"]["term"] }}</span>
									</div>
									<button wire:click="removeAssignment({{ $assignment["id"] }})"
										class="text-sm font-medium text-red-600 hover:text-red-800">
										Remove
									</button>
								</div>
							@endforeach
						</div>
						<p class="mt-2 text-xs text-blue-700 dark:text-blue-300">
							Total: {{ count($current_subject) }} subject(s) enrolled
						</p>
					</div>
				@endif

				<!-- New Assignment Form -->
				<form wire:submit.prevent="assignSubjects" class="space-y-6">
					<!-- Current Semester Display -->
					<div>
						<label class="skydash-label" for="semester">Current Semester</label>
						<input type="text"
							value="{{ $currentSemester ? $currentSemester->academic_year . " - Term " . $currentSemester->term : "No active semester" }}"
							id="semester" class="skydash-input bg-gray-100 dark:bg-gray-700" readonly>
						<p class="mt-1 text-xs text-gray-500">Students can only enroll in the current active semester</p>
					</div>

					<!-- Subject Selection with Search -->
					<div>
						<label class="skydash-label">
							Assign Subjects ({{ $min_subjects }}-{{ $max_subjects }} subjects)
						</label>

						<!-- Search Bar -->
						<input wire:model.live.debounce.300ms="subjectSearch" class="skydash-input mb-3"
							placeholder="Type to search subjects by name or code...">

						<!-- Subject Selection Area -->
						<div
							class="max-h-64 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-neutral-700 dark:bg-neutral-800">
							@forelse($this->getFilteredSubjects() as $subject)
								@php
									$isAssigned = collect($current_subject)->pluck("subject_id")->contains($subject->subject_id);
									$maxReached =
									    count($selected_subjects) >= $max_subjects && !in_array($subject->subject_id, $selected_subjects);
									$isDisabled = $isAssigned || $maxReached;
								@endphp

								<label
									class="{{ $isDisabled ? "opacity-50 cursor-not-allowed bg-gray-100 dark:bg-neutral-700 border-gray-200" : "hover:bg-white dark:hover:bg-neutral-700 cursor-pointer border-gray-200 hover:border-purple-300 bg-white dark:bg-neutral-800" }} mb-2 flex items-center rounded-lg border p-3 transition-colors">
									<input type="checkbox" wire:model="selected_subjects" value="{{ $subject->subject_id }}"
										{{ $isDisabled ? "disabled" : "" }}
										class="{{ $isDisabled ? "cursor-not-allowed" : "" }} rounded border-gray-300 text-purple-600 focus:ring-purple-500">
									<div class="ml-3 flex-1">
										<div class="flex items-center gap-2">
											<span class="{{ $isDisabled ? "text-gray-400" : "text-gray-900 dark:text-white" }} text-sm font-medium">
												{{ $subject->subject_name }}
											</span>
											@if ($isAssigned)
												<span class="rounded-full bg-yellow-100 px-2 py-1 text-xs text-yellow-800">
													Already Enrolled
												</span>
											@elseif($maxReached)
												<span class="rounded-full bg-red-100 px-2 py-1 text-xs text-red-800">
													Max Reached
												</span>
											@endif
										</div>
										<span class="{{ $isDisabled ? "text-gray-400" : "text-gray-500" }} text-xs">
											{{ $subject->subject_code }}
										</span>
									</div>
								</label>
							@empty
								<div class="py-8 text-center text-gray-500">
									@if ($subjectSearch)
										<p class="text-sm">No subjects found matching "{{ $subjectSearch }}"</p>
										<button type="button" wire:click="$set('subjectSearch', '')" class="mt-2 text-sm text-purple-600 hover:text-purple-800">
											Clear search
										</button>
									@else
										<p class="text-sm">No subjects available</p>
									@endif
								</div>
							@endforelse
						</div>

						@error("selected_subjects")
							<span class="mt-1 block text-sm text-red-500">{{ $message }}</span>
						@enderror

						<!-- Selection Counter with Progress -->
						<div class="mt-3 space-y-2">
							<div class="flex items-center justify-between">
								<p class="text-xs text-gray-500">
									Selected: <span
										class="{{ count($selected_subjects) >= $max_subjects ? "text-red-600" : "text-purple-600" }} font-medium">{{ count($selected_subjects) }}</span>
									/ {{ $max_subjects }} subject(s)
								</p>
								@if (count($selected_subjects) >= $max_subjects)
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
							<div class="h-2 w-full rounded-full bg-gray-200 dark:bg-gray-700">
								<div
									class="{{ count($selected_subjects) >= $max_subjects ? "bg-red-500" : "bg-purple-500" }} h-2 rounded-full transition-all duration-300"
									style="width: {{ (count($selected_subjects) / $max_subjects) * 100 }}%"></div>
							</div>
						</div>
					</div>

					<div class="pt-2">
						<button type="submit" class="skydash-btn skydash-btn-primary">
							<div wire:loading
								class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent"
								aria-label="loading"></div>
							Assign Subjects
						</button>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>
