<?php

namespace App\PowerGrid\Themes;

use PowerComponents\LivewirePowerGrid\Themes\Flux;

/**
 * SP3's PowerGrid theme: PowerGrid's Flux theme, restyled to match the
 * existing skydash tables and brand tokens in resources/css/app.css.
 *
 *  - card      → same look as .skydash-card (16px radius, brand-tinted shadow)
 *  - header    → navy bar from --skydash-thead-bg, white uppercase labels
 *                (same as .skydash-thead)
 *  - rows      → --skydash-row-border lines, light zebra, brand-50 hover
 *  - controls  → brand-800 buttons, badges, checkboxes and focus rings
 *  - font      → font-sans, i.e. IBM Plex Sans from @theme in app.css
 *
 * Everything not overridden here (views, Flux search box, pagination, the
 * filter panel layout) is inherited from Flux. Each method takes Flux's
 * tokens and replaces only the keys listed, so a PowerGrid update that adds
 * new tokens still flows through.
 *
 * Every colour is a variable or utility from app.css, so dark mode follows the
 * same .dark overrides the rest of SP3 uses. Selected in
 * config/livewire-powergrid.php ('theme' => Sp3Theme::class). Tailwind picks
 * these classes up through the `@source "../../app"` line in app.css.
 */
class Sp3Theme extends Flux
{
    /** Square icon button used by every header control (columns, filter, export). */
    private const TRIGGER = 'relative inline-flex items-center justify-center font-medium whitespace-nowrap !w-12 !h-10 text-sm rounded-xl gap-2 border border-[var(--skydash-row-border)] bg-white text-brand-800 shadow-xs transition hover:bg-brand-50 hover:border-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-200 dark:border-white/10 dark:bg-white/10 dark:text-white dark:hover:bg-white/20 dark:focus:ring-brand-300/30';

    /** Filter inputs: same shape as Flux, with the brand focus ring from .skydash-input. */
    private const INPUT = 'rounded-lg border border-[var(--skydash-row-border)] bg-white text-sm text-zinc-700 shadow-xs py-2 px-3 placeholder-zinc-400 transition-colors focus:outline-none focus:border-brand-800 focus:ring-2 focus:ring-brand-200 dark:border-white/10 dark:bg-white/10 dark:text-zinc-300 dark:placeholder-zinc-500 dark:focus:border-brand-300 dark:focus:ring-brand-300/30';

    private const BADGE = 'absolute -top-1.5 -right-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-800 px-1.5 text-xs font-semibold text-white dark:bg-brand-300 dark:text-brand-900';

    /** @return array<string, mixed> */
    public function layout(): array
    {
        return array_replace_recursive(parent::layout(), [
            'layout' => [
                'card' => 'font-sans rounded-2xl border border-[oklch(0.90_0.01_250)] bg-white shadow-[0_8px_28px_oklch(0.30_0.07_250/0.08)] overflow-visible dark:border-white/10 dark:bg-[#0f172a]',
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public function header(): array
    {
        return array_replace_recursive(parent::header(), [
            'header' => [
                'layout'         => ['container' => 'p-4 md:px-6 md:flex md:flex-row w-full justify-between items-center gap-3'],
                'toggle_columns' => ['button' => self::TRIGGER],
                'soft_deletes'   => ['button' => self::TRIGGER],
                'filters'        => ['button' => self::TRIGGER],
                'filter_builder' => ['button' => self::TRIGGER, 'badge' => self::BADGE],
                'export'         => ['button' => self::TRIGGER],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public function table(): array
    {
        $th = 'px-6 py-3.5 text-xs font-bold uppercase tracking-[0.02em] whitespace-nowrap text-white';

        return array_replace_recursive(parent::table(), [
            'table' => [
                'layout' => [
                    'container'   => 'overflow-x-auto relative border-t border-[var(--skydash-row-border)] dark:bg-[#0f172a]',
                    'thead'       => 'bg-[var(--skydash-thead-bg)]',
                    'thead_tr'    => 'hover:bg-transparent! dark:hover:bg-transparent!',
                    'th'          => $th . ' text-start',
                    'th_actions'  => $th . ' text-end',
                    'tr'          => 'border-b border-[var(--skydash-row-border)] even:bg-[rgba(2,6,23,0.015)] hover:bg-brand-50 transition-colors dark:even:bg-white/[0.03] dark:hover:bg-white/5',
                    'tbody'       => 'text-sm text-[#111827] dark:text-[#f9fafb]',
                    'td'          => 'px-6 py-3 align-middle whitespace-nowrap',
                    'td_actions'  => 'px-6 py-3 align-middle whitespace-nowrap text-end',
                    'empty_state' => 'px-6 py-12 text-center text-sm text-[var(--color-muted)]',
                ],
                'checkbox' => [
                    'th'    => 'px-6 py-3.5 text-left text-xs font-bold text-white',
                    'input' => 'h-4 w-4 rounded border-white/60 bg-white accent-brand-800 focus:ring-2 focus:ring-brand-200 focus:ring-offset-0 dark:accent-brand-300',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public function footer(): array
    {
        return array_replace_recursive(parent::footer(), [
            'footer' => [
                'layout' => [
                    'container' => 'flex flex-wrap items-center gap-2 overflow-hidden rounded-b-2xl border-t border-[var(--skydash-row-border)] px-6 py-3 dark:bg-[#0f172a]',
                ],
            ],
            'pagination' => [
                'count_value' => 'font-semibold text-brand-800 dark:text-brand-200',
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public function filter(): array
    {
        return array_replace_recursive(parent::filter(), [
            'filter' => [
                'label'      => 'block text-xs font-semibold uppercase tracking-[0.02em] text-brand-800 dark:text-brand-200',
                'input'      => self::INPUT . ' w-full',
                'select'     => ['select' => self::INPUT . ' w-full pr-8 appearance-none cursor-pointer'],
                'boolean'    => ['select' => self::INPUT . ' w-full pr-8 appearance-none cursor-pointer'],
                'input_text' => [
                    'select' => self::INPUT . ' w-full pr-8 appearance-none cursor-pointer',
                    'input'  => self::INPUT . ' w-full',
                ],
                'number'     => ['input' => self::INPUT . ' w-full min-w-[5rem] block'],
                'dropdown'   => [
                    'trigger' => self::TRIGGER,
                    'badge'   => self::BADGE,
                    'title'   => 'text-base font-semibold text-brand-800 dark:text-brand-100',
                    'apply'   => 'inline-flex items-center gap-1.5 rounded-lg bg-brand-800 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-200 dark:bg-brand-300 dark:text-brand-900 dark:hover:bg-brand-200',
                ],
            ],
        ]);
    }
}
