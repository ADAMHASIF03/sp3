{{-- New / Update / Exists pill for an import preview row. <x-import.status :new="$row['is_new']" existing="Update" /> --}}
@props(['new', 'existing' => 'Update'])

@if ($new)
  <flux:badge size="sm" color="green">New</flux:badge>
@else
  <flux:badge size="sm" color="blue">{{ $existing }}</flux:badge>
@endif
