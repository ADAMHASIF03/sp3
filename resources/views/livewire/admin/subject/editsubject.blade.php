<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="mx-auto max-w-2xl">
        <div class="skydash-card">
            <div class="skydash-card-head">
                <h2 class="skydash-card-title text-xl sm:text-2xl">Edit Subject</h2>
                <p class="skydash-card-sub">Subject Form</p>
            </div>

            <form wire:submit.prevent="update" class="space-y-6">
                <div>
                    <label class="skydash-label" for="subject_name">Subject Name</label>
                    <input id="subject_name" type="text" wire:model="subject_name" class="skydash-input" placeholder="Subject Name">
                    @error('subject_name')
                        <span class="text-sm text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="skydash-label" for="subject_code">Subject Code</label>
                    <input id="subject_code" type="text" wire:model="subject_code" class="skydash-input" placeholder="Subject Code">
                    @error('subject_code')
                        <span class="text-sm text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mb-4 sm:mb-8">
                    <label for="courses_selection" class="skydash-label">Courses Id</label>
                    <select wire:model="courses_id" id="courses_selection"
                        class="skydash-select @error('courses_id') skydash-select--error @enderror">
                        <option value="">Select Courses Id</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->courses_id }}">
                                {{ $course->courses_id }} - {{ $course->courses_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('courses_id')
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
