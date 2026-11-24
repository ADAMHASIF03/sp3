{{--
    Row Actions menu for LecturerTable (rendered by actionsFromView()).
    The items only dispatch an event; LecturerList (the page) confirms where
    needed and makes the change, re-checking the admin and the lecturer's
    current state. Relations used here are eager-loaded in the table.
--}}
@php
    $id         = $row->lecturer_id;
    $isHod      = (bool) $row->headedDepartment;
    $hasDept    = (bool) $row->department;
    $hasFaculty = filled($row->faculty_id);
    $facultyOn  = (bool) $row->can_view_faculty_reports;
@endphp

<flux:dropdown position="bottom" align="end">
  <flux:button size="sm" icon:trailing="chevron-down">Actions</flux:button>

  <flux:menu>
    <flux:menu.item icon="user" :href="route('admin.lecturer.show', $id)" wire:navigate>View lecturer</flux:menu.item>

    <flux:menu.separator />

    <flux:menu.item icon="building-office-2" wire:click="$dispatch('lecturer-set-department', { lecturerId: {{ $id }} })">
      Set department
    </flux:menu.item>

    <flux:menu.item
      icon="{{ $isHod ? 'no-symbol' : 'document-chart-bar' }}"
      wire:click="$dispatch('lecturer-department-reports', { lecturerId: {{ $id }} })"
      :disabled="! $isHod && ! $hasDept"
    >
      @if ($isHod)
        Remove department report access
      @elseif ($hasDept)
        Give department report access
      @else
        Department report access (set a department first)
      @endif
    </flux:menu.item>

    <flux:menu.item
      icon="{{ $facultyOn ? 'no-symbol' : 'chart-bar' }}"
      wire:click="$dispatch('lecturer-faculty-reports', { lecturerId: {{ $id }} })"
      :disabled="! $facultyOn && ! $hasFaculty"
    >
      @if ($facultyOn)
        Remove faculty report access
      @elseif ($hasFaculty)
        Give faculty report access
      @else
        Faculty report access (no faculty)
      @endif
    </flux:menu.item>

    <flux:menu.separator />

    <flux:menu.item icon="key" variant="danger" wire:click="$dispatch('lecturer-confirm-reset-password', { lecturerId: {{ $id }} })">
      Reset password
    </flux:menu.item>
  </flux:menu>
</flux:dropdown>
