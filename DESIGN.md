# SP3 design system

How SP3 (Sistem Penilaian P&P) looks and why. Every page follows this file;
new pages use the token **names** below, never raw colours or sizes.

Source of truth for values: `resources/css/app.css` (`@theme` + `:root` / `.dark`).
Tables: `app/PowerGrid/Themes/Sp3Theme.php`.

**Audience and feel.** Staff and students of UIS doing an official, slightly
sensitive task: rating lecturers and reading those ratings. The UI should feel
**calm, institutional and trustworthy**: one navy brand colour, a lot of white,
plain type, no decoration. Colour carries meaning (status, performance), not mood.

---

## Colour

One brand colour (navy), one neutral scale, three status colours. No second
accent, no gradients.

| Token | Value (light) | Dark | Role |
|---|---|---|---|
| `brand-800` | `oklch(0.30 0.07 250)` | `brand-300` for text/buttons | **Primary**: primary buttons, links, active nav, table header bar |
| `brand-900` | `oklch(0.235 0.055 250)` | — | Primary button hover |
| `brand-700` | `oklch(0.40 0.083 250)` | — | Secondary hover |
| `brand-50` / `brand-100` | `oklch(0.97…0.94 0.01…0.02 250)` | `white/10` | Row hover, selected nav, icon tiles |
| `brand-200` / `brand-300` | `oklch(0.885 / 0.805 …)` | — | Focus rings (`ring-brand-200`); primary colour in dark mode |
| `ink` | `oklch(0.26 0.02 250)` | `oklch(0.92 …)` | Body text, numbers |
| `text-2` | `oklch(0.35 0.02 250)` | `oklch(0.80 …)` | Secondary text |
| `muted` | `oklch(0.48 0.02 250)` | `oklch(0.72 …)` | Hints, captions, "—" |
| `line` | `oklch(0.86 0.01 250)` | `oklch(0.28 …)` | Dividers |
| `canvas` | `oklch(0.97 0.005 250)` | `oklch(0.17 …)` | Page background |
| `surface` | white | `oklch(0.21 …)` / `#0f172a` | Cards, tables |
| `success` (+ `-tint`) | `oklch(0.55 0.12 150)` | tint `oklch(0.30 0.05 150)` | Active, "all good", score ≥ 37/60 |
| `warning` (+ `-tint`) | `oklch(0.68 0.13 70)` | tint `oklch(0.32 0.05 80)` | Data gaps, score 25–36/60 |
| `danger` (+ `-tint`) | `oklch(0.52 0.16 25)` | tint `oklch(0.30 0.05 25)` | Blocking problems, score < 25/60 |

Rules:
- Status always comes as **text + colour** (a pill with words), never colour alone.
- Tints are backgrounds only; the matching solid colour is the text on them.
- `teal-600` and `gold-500` exist in `@theme` but have no role yet. Don't use them until one is decided here.
- Body text on `surface` must reach 4.5:1 contrast; `muted` is for 12–13px hints only, not for anything someone has to read to act.

## Typography

| Use | Family | Size / line height | Weight |
|---|---|---|---|
| Everything | **IBM Plex Sans** (`font-sans`) | — | 400 / 500 / 600 |
| Page title | Plex | 20px / 28px (`text-xl`) | 600 |
| Card number | Plex, tabular figures | 30px / 36px (`text-3xl`) | 600 |
| Section label, buttons | Plex | 14px / 20px (`text-sm`) | 500–600 |
| Body, table cells | Plex | 14px / 20px (`text-sm`) | 400 |
| Table header | Plex, uppercase, `tracking-[0.02em]` | 12px / 16px (`text-xs`) | 700 |
| Hints, captions | Plex | 12px / 16px (`text-xs`) | 400–500 |

- Numbers are tabular everywhere (`body { font-variant-numeric: tabular-nums }`) so score columns line up.
- **Lora** (`font-serif`) is no longer used on any screen (the lecturer dashboard dropped it). Keep it for printed reports only, or remove it.
- **Instrument Sans** is still loaded in `partials/head.blade.php` (Laravel starter-kit leftover) and unused. Remove it to save a font download.
- **Language**: pages currently mix Malay and English. Until the bilingual decision is made, use **one language per page**.

## Spacing and layout

- 4px base scale (Tailwind default). Common steps: 8, 12, 16, 20, 24px.
- Page container: `max-w-[85rem] px-4 sm:px-6 lg:px-8`, top/bottom `py-10 lg:py-14`.
- Between page blocks (header → controls → cards → table): `mb-4` after the title, `mb-6` after controls and card rows.
- Card padding `p-5`; table cells `px-6 py-3`.

## Shape and depth

- Radius: **16px** cards and table cards (`rounded-2xl`), **8px** buttons and inputs (`rounded-lg`), **12px** icon buttons (`rounded-xl`), full for pills.
- One shadow only, for cards: `0 8px 28px oklch(0.30 0.07 250 / 0.08)` (a faint navy tint). Nothing else has a shadow.
- Card border: `oklch(0.90 0.01 250)`; dark: `white/10`.

## Components

**Buttons**
- *Primary*: `bg-brand-800 text-white hover:bg-brand-900`; dark `bg-brand-300 text-brand-900`. One per view (e.g. "Export PDF", "View report" per row).
- *Secondary (outline)*: `border-brand-800 text-brand-800 hover:bg-brand-800 hover:text-white`. Used for "Show these", "Appoint HOD".
- *Icon button* (table toolbar): 48×40, `rounded-xl`, brand icon, brand border on hover.
- Every button: `focus:ring-2 ring-brand-200`; disabled = `opacity-50 cursor-not-allowed`, and the reason is shown as a hint next to it (e.g. "Select an academic session to enable PDF export").

**Stat card**: icon tile (32px, tint background) + label → big number (`text-3xl`) → one-line hint → optional "Show these" outline button that applies the matching table filter. Colour of icon and label = the status it reports (danger / warning / success / brand). Turns success-green with a tick when the count is 0.
Component: `<x-stat-card tone="brand|success|warning|danger|muted" label="…">` with slots `icon`, `hint`, `action`; the default slot is the big number. Used on the lecturer dashboard. *To do:* move `admin/department/department-list` and `lecturer/department-report-list` (still inline copies) onto it.

**Band pill**: `<x-band-pill :score="$normalized" />` shows the performance band coloured by `EvaluationScoring::bandTone()` (≥37 success, 25–36 warning, below 25 danger); `:score="null"` shows "No respondent". Use it wherever a /60 score gets a band.

**Progress bar** (response rate): 8px track on `--color-canvas`, fill `brand-800` (dark `brand-300`). Neutral on purpose — there is no response-rate target, so the bar never turns amber or green.

**Tables**: always PowerGrid with `Sp3Theme`:
- navy header bar (`--skydash-thead-bg`), white uppercase labels
- zebra rows, `brand-50` hover, `--skydash-row-border` lines
- toolbar top-right: column toggle → export → filter popover (with count badge) → search
- checkboxes only when there is something to do with the selection (export, bulk action)
- every row action and every filter re-checks access on the server
- HTML cells (badges) need a plain-text export twin column

**Pills**: `rounded-full px-2.5 py-1 text-xs font-semibold`, tint background + solid text of the same status.

**Inputs/selects**: 8px radius, `--skydash-row-border` border, brand focus border + `ring-brand-200`.

**Navigation**: Flux sidebar; active item = `brand-800` background, white text, 3px left bar.

## Imagery and icons

- Icons: **Heroicons via Flux** (`<flux:icon.name />`), `mini` (20px) in cards and buttons, `micro` (16px) inline. No emoji, no other icon set.
- No photos or illustrations in the app. The SP3 logo only in the sidebar and login.

## Not allowed

Gradients, glass/blur effects, coloured page backgrounds, a second accent colour,
colour-only status, emoji as icons, and centred hero layouts. This is a work tool,
not a marketing site.

## Open decisions

1. Malay, English, or bilingual UI (affects every label).
2. Remove Preline (still imported in `app.css`; used only by the import-page accordions and the row menus on the old Lecturer/Student admin lists, which go away when those move to PowerGrid).
3. Give `teal-600` / `gold-500` a role or delete them.
