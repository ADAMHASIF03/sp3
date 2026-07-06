<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="mx-auto max-w-2xl">
        <div class="skydash-card">
            <div class="skydash-card-head">
                <h2 class="skydash-card-title text-xl sm:text-2xl">Edit Semester</h2>
                <p class="skydash-card-sub">Update Semester Details</p>
            </div>

            <form wire:submit="update" class="space-y-6">

                <!-- Academic Year -->
                <div>
                    <label class="skydash-label" for="academic_year">Academic Year</label>
                    <select wire:model="academic_year"
                        class="block w-full rounded-lg border-gray-200 px-4 py-3 pe-9 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400">
                        <option value="">Select Academic Year</option>
                        @foreach($this->getAcademicYearOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('academic_year')
                        <span class="text-sm text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Term -->
                <div>
                    <label class="skydash-label" for="term">Semester Term</label>
                    <select wire:model="term"
                        class="block w-full rounded-lg border-gray-200 px-4 py-3 pe-9 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400">
                        <option value="">Select Term</option>
                        <option value="1">Semester 1</option>
                        <option value="2">Semester 2</option>
                        <option value="3">Semester 3</option>
                    </select>
                    @error('term')
                        <span class="text-sm text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Programme Type -->
                <div>
                    <label class="skydash-label" for="programme_type">Programme Type</label>
                    <select wire:model="programme_type"
                        class="block w-full rounded-lg border-gray-200 px-4 py-3 pe-9 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400">
                        <option value="">Select Programme Type (Optional)</option>
                        <option value="diploma">Diploma</option>
                        <option value="certificate">Certificate</option>
                        <option value="degree">Degree</option>
                        <option value="masters">Masters</option>
                    </select>
                    @error('programme_type')
                        <span class="text-sm text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Start Date -->
                <div>
                    <label class="skydash-label" for="start_date">Start Date</label>
                    <input id="start_date" type="date" wire:model="start_date" class="skydash-input">
                    @error('start_date')
                        <span class="text-sm text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <!-- End Date -->
                <div>
                    <label class="skydash-label" for="end_date">End Date</label>
                    <input id="end_date" type="date" wire:model="end_date" class="skydash-input">
                    @error('end_date')
                        <span class="text-sm text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Status -->
                <div>
                    <label class="mb-2 block text-sm font-medium dark:text-white">Status</label>
                    <div class="space-y-3">
                        <label class="flex items-center">
                            <input type="radio" wire:model="status" value="N"
                                class="mr-3 h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-sm text-gray-700 dark:text-gray-300">Inactive</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" wire:model="status" value="Y"
                                class="mr-3 h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-sm text-orange-600 dark:text-orange-400">Active (Will deactivate current semester for same programme type)</span>
                        </label>
                    </div>
                    @error('status')
                        <span class="text-sm text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit" class="skydash-btn skydash-btn-primary skydash-btn--full">
                        <div wire:loading
                            class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent"
                            aria-label="loading"></div>
                        Update Semester
                    </button>
                </div>

                <!-- Cancel Link -->
                <div class="text-center">
                    <a href="{{ route('admin.semester.semesterlist') }}"
                        class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        Cancel and go back to semester list
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
