{{--
    Status for a queued PDF export. Include ONCE in any Livewire view whose
    component uses QueuesReportExports (directly or via ExportsReportPdf).

    Exports only queue a job, so the click returns in milliseconds. wire:loading
    would flash and vanish while the PDF is still rendering; this block follows
    $exportStatus, which tracks the job itself.
--}}
<div x-data x-on:report-export-ready.window="window.location.href = $event.detail.url">
    @if ($exportStatus === 'queued')
        {{-- wire:poll justification (CLAUDE.md): a background job has no other way
             to tell the component it finished. This block only renders while a
             render is in flight, so an idle page makes no extra requests. --}}
        <div wire:poll.2s="checkExport"
            class="mb-3 flex items-center gap-2 rounded-xl border border-line bg-white px-[18px] py-3 text-[13.5px] text-gray-700 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300">
            <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Laporan sedang dijana. Muat turun akan bermula secara automatik.
        </div>
    @elseif ($exportStatus === 'failed')
        <div class="mb-3 flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-[18px] py-3 text-[13.5px] text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
            <span>{{ $exportMessage }}</span>
            <button type="button" wire:click="dismissExport" class="shrink-0 font-semibold underline">Tutup</button>
        </div>
    @endif
</div>
