{{--
    "Jabatan saya" card (unchanged behaviour, moved out of the dashboard view).
    Shown at the TOP as a blocking prompt when the lecturer has no department,
    otherwise as a slim card at the bottom of the dashboard.
    Flux free components only (no Flux Pro).
--}}
    <div x-data="{ editing: @js($needsDepartment) }"
         class="rounded-xl border px-5 py-4 {{ $needsDepartment ? 'border-warning/30 bg-warning-tint' : 'border-zinc-200 bg-white dark:border-white/10 dark:bg-white/10' }}">

        <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
            <div class="flex flex-1 items-center gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $needsDepartment ? 'bg-warning text-white' : 'bg-brand-50 text-[var(--color-accent-content)] dark:bg-white/10' }}">
                    <flux:icon.building-office-2 variant="mini" class="size-5" />
                </span>
                <div>
                    @if ($needsDepartment)
                        <flux:heading>Sila pilih jabatan anda</flux:heading>
                        <flux:text>Diperlukan sebelum anda boleh menggunakan halaman lain. Maklumat ini digunakan untuk laporan Ketua Jabatan.</flux:text>
                    @else
                        <flux:text size="sm" class="font-semibold uppercase tracking-[0.04em]">Jabatan saya</flux:text>
                        <flux:heading>{{ $me->department?->name ?? '—' }}</flux:heading>
                        <flux:text>
                            {{ $me->faculty?->faculty_name ?? 'Tiada fakulti' }}
                            @if ($me->department_tagged_at)
                                &middot; dikemas kini {{ $me->department_tagged_at->format('d/m/Y') }}
                                {{ $me->department_tagged_by === 'admin' ? 'oleh pentadbir' : 'oleh anda' }}
                            @endif
                        </flux:text>
                    @endif
                </div>
            </div>

            @if (! $needsDepartment && ! $departmentBlocked && $departments->isNotEmpty())
                <flux:button size="sm" icon="pencil-square" x-show="! editing" x-on:click="editing = true">Tukar jabatan</flux:button>
            @endif
        </div>

        @if (blank($me->faculty_id))
            <flux:text class="mt-3">Profil anda tiada fakulti. Sila hubungi pentadbir sistem.</flux:text>
        @elseif ($departmentBlocked && ! $needsDepartment)
            <flux:text class="mt-3">{{ $departmentBlocked }}</flux:text>
        @elseif ($departments->isEmpty())
            <flux:text class="mt-3">Tiada jabatan didaftarkan untuk fakulti anda. Sila hubungi pentadbir sistem.</flux:text>
        @else
            <form wire:submit="saveDepartment" x-show="editing" x-cloak
                  class="mt-4 flex flex-wrap items-start gap-3 border-t border-zinc-200 pt-4 dark:border-white/10">
                <div class="min-w-64 flex-1">
                    {{-- Deferred binding: value is only needed on submit. --}}
                    <flux:select wire:model="departmentId" aria-label="Jabatan">
                        <flux:select.option value="">— Pilih jabatan —</flux:select.option>
                        @foreach ($departments as $department)
                            <flux:select.option value="{{ $department->department_id }}">{{ $department->name }} ({{ $department->code }})</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="departmentId" />
                    @unless ($needsDepartment)
                        <flux:text size="sm" class="mt-1">Hanya mempengaruhi sesi semasa. Laporan sesi terdahulu kekal di bawah jabatan asal.</flux:text>
                    @endunless
                </div>
                <div class="flex gap-2">
                    @unless ($needsDepartment)
                        <flux:button x-on:click="editing = false">Batal</flux:button>
                    @endunless
                    {{-- Flux shows its own spinner while wire:submit is running. --}}
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        @endif
    </div>
