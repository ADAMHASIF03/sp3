{{--
    Row Actions menu for StudentTable (rendered by actionsFromView()).
    The items only dispatch an event; StudentList (the page) confirms and
    makes the change, re-checking the admin.
--}}
<flux:dropdown position="bottom" align="end">
  <flux:button size="sm" icon:trailing="chevron-down">Actions</flux:button>

  <flux:menu>
    <flux:menu.item icon="user" :href="route('admin.student.show', $row->student_id)" wire:navigate>View student</flux:menu.item>

    <flux:menu.separator />

    <flux:menu.item icon="key" variant="danger" wire:click="$dispatch('student-confirm-reset-password', { studentId: {{ $row->student_id }} })">
      Reset password
    </flux:menu.item>
  </flux:menu>
</flux:dropdown>
