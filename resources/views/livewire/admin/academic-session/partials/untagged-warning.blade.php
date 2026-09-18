{{--
    Warning shown in the session modals when lecturers teaching the affected
    session still have no department.
    $count   int   untagged teaching lecturers
    $closing bool  true = activating a new session (departments get saved now)
--}}
@if ($count > 0)
    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-left text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-900/20 dark:text-amber-300">
        <strong>{{ $count }} lecturer(s)</strong> teaching {{ $closing ? 'the current session' : 'this session' }} have no department.
        @if ($closing)
            Their departments are saved when you activate, so their results <strong>will not appear in any HOD report</strong> for that session.
        @else
            They will not appear in any HOD report until tagged.
        @endif
        <a href="{{ route('admin.lecturer.list', ['tagging' => 'untagged_teaching']) }}" wire:navigate
           class="mt-1 block font-semibold underline">Review untagged lecturers</a>
    </div>
@endif
