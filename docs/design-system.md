# EventSphere design system

Public UI is Blade, Alpine, and Tailwind. The catalog at `/design-system` is registered only when `APP_ENV=local`.

## Color

| Token | Value | Use |
| --- | --- | --- |
| `--es-teal` | `#0b3d4a` | Headings, outlines, focus |
| `--es-navy` | `#071a28` | Dark surfaces, display text |
| `--es-coral` | `#e85d4c` | Hover and accents |
| `--es-coral-strong` | `#d14332` | Primary buttons (white text, 4.6:1) |
| `--es-ink` | `#0f172a` | Body text. Flips to `#e2e8f0` in dark mode |
| `--es-muted` | `#64748b` | Labels and secondary text |
| `--es-surface` | `#ffffff` | Cards. Flips to `#0b1220` in dark mode |
| `--es-line` | teal at 10% | Hairline borders |

Tailwind `navy` and `coral` scales match these values. Prefer `text-navy-900`, `bg-coral-600`, and `dark:` pairs over raw hex.

## Typography

Fraunces is `font-display`. DM Sans is `font-sans`.

### Bold poster

`es-bold-*` is a single high-contrast poster: a 2px solid border, a hard offset shadow, and oversized Fraunces numerals. It appears on the landing stats strip and the leaderboard header only.

| Class | Role |
| --- | --- |
| `es-bold-section` | The framed surface |
| `es-bold-strip` | Three-up stats row, stacked under 640px |
| `es-bold-cell` | One stat inside the strip |
| `es-bold-kicker`, `es-bold-label` | Uppercase DM Sans |
| `es-bold-title`, `es-bold-lede` | Header title and sentence |
| `es-bold-numeral` | Oversized Fraunces figure |
| `es-bold-head`, `es-bold-stat` | Header row that holds the figure |

| Token | Size |
| --- | --- |
| `--es-type-xs` | 0.75rem |
| `--es-type-sm` | 0.875rem |
| `--es-type-base` | 1rem |
| `--es-type-lg` | 1.125rem |
| `--es-type-xl` | 1.25rem |
| `--es-type-2xl` | 1.5rem |
| `--es-type-3xl` | 1.875rem |

## Spacing, radius, shadow

Spacing steps are `--es-space-1` through `--es-space-12` (0.25rem to 3rem).

| Token | Value | Also available as |
| --- | --- | --- |
| `--es-radius-1` | 0.5rem | |
| `--es-radius-2` | 0.85rem | `--es-radius-sm` |
| `--es-radius-3` | 1.25rem | `--es-radius` |
| `--es-radius-4` | 1.5rem | `--es-radius-lg` |
| `--es-radius-pill` | 9999px | |

| Token | Light | Dark | Also available as |
| --- | --- | --- | --- |
| `--es-shadow-1` | `0 10px 28px -18px rgba(7, 26, 40, 0.35)` | `0 16px 36px -24px rgba(0, 0, 0, 0.55)` | `--es-shadow-sm` |
| `--es-shadow-2` | `0 16px 36px -24px rgba(7, 26, 40, 0.4)` | `0 18px 40px -26px rgba(0, 0, 0, 0.62)` | |
| `--es-shadow-3` | `0 24px 56px -32px rgba(7, 26, 40, 0.48)` | `0 22px 48px -30px rgba(0, 0, 0, 0.7)` | `--es-shadow` |
| `--es-shadow-4` | `0 32px 72px -28px rgba(7, 26, 40, 0.55)` | `0 28px 64px -24px rgba(0, 0, 0, 0.75)` | |

Tailwind: `rounded-es-1` through `rounded-es-4`, plus `rounded-es`, `rounded-es-sm`, `rounded-es-lg`. Shadows: `shadow-es-1` through `shadow-es-4`, plus `shadow-es` and `shadow-es-sm`.

## Surfaces

The design lab’s three readings share one scale. Base and raised are the quiet cards. Glass is the frosted reading. The press style is the tactile control.

| Token | Light | Dark | Use |
| --- | --- | --- | --- |
| `--es-surface-base` | `#f4f7f7` | `#071a28` | Page ground |
| `--es-surface-raised` | `#ffffff` | `#0b1220` | Cards. `--es-surface` points here |
| `--es-surface-glass` | white at 58% | white at 8% | Frosted panels |
| `--es-surface-overlay` | navy at 72% | black at 66% | Scrims |

Tailwind: `bg-surface-base`, `bg-surface-raised`, `bg-surface-glass`, `bg-surface-overlay`.

Classes: `.es-surface-base`, `.es-surface-raised`, `.es-surface-glass`, `.es-surface-overlay`.

### Glass recipe

| Token | Value |
| --- | --- |
| `--es-glass-blur-sm` | 12px, 8px below 768px |
| `--es-glass-blur` | 20px, 12px below 768px |
| `--es-glass-blur-lg` | 32px, 16px below 768px |
| `--es-glass-border` | white at 42% light, 14% dark |
| `--es-glass-highlight` | inset top edge, white at 70% light and 22% dark |
| `--es-glass-noise` | `none` until `.es-glass-noise` opts in |

`.es-surface-glass` uses the 20px blur, the border, and the inner highlight. Add `.es-glass-sm` or `.es-glass-lg` to change the blur, and `.es-glass-noise` for the grain. Tailwind blur utilities are `backdrop-blur-es-sm`, `backdrop-blur-es`, and `backdrop-blur-es-lg`.

When `backdrop-filter` is missing, `--es-surface-glass` switches to `--es-surface-glass-solid` (white at 94% light, `#0b1220` at 94% dark) and the blur is removed. Floating chrome does the same with `--es-glass-chrome-solid`, and `--es-glass-specular` and `--es-glass-edge` are cleared.

### Liquid glass

Floating layers use one recipe. Content cards do not.

| Token | Role |
| --- | --- |
| `--es-glass-specular` | Top sheen, 1.15rem tall, painted above the fill |
| `--es-glass-edge` | Soft gradient drawn in the border box |
| `--es-glass-fill` | The chrome color inside the padding box. Follows `--es-glass-chrome`, and the stronger token while the nav is scrolled |
| `--es-glass-highlight` | 1px inset specular line |

| Class | Blur | Shadow |
| --- | --- | --- |
| `.es-glass-elevate-1` | `--es-glass-blur-sm` | `--es-shadow-1` |
| `.es-glass-elevate-2` | `--es-glass-blur` | `--es-shadow-2` |
| `.es-glass-elevate-3` | `--es-glass-blur-lg` | `--es-shadow-3` |

Phones already lower those three blur tokens (8px, 12px, 16px under 768px). `.es-glass-filter` points at the middle blur, so the nav, sheets, palette, toasts, and tab bar follow that reduction.

Glass is for the navigation bar, bottom tabs, sheets, command palette, toasts, and the ticket pass foil. A bento card tone of `glass` exists for that floating case. Dashboard, event, and leaderboard cards stay `raised` or `quiet`.

Ink on the 92% chrome stays above 4.5:1. In light mode, `#0f172a` on a chrome that has blended toward white is about 14:1 even over a navy photo. In dark mode, `#e2e8f0` on the navy chrome blended toward white is about 11:1. The opaque fallback is higher.

### Bento

`<x-ui.bento-grid>` is one column under 640px, 6 columns from 640px, and 12 columns from 1024px. Existing `.es-bento` pages are unchanged.

`<x-ui.bento-card>` keeps `span` (`tile`, `wide`, `tall`) for those pages. New `size` values apply only inside the new grid:

| Size | Tracks |
| --- | --- |
| `sm` | 1 × 1 |
| `wide` | 2 × 1 |
| `tall` | 1 × 2 |
| `hero` | 2 × 2 |

`tone` is `raised` (default, solid), `quiet` (base fill, no shadow), or `glass` (floating recipe only).

A pointer spotlight sets `--es-spot-x`, `--es-spot-y`, and `--es-spot` from Alpine (`bentoSpotlight`). It stays off for coarse pointers, touch, and `prefers-reduced-motion`.

## Tactile press
| --- | --- | --- |
| `--es-press-shift` | 1px down | 1px down |
| `--es-press-highlight` | inset white top edge | inset white at 20% |
| `--es-press-inset` | inset navy shade | inset black shade |

`.es-press` rests on the highlight and shadow 2. While pressed it moves by `--es-press-shift` and swaps in the inset shadow. `prefers-reduced-motion: reduce` keeps the button still.

## Motion presets

Every timed animation uses one of three presets. `prefers-reduced-motion: reduce` turns the transition off and leaves the end state in place.

| Preset | Duration | Easing | Spring | Use |
| --- | --- | --- | --- | --- |
| subtle | 160ms | `cubic-bezier(0.4, 0, 0.2, 1)` | stiffness 520, damping 40 | Press, page exit, button color |
| standard | 280ms | `cubic-bezier(0.22, 1, 0.36, 1)` | stiffness 380, damping 36 | Reveal, filter sheet, page enter, charts, magnetic pull |
| expressive | 480ms | `cubic-bezier(0.16, 1, 0.3, 1)` | stiffness 280, damping 22 | Stagger, swipe, tilt |

CSS: `--es-duration-*` and `--es-ease-*`. Tailwind: `duration-subtle`, `duration-standard`, `duration-expressive`, `ease-subtle`, `ease-standard`, `ease-expressive`.

JavaScript: `resources/js/motion/presets.js` exports `motionPreset`. Press, tilt, and magnetic springs are the same objects, re-exported from `resources/js/motion/reduced.js`.

## Components

| Piece | Class or component |
| --- | --- |
| Button | `.es-btn` with `.es-btn-primary`, `.es-btn-outline`, `.es-btn-ghost`, or `<x-ui.ripple-button>` |
| Card | `<x-ui.surface>` and `<x-ui.surface quiet>`, `<x-ui.bento-grid>` with `<x-ui.bento-card>`, or `.es-card` |

Component CSS lives in `resources/css/partials/components/` (layout, cards, forms, chips, buttons, feedback, listing, brand, auth, pass, venue, command, live, show, chrome, status, controls). `components.css` only imports those files, in the original order, still inside `@layer components`.
| Chip | `.es-chip`, `.es-chip-coral`, `.es-chip-ok` |
| Input | `.es-control` inside `.es-field` with `.es-label` |
| Toast | `<x-ui.toast title="Seat held" body="You are registered." tone="ok" />` |
| Empty state | `<x-ui.empty-state title="Nothing here yet" description="Approved gatherings will show up in this space." />` |
| Skeleton | `<x-ui.skeleton>`, `<x-ui.skeleton-row>`, `<x-ui.skeleton-stat>`, `<x-ui.skeleton-event-card>` |

`tone` on a toast is `info`, `ok`, `warn`, or `bad`.
