{{--
    Rows an import step skipped or rejected, with the reasons.

    <x-import.errors :rows="$facultyErrors" :keys="['faculty_code']" />
    <x-import.errors :rows="$linkErrors" :keys="['course_code', 'programme_code']" separator=" → " />
    <x-import.errors :rows="$enrollErrors" :total="$enrollErrorCount" verb="rejected"
                     :keys="['matric_number', 'course_code', 'staff_number']" />

    $rows: ['row' => int, 'data' => [...], 'errors' => [string, ...]].
    $total: the real count when only the first rows are kept (shows "first N").
--}}
@props([
    'rows',     // not "errors": that name is Laravel's shared validation bag
    'keys',
    'separator' => ' / ',
    'total'     => null,
    'verb'      => 'skipped',
])

@php
  $shown = count($rows);
  // Never below what is listed (a count that wasn't set yet must not read "0 rows").
  $total = max((int) ($total ?? 0), $shown);
@endphp

@if ($shown > 0)
  <div class="overflow-hidden rounded-lg border border-red-200 dark:border-red-900/60">
    <div class="flex flex-wrap items-center gap-2 bg-red-50 px-4 py-2.5 dark:bg-red-950/40">
      <flux:icon.exclamation-triangle variant="mini" class="size-4 text-red-600 dark:text-red-400" />
      <flux:heading size="sm" class="text-red-700! dark:text-red-300!">
        {{ number_format($total) }} row(s) {{ $verb }}
      </flux:heading>
      @if ($total > $shown)
        <flux:text class="text-xs">(showing first {{ number_format($shown) }})</flux:text>
      @endif
    </div>

    <div class="max-h-72 overflow-y-auto">
      <flux:table>
        <flux:table.rows>
          @foreach ($rows as $error)
            <flux:table.row>
              <flux:table.cell class="w-20 whitespace-nowrap px-4! align-top">Row {{ $error['row'] }}</flux:table.cell>
              <flux:table.cell class="align-top font-mono text-xs">
                {{ collect($keys)->map(fn ($k) => filled($error['data'][$k] ?? null) ? $error['data'][$k] : '?')->implode($separator) }}
              </flux:table.cell>
              <flux:table.cell class="whitespace-normal align-top text-red-700 dark:text-red-300">
                <ul class="list-disc space-y-0.5 pl-4">
                  @foreach ($error['errors'] as $err)
                    <li>{{ $err }}</li>
                  @endforeach
                </ul>
              </flux:table.cell>
            </flux:table.row>
          @endforeach
        </flux:table.rows>
      </flux:table>
    </div>
  </div>
@endif
