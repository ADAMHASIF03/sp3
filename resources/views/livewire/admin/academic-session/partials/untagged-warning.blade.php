{{--
    Warning shown in the session modals when lecturers teaching the affected
    session still have no department. Flux free callout, no custom CSS.
    $count   int   untagged teaching lecturers
    $closing bool  true = activating a new session (departments get saved now)
--}}
@if ($count > 0)
  <flux:callout variant="warning" icon="exclamation-triangle" class="text-left">
    <flux:callout.heading>
      {{ $count }} lecturer(s) teaching {{ $closing ? 'the current session' : 'this session' }} have no department
    </flux:callout.heading>

    <flux:callout.text>
      @if ($closing)
        Their departments are saved when you activate, so their results
        <strong>will not appear in any HOD report</strong> for that session.
      @else
        They will not appear in any HOD report until tagged.
      @endif
    </flux:callout.text>

    <x-slot name="actions">
      <flux:button size="sm" :href="route('admin.lecturer.list', ['tagging' => 'untagged_teaching'])" wire:navigate>
        Review untagged lecturers
      </flux:button>
    </x-slot>
  </flux:callout>
@endif
