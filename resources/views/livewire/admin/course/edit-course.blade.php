<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
	<div class="mx-auto max-w-2xl">

		<div class="skydash-card">
			<div class="skydash-card-head">
				<h2 class="skydash-card-title text-xl sm:text-2xl">Edit Courses</h2>
				<p class="skydash-card-sub">Courses Form</p>
			</div>

			<form wire:submit.prevent="update" class="space-y-6">
				<div>
					<label class="skydash-label" for="courses_name">Courses Name</label>
					<input id="courses_name" type="text" wire:model="courses_name" class="skydash-input" placeholder="courses Name">
					@error('courses_name')
						<span class="text-red-500">{{ $message }}</span>
					@enderror
				</div>

				<div>
					<label class="skydash-label" for="courses_code">Courses Code</label>
					<input id="courses_code" type="text" wire:model="courses_code" class="skydash-input" placeholder="Faculty code">
					@error('courses_code')
						<span class="text-red-500">{{ $message }}</span>
					@enderror
				</div>

				<div class="mb-4 sm:mb-8">
					<label for="faculty_selection" class="skydash-label">Faculty Id</label>
					<select wire:model="faculty_id" id="faculty_selection"
						class="skydash-select @error('faculty_id') skydash-select--error @enderror">
						<option value="">Select Faculty Id</option>
						@foreach ($facultys as $faculty)
							<option value="{{ $faculty->faculty_id }}">
								{{ $faculty->faculty_id }} - {{ $faculty->faculty_name }}
							</option>
						@endforeach
					</select>
					@error('faculty_id')
						<span class="mt-1 block text-sm text-red-500">{{ $message }}</span>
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
