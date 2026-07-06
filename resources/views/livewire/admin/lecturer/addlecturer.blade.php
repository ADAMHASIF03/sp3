<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="mx-auto max-w-4xl">
        <div class="skydash-card">
            <div class="skydash-card-head">
                <h2 class="skydash-card-title text-xl sm:text-2xl">Invite Lecturers</h2>
                <p class="skydash-card-sub">Send invitations to register as Lecturers</p>
            </div>

            <!-- Tab Navigation using Pines UI animation -->
            <div class="mb-6" x-data="{ activeTab: @entangle('activeTab') }">
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8">
                        <button @click="$wire.switchTab('single')"
                                :class="activeTab === 'single' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-all duration-200">
                            Single Lecturer
                        </button>
                        <button @click="$wire.switchTab('bulk')"
                                :class="activeTab === 'bulk' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-all duration-200">
                            Bulk Upload
                        </button>
                    </nav>
                </div>

                <!-- Single Lecturer Tab -->
                <div x-show="activeTab === 'single'"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="mt-6">
                    <form wire:submit="sendInvitation" class="space-y-6">
                        <div>
                            <label class="skydash-label" for="full_name">Lecturer Full Name</label>
                            <input type="text"
                                   wire:model.live="full_name"
                                   id="full_name"
                                   class="skydash-input @error('full_name') border-red-500 @enderror"
                                   placeholder="Enter lecturer's full name">
                            @error('full_name')
                                <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="skydash-label" for="staff_number">Staff Number</label>
                            <input type="text"
                                   wire:model.live="staff_number"
                                   id="staff_number"
                                   class="skydash-input @error('staff_number') border-red-500 @enderror"
                                   placeholder="Enter staff number (e.g., FMK003)">
                            @error('staff_number')
                                <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror

                            @if($staff_number)
                                <p class="text-xs text-blue-600 mt-2">
                                    Institutional email will be: <strong>{{ strtolower($staff_number) }}@university.edu.my</strong>
                                </p>
                            @endif
                        </div>

                        <div>
                            <label class="skydash-label" for="personal_email">
                                Personal Email Address
                                <span class="text-xs text-gray-500 font-normal">(for notifications only)</span>
                            </label>
                            <input type="email"
                                   wire:model.live="personal_email"
                                   id="personal_email"
                                   class="skydash-input @error('personal_email') border-red-500 @enderror"
                                   placeholder="Enter personal email for notifications">
                            @error('personal_email')
                                <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                            <p class="text-xs text-gray-500 mt-1">
                                The invitation will be sent to this email address
                            </p>
                        </div>

                        <div>
                            <label class="skydash-label" for="faculty_id">Faculty</label>
                            <select wire:model.live="faculty_id"
                                    id="faculty_id"
                                    class="skydash-select @error('faculty_id') skydash-select--error @enderror">
                                <option value="">Select Faculty</option>
                                @foreach ($faculties as $faculty)
                                    <option value="{{ $faculty->faculty_id }}">{{ $faculty->faculty_name }}</option>
                                @endforeach
                            </select>
                            @error('faculty_id')
                                <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <div class="flex">
                                <svg class="flex-shrink-0 w-5 h-5 text-blue-600 mt-0.5" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm.93-9.412-1 4.705c-.07.34.029.533.304.533.194 0 .487-.07.686-.246l-.088.416c-.287.346-.92.598-1.465.598-.703 0-1.002-.422-.808-1.319l.738-3.468c.064-.293.006-.399-.287-.47l-.451-.081.082-.381 2.29-.287zM8 5.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/>
                                </svg>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">How it works</h3>
                                    <div class="mt-1 text-xs text-blue-700">
                                        <p class="mb-2">1. <strong>Personal email</strong> receives the invitation notification</p>
                                        <p class="mb-2">2. <strong>Institutional email</strong> is automatically generated for system login</p>
                                        <p>3. Lecturer sets password and uses institutional email to login</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="skydash-btn skydash-btn-primary skydash-btn--full">
                                <div wire:loading class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                                <span wire:loading.remove class="flex items-center gap-2">
                                    <svg class="flex-shrink-0 w-4 h-4" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M.05 3.555A2 2 0 0 1 2 2h12a2 2 0 0 1 1.95 1.555L8 8.414.05 3.555ZM0 4.697v7.104l5.803-3.558L0 4.697ZM6.761 8.83l-6.57 4.027A2 2 0 0 0 2 14h12a2 2 0 0 0 1.808-1.144l-6.57-4.027L8 9.586l-1.239-.757Zm3.436-.586L16 11.801V4.697l-5.803 3.546Z"/>
                                    </svg>
                                    Send Invitation
                                </span>
                                <span wire:loading>Sending...</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bulk Upload Tab -->
                <div x-show="activeTab === 'bulk'"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="mt-6">

                    @if(!$showPreview)
                        <div class="space-y-6">
                            <!-- Faculty Selection for Bulk -->
                            <div>
                                <label class="skydash-label" for="bulkFacultyId">Faculty (for all lecturers)</label>
                                <select wire:model.live="bulkFacultyId" id="bulkFacultyId" class="skydash-select">
                                    <option value="">Select Faculty</option>
                                    @foreach ($faculties as $faculty)
                                        <option value="{{ $faculty->faculty_id }}">{{ $faculty->faculty_name }}</option>
                                    @endforeach
                                </select>
                                @error('bulkFacultyId')
                                    <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- File Upload Area -->
                            <div class="space-y-2">
                                <label class="skydash-label">CSV File Upload</label>
                                <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-gray-400 transition-colors">
                                    <div class="space-y-1 text-center">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <div class="text-sm text-gray-600">
                                            <label for="csvFile" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                                <span>Upload CSV file</span>
                                                <input wire:model="csvFile" id="csvFile" type="file" accept=".csv,.txt" class="sr-only">
                                            </label>
                                            <p class="pl-1">or drag and drop</p>
                                        </div>
                                        <p class="text-xs text-gray-500">CSV up to 2MB</p>
                                    </div>
                                </div>
                                @error('csvFile')
                                    <span class="text-sm text-red-500 mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- CSV Format Info -->
                            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg">
                                <h3 class="text-sm font-medium text-gray-800 mb-2">Expected CSV Format:</h3>
                                <div class="text-xs text-gray-600 font-mono bg-white p-2 rounded border">
                                    Full Name,Staff Number,Personal Email<br>
                                    Dr. John Doe,FMK001,john.doe@gmail.com<br>
                                    Prof. Jane Smith,FMK002,jane.smith@yahoo.com
                                </div>
                            </div><br>

                            <!-- Show processing status -->
                            @if($uploading)
                                <div class="flex items-center justify-center py-4">
                                    <div class="inline-block size-6 animate-spin rounded-full border-2 border-current border-t-transparent text-blue-600"></div>
                                    <span class="ml-2 text-sm text-gray-600">Processing CSV...</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Show Validation Errors -->
                    @if(!empty($validationErrors))
                        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                            <h3 class="font-medium text-red-800 mb-3">{{ count($validationErrors) }} Rows with Errors</h3>
                            <div class="max-h-40 overflow-y-auto">
                                <table class="min-w-full divide-y divide-red-200">
                                    <thead class="bg-red-100">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-red-800">Row</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-red-800">Data</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-red-800">Errors</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-red-200">
                                        @foreach($validationErrors as $error)
                                            <tr>
                                                <td class="px-3 py-2 text-sm text-red-700">{{ $error['row'] }}</td>
                                                <td class="px-3 py-2 text-sm text-red-700">
                                                    <div class="text-xs">
                                                        <div><strong>Name:</strong> {{ $error['data']['full_name'] ?: 'Empty' }}</div>
                                                        <div><strong>Staff:</strong> {{ $error['data']['staff_number'] ?: 'Empty' }}</div>
                                                        <div><strong>Email:</strong> {{ $error['data']['personal_email'] ?: 'Empty' }}</div>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-2 text-sm text-red-700">
                                                    <ul class="text-xs list-disc list-inside">
                                                        @foreach($error['errors'] as $err)
                                                            <li>{{ $err }}</li>
                                                        @endforeach
                                                    </ul>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <!-- Show Valid Lecturers Preview -->
                    @if($showPreview && !empty($lecturers))
                        <div class="space-y-6">
                            <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                                <h3 class="font-medium text-green-800 mb-3">{{ count($lecturers) }} Valid Lecturers Ready to Invite</h3>
                                <div class="max-h-60 overflow-y-auto border rounded bg-white">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Name</th>
                                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Staff Number</th>
                                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Personal Email</th>
                                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Institutional Email</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200">
                                            @foreach(array_slice($lecturers, 0, 5) as $lecturer)
                                                <tr>
                                                    <td class="px-3 py-2 text-sm dark:text-blue-500">{{ $lecturer['full_name'] }}</td>
                                                    <td class="px-3 py-2 text-sm dark:text-blue-500">{{ $lecturer['staff_number'] }}</td>
                                                    <td class="px-3 py-2 text-sm dark:text-blue-500">{{ $lecturer['personal_email'] }}</td>
                                                    <td class="px-3 py-2 text-sm dark:text-blue-500">{{ $lecturer['institutional_email'] }}</td>
                                                </tr>
                                            @endforeach
                                            @if(count($lecturers) > 5)
                                                <tr>
                                                    <td colspan="4" class="px-3 py-2 text-sm text-gray-500 text-center">
                                                        ... and {{ count($lecturers) - 5 }} more lecturers
                                                    </td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="flex gap-4">
                                <button wire:click="sendBulkInvitations"
                                        wire:loading.attr="disabled"
                                        class="skydash-btn skydash-btn-primary">
                                    <span wire:loading.remove">Send {{ count($lecturers) }} Invitations</span>
                                    <span wire:loading>Sending...</span>
                                </button>
                                <button wire:click="resetBulkForm" class="skydash-btn skydash-btn-secondary">
                                    Start Over
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Alpine.js if not already included -->
@push('scripts')
<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush
