{{--
    "Jabatan saya" card (unchanged behaviour, moved out of the dashboard view).
    Shown at the TOP as a blocking prompt when the lecturer has no department,
    otherwise as a slim card at the bottom of the dashboard.
--}}
    <div x-data="{ editing: @js($needsDepartment) }"
         class="rounded-2xl border px-5 py-4 {{ $needsDepartment ? 'border-warning/30 bg-warning-tint' : 'border-line bg-white dark:border-neutral-800 dark:bg-neutral-900' }}">

        <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
            <div class="flex flex-1 items-center gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $needsDepartment ? 'bg-warning text-white' : 'bg-canvas text-muted' }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4"/>
                    </svg>
                </span>
                <div>
                    @if ($needsDepartment)
                        <p class="text-[15px] font-semibold text-ink">Sila pilih jabatan anda</p>
                        <p class="text-[13.5px] text-muted">Diperlukan sebelum anda boleh menggunakan halaman lain. Maklumat ini digunakan untuk laporan Ketua Jabatan.</p>
                    @else
                        <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Jabatan saya</p>
                        <p class="text-[15px] font-semibold text-ink dark:text-white">{{ $me->department?->name ?? '—' }}</p>
                        <p class="text-[13.5px] text-muted">
                            {{ $me->faculty?->faculty_name ?? 'Tiada fakulti' }}
                            @if ($me->department_tagged_at)
                                &middot; dikemas kini {{ $me->department_tagged_at->format('d/m/Y') }}
                                {{ $me->department_tagged_by === 'admin' ? 'oleh pentadbir' : 'oleh anda' }}
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            @if (! $needsDepartment && ! $departmentBlocked && $departments->isNotEmpty())
                <button type="button" x-show="! editing" x-on:click="editing = true"
                    class="rounded-lg border border-line bg-white px-4 py-2 text-[13.5px] font-semibold text-ink transition hover:bg-canvas dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                    Tukar jabatan
                </button>
            @endif
        </div>

        @if (blank($me->faculty_id))
            <p class="mt-3 text-[13.5px] text-muted">Profil anda tiada fakulti. Sila hubungi pentadbir sistem.</p>
        @elseif ($departmentBlocked && ! $needsDepartment)
            <p class="mt-3 text-[13.5px] text-muted">{{ $departmentBlocked }}</p>
        @elseif ($departments->isEmpty())
            <p class="mt-3 text-[13.5px] text-muted">Tiada jabatan didaftarkan untuk fakulti anda. Sila hubungi pentadbir sistem.</p>
        @else
            <form wire:submit="saveDepartment" x-show="editing" x-cloak
                  class="mt-4 flex flex-wrap items-start gap-3 border-t border-line pt-4 dark:border-neutral-800">
                <div class="min-w-64 flex-1">
                    {{-- Deferred binding: value is only needed on submit. --}}
                    <select wire:model="departmentId" class="skydash-select text-sm" aria-label="Jabatan">
                        <option value="">— Pilih jabatan —</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->department_id }}">{{ $department->name }} ({{ $department->code }})</option>
                        @endforeach
                    </select>
                    @error('departmentId')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                    @unless ($needsDepartment)
                        <p class="mt-1 text-xs text-muted">Hanya mempengaruhi sesi semasa. Laporan sesi terdahulu kekal di bawah jabatan asal.</p>
                    @endunless
                </div>
                <div class="flex gap-2">
                    @unless ($needsDepartment)
                        <button type="button" x-on:click="editing = false"
                            class="rounded-lg border border-line bg-white px-4 py-2 text-[13.5px] font-semibold text-ink hover:bg-canvas dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                            Batal
                        </button>
                    @endunless
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveDepartment"
                        class="rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60">
                        <span wire:loading.remove wire:target="saveDepartment">Simpan</span>
                        <span wire:loading wire:target="saveDepartment">Menyimpan…</span>
                    </button>
                </div>
            </form>
        @endif
    </div>
