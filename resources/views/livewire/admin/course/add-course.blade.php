<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
	<div class="mx-auto max-w-2xl">
		<div class="skydash-card">
			<div class="skydash-card-head">
				<h2 class="skydash-card-title text-xl sm:text-2xl"> Add Courses</h2>
				<p class="skydash-card-sub">Courses Form</p>
			</div>

			<form wire:submit="save" class="space-y-6">
				<div>
					<label class="skydash-label" for="faculty_name">Courses Name</label>
					<input id="courses_name" type="text" wire:model="courses_name" class="skydash-input" placeholder="Courses Name">
					@error('courses_name')
						<span class="text-sm text-red-500">{{ $message }}</span>
					@enderror
				</div>

				<div>
					<label class="skydash-label" for="courses_code">Courses Code</label>
					<input id="courses_code" type="text" wire:model="courses_code" class="skydash-input" placeholder="Courses Code">
					@error('courses_code')
						<span class="text-sm text-red-500">{{ $message }}</span>
					@enderror
				</div>

				<div>
					<label for="hs-feedback-post-comment-email-1" class="mb-2 block text-sm font-medium dark:text-white">Faculty
						Name</label>
					<select wire:model="faculty_id" class="... block w-full rounded-lg border-gray-200 px-4 py-3 pe-9 text-sm">
						<option value="">Select Faculty Name</option>
						@foreach ($facultys as $faculty)
							<option value="{{ $faculty->faculty_id }}"> {{ $faculty->faculty_name }}</option>
						@endforeach
					</select>
					@error('faculty_id')
						<span class="text-red-500">{{ $message }}</span>
					@enderror
				</div>

				<div class="pt-2">
					<button type="submit" class="skydash-btn skydash-btn-primary skydash-btn--full">
						<div wire:loading
							class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent"
							aria-label="loading"></div>
						Submit
					</button>
				</div>
			</form>
		</div>
	</div>
</div>
