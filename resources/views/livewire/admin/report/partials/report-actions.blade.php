{{--
    Row Actions menu for ReportTable (rendered by actionsFromView()).
    "Export PDF" only dispatches an event; ReportList (the page) re-checks the
    admin and queues the render (CLAUDE.md: Browsershot never runs in a web
    request). ViewReport re-checks the admin and that the report exists.
--}}
@php
  $hasRespondents = (int) $row->respondent_count > 0;
@endphp

<flux:dropdown position="bottom" align="end">
  <flux:button size="sm" icon:trailing="chevron-down">Actions</flux:button>

  <flux:menu>
    <flux:menu.item
      icon="document-chart-bar"
      :href="route('admin.report.view', [
        'lecturer_id' => $row->lecturer_id,
        'course_id' => $row->course_id,
        'academic_sessions_id' => $row->academic_sessions_id,
      ])"
      wire:navigate
    >
      View report
    </flux:menu.item>

    <flux:menu.item
      icon="arrow-down-tray"
      wire:click="$dispatch('report-export-row', { assignmentId: {{ $row->id }} })"
      :disabled="! $hasRespondents"
    >
      {{ $hasRespondents ? 'Export PDF' : 'Export PDF (no respondents yet)' }}
    </flux:menu.item>
  </flux:menu>
</flux:dropdown>
