{{--
    File picker for one import step: Flux free file input (no Pro dropzone),
    upload progress, "Parsing CSV…" while Livewire reads it, and the expected
    format with its template download.

    <x-import.upload model="facultyFile" template="faculty" max="2 MB">
        faculty_code,faculty_name
        S7,FACULTY OF EDUCATION
    </x-import.upload>

    The slot is the example file, shown as-is (one CSV line per line).
--}}
@props([
    'model',
    'template',
    'max' => '2 MB',
])

<div class="grid gap-5 lg:grid-cols-2">
  {{-- Upload progress comes from Livewire's upload events, which bubble up
       from the input inside flux:input (that one is wire:ignore). --}}
  <div
    x-data="{ uploading: false, progress: 0 }"
    x-on:livewire-upload-start="uploading = true; progress = 0"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
    x-on:livewire-upload-finish="uploading = false"
    x-on:livewire-upload-error="uploading = false"
    x-on:livewire-upload-cancel="uploading = false"
  >
    <flux:field>
      <flux:label>CSV file</flux:label>
      {{-- Deferred: Livewire uploads the file as soon as it is chosen; the component parses it in updated{Model}(). --}}
      <flux:input type="file" wire:model="{{ $model }}" accept=".csv,.txt" />
      <flux:description>CSV, up to {{ $max }}.</flux:description>
      <flux:error :name="$model" />
    </flux:field>

    {{-- Plain bar: flux:progress only reads its value on first load. --}}
    <div x-show="uploading" style="display: none" class="mt-3">
      <div class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-white/10">
        <div class="h-full rounded-full bg-accent transition-[width]" x-bind:style="`width: ${progress}%`"></div>
      </div>
      <flux:text class="mt-1 text-xs">Uploading… <span x-text="progress"></span>%</flux:text>
    </div>

    <div wire:loading.flex wire:target="{{ $model }}" class="mt-3 items-center gap-2">
      <flux:icon.loading variant="mini" class="size-4 text-zinc-500" />
      <flux:text class="text-sm">Reading the file…</flux:text>
    </div>
  </div>

  <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-white/10 dark:bg-white/5">
    <div class="flex items-center justify-between gap-3">
      <flux:heading size="sm">Expected format</flux:heading>
      <flux:button size="sm" variant="ghost" icon="arrow-down-tray" wire:click="downloadTemplate('{{ $template }}')">
        Template
      </flux:button>
    </div>
    {{-- The slot is plain text (write "&", not "&amp;"); indentation is stripped per line. --}}
    <pre class="mt-2 overflow-x-auto whitespace-pre font-mono text-xs leading-5 text-zinc-700 dark:text-zinc-300">{{ collect(explode("\n", trim((string) $slot)))->map(fn ($line) => trim($line))->implode("\n") }}</pre>
  </div>
</div>
