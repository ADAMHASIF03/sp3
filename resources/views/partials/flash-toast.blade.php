{{--
    Shows a toast queued with App\Support\Toast::next() on the previous request
    (a message that had to survive a full redirect). Include once per layout,
    AFTER the Flux toast group and @fluxScripts.

    It dispatches the same "toast-show" event Flux::toast() does, so the toast
    looks and behaves the same. @js() encodes the text as data, never HTML.
--}}
@if (is_array($toast = session(\App\Support\Toast::SESSION_KEY)))
  <div hidden x-data x-init="setTimeout(() => $dispatch('toast-show', @js($toast)), 0)"></div>
@endif
