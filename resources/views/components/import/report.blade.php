{{--
    The preview of an e-Campus import: one row per section with its counts,
    then the detail of each section (what changes, what was skipped and why,
    what to check). Same layout as the CLiC fetch page.

    <x-import.report :sections="$this->studentReport" />

    $sections: label => SectionReport::toArray().
--}}
@props(['sections'])

@if (! empty($sections))
  <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
    <flux:table>
      <flux:table.columns>
        <flux:table.column>Section</flux:table.column>
        <flux:table.column align="end">New</flux:table.column>
        <flux:table.column align="end">Updated</flux:table.column>
        <flux:table.column align="end">Unchanged</flux:table.column>
        <flux:table.column align="end">Remove</flux:table.column>
        <flux:table.column align="end">Skipped</flux:table.column>
        <flux:table.column align="end">To check</flux:table.column>
      </flux:table.columns>
      <flux:table.rows>
        @foreach ($sections as $s)
          @php($flags = array_sum($s['flag_kinds'] ?? []))
          <flux:table.row>
            <flux:table.cell variant="strong">{{ $s['label'] }}</flux:table.cell>
            <flux:table.cell align="end" class="tabular-nums">{{ number_format($s['new']) }}</flux:table.cell>
            <flux:table.cell align="end" class="tabular-nums">{{ number_format($s['updated']) }}</flux:table.cell>
            <flux:table.cell align="end" class="tabular-nums">{{ number_format($s['unchanged']) }}</flux:table.cell>
            <flux:table.cell align="end" class="tabular-nums">
              @if ($s['removed'] ?? 0)
                <flux:badge size="sm" color="red">{{ number_format($s['removed']) }}</flux:badge>
              @else
                0
              @endif
            </flux:table.cell>
            <flux:table.cell align="end" class="tabular-nums">
              @if ($s['skipped'])
                <flux:badge size="sm" color="amber">{{ number_format($s['skipped']) }}</flux:badge>
              @else
                0
              @endif
            </flux:table.cell>
            <flux:table.cell align="end" class="tabular-nums">
              @if ($flags)
                <flux:badge size="sm" color="amber">{{ number_format($flags) }}</flux:badge>
              @else
                0
              @endif
            </flux:table.cell>
          </flux:table.row>
        @endforeach
      </flux:table.rows>
    </flux:table>
  </div>

  {{-- Native <details>: Flux free has no accordion. --}}
  <div class="divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 dark:divide-white/10 dark:border-white/10">
    @foreach ($sections as $s)
      <details class="group" wire:key="report-{{ $s['label'] }}" wire:ignore.self>
        <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-3 hover:bg-brand-50 dark:hover:bg-white/5 [&::-webkit-details-marker]:hidden">
          <flux:icon.chevron-right variant="micro" class="text-zinc-400 transition-transform group-open:rotate-90" />
          <span class="text-sm font-medium text-zinc-800 dark:text-white">{{ $s['label'] }}</span>
          <span class="ms-auto flex flex-wrap justify-end gap-1">
            <flux:badge size="sm" :color="$s['new'] ? 'green' : 'zinc'">{{ number_format($s['new']) }} new</flux:badge>
            <flux:badge size="sm" :color="$s['updated'] ? 'blue' : 'zinc'">{{ number_format($s['updated']) }} updated</flux:badge>
            @if ($s['removed'] ?? 0)
              <flux:badge size="sm" color="red">{{ number_format($s['removed']) }} remove</flux:badge>
            @endif
            @if ($s['skipped'])
              <flux:badge size="sm" color="amber">{{ number_format($s['skipped']) }} skipped</flux:badge>
            @endif
          </span>
        </summary>

        <div class="space-y-4 px-4 pb-4 pt-1">
          @if ($s['note'])
            <flux:text>{{ $s['note'] }}</flux:text>
          @endif

          @foreach ([
            ['kinds' => $s['skip_kinds'], 'rows' => $s['skipped_rows'], 'total' => $s['skipped'], 'title' => 'Skipped, by reason', 'what' => 'Reason'],
            ['kinds' => $s['flag_kinds'] ?? [], 'rows' => $s['flag_rows'] ?? [], 'total' => array_sum($s['flag_kinds'] ?? []), 'title' => 'Included, but check', 'what' => 'What to check'],
          ] as $list)
            @if (! empty($list['kinds']))
              <div class="space-y-2">
                <flux:heading size="sm">{{ $list['title'] }}</flux:heading>
                <div class="flex flex-wrap gap-1">
                  @foreach ($list['kinds'] as $kind => $count)
                    <flux:badge size="sm" color="amber">{{ $kind }}: {{ number_format($count) }}</flux:badge>
                  @endforeach
                </div>

                <div class="table-brand max-h-72 overflow-auto rounded-lg border border-zinc-200 dark:border-white/10">
                  <flux:table>
                    <flux:table.columns>
                      <flux:table.column>Code</flux:table.column>
                      <flux:table.column>{{ $list['what'] }}</flux:table.column>
                      <flux:table.column>Detail</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                      @foreach ($list['rows'] as $r)
                        <flux:table.row>
                          <flux:table.cell class="font-mono text-xs">{{ $r['key'] }}</flux:table.cell>
                          <flux:table.cell class="text-xs">{{ $r['kind'] }}</flux:table.cell>
                          <flux:table.cell class="whitespace-normal text-xs">{{ $r['detail'] }}</flux:table.cell>
                        </flux:table.row>
                      @endforeach
                    </flux:table.rows>
                  </flux:table>
                </div>
                @if ($list['total'] > count($list['rows']))
                  <flux:text class="text-xs">First {{ count($list['rows']) }} of {{ number_format($list['total']) }} shown.</flux:text>
                @endif
              </div>
            @endif
          @endforeach

          @if ($s['changes'])
            <div class="space-y-2">
              <flux:heading size="sm">Changes</flux:heading>
              <div class="table-brand max-h-96 overflow-auto rounded-lg border border-zinc-200 dark:border-white/10">
                <flux:table>
                  <flux:table.columns>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Change</flux:table.column>
                    <flux:table.column>Values</flux:table.column>
                  </flux:table.columns>
                  <flux:table.rows>
                    @foreach ($s['changes'] as $c)
                      <flux:table.row>
                        <flux:table.cell class="align-top font-mono text-xs">{{ $c['key'] }}</flux:table.cell>
                        <flux:table.cell class="align-top">
                          @switch($c['action'])
                            @case('new')     <flux:badge size="sm" color="green">New</flux:badge> @break
                            @case('updated') <flux:badge size="sm" color="blue">Updated</flux:badge> @break
                            @case('remove')  <flux:badge size="sm" color="red">Remove</flux:badge> @break
                            @default         <flux:badge size="sm" color="zinc">{{ $c['action'] }}</flux:badge>
                          @endswitch
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-normal text-xs">
                          @foreach ($c['fields'] as $field => $value)
                            <div>
                              <span class="text-zinc-500 dark:text-zinc-400">{{ $field }}:</span>
                              @if (is_array($value))
                                <span class="line-through">{{ $value['from'] ?? '—' }}</span> → {{ $value['to'] ?? '—' }}
                              @else
                                {{ $value ?? '—' }}
                              @endif
                            </div>
                          @endforeach
                        </flux:table.cell>
                      </flux:table.row>
                    @endforeach
                  </flux:table.rows>
                </flux:table>
              </div>
              @php($changeTotal = $s['new'] + $s['updated'] + ($s['removed'] ?? 0))
              @if ($changeTotal > count($s['changes']))
                <flux:text class="text-xs">First {{ count($s['changes']) }} of {{ number_format($changeTotal) }} shown.</flux:text>
              @endif
            </div>
          @elseif (empty($s['skip_kinds']) && empty($s['flag_kinds']) && ! $s['note'])
            <flux:text>Nothing to change.</flux:text>
          @endif
        </div>
      </details>
    @endforeach
  </div>
@endif
