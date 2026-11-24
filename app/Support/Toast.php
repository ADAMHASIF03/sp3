<?php

namespace App\Support;

/**
 * A Flux toast for the NEXT page.
 *
 * Flux::toast() sends a browser event with the current Livewire response, so
 * it is lost when that response is a full redirect (e.g. "Evaluation
 * submitted" → back to the list). Toast::next() puts the same toast in the
 * session instead; partials/flash-toast, included in both layouts, shows it
 * once on the page that loads next.
 *
 * Anywhere else, use Flux::toast() directly.
 */
final class Toast
{
    public const SESSION_KEY = 'flux_toast';

    /**
     * @param  'success'|'warning'|'danger'|null  $variant
     */
    public static function next(string $text, ?string $variant = null, ?string $heading = null): void
    {
        session()->flash(self::SESSION_KEY, self::payload($text, $variant, $heading));
    }

    /**
     * Same shape Flux::toast() dispatches as "toast-show", so the toast group
     * shows it exactly like a Livewire toast.
     *
     * @return array{duration: int, slots: array<string, string>, dataset: array<string, string>}
     */
    public static function payload(string $text, ?string $variant = null, ?string $heading = null): array
    {
        return [
            'duration' => 5000,
            'slots'    => array_filter(['text' => $text, 'heading' => $heading], fn ($v) => filled($v)),
            'dataset'  => array_filter(['variant' => $variant], fn ($v) => filled($v)),
        ];
    }
}
