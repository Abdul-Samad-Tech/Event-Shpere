# EventSphere — agent rules

College event registration, check-in, and live updates. Laravel 12 + Livewire 3 + Volt + Alpine + Tailwind 3. Filament 4 lives at `/admin`. Realtime: Laravel Reverb + Echo (`routes/channels.php`). Public UI is Blade only.

## Stack

- **No React.** Public UI is Blade + Livewire 3 + Volt + Alpine, built with Vite/Tailwind. Do not add React unless the user explicitly asks.
- Filament 4 stays at `/admin`. Do not restyle it with the public design system.
- Realtime uses Laravel Reverb, Echo, and the private/public channels in `routes/channels.php`.
- Tests run on SQLite `:memory:` (see `phpunit.xml`). The app DB is MySQL.

## Design tokens — do not invent new ones

- Palette: teal / navy / coral. Tokens live in `tailwind.config.js` (`navy`, `coral`, `darkMode: 'class'`) and `:root` in `resources/css/partials/base.css` (`--es-teal` `#0b3d4a`, `--es-navy` `#071a28`, `--es-coral` `#e85d4c`).
- Fonts: `font-display` = Fraunces, `font-sans` = DM Sans. No new fonts or palettes.
- Prefer Tailwind token classes (`text-navy-900`, `bg-coral-600`, `dark:` pairs) over raw hex. See `docs/design-system.md` for the full token list (spacing, radius, shadows, surfaces, glass, motion presets).

```blade
{{-- Good --}}
<h1 class="font-display text-navy-900 dark:text-teal-50">{{ $title }}</h1>

{{-- Bad: new palette or a non-Fraunces display font --}}
<h1 class="font-serif text-[#c9963a]">{{ $title }}</h1>
```

## Where code goes

- Reusable UI → `resources/views/components/ui` as `<x-ui.*>` components.
- No magic strings: labels, routes, and roles go in `app/Constants` (or an existing enum) and user-facing text goes through `__()`.
- Business rules → `app/Services`, never in Blade or Livewire render methods.

```php
// Good
return redirect()->route(RouteConstant::LOGIN);

// Bad
return redirect('/login');
```

## Every UI change must

- Support dark mode (`dark:` classes or `.dark` rules).
- Honor `prefers-reduced-motion`.
- Keep keyboard focus visible (`focus-visible`).
- Fit at 360px width with no horizontal scroll.
- Associate `<label>` with inputs (`for`/`id`) — known gap, see `docs/ui-audit.md`.

## Workflow

- Every feature needs a feature test in `tests/Feature`.
- Before finishing: run `php artisan test` and `vendor/bin/pint`.
- For any CSS/JS change, run `npm run build`.
- `composer install` may need `--ignore-platform-req=ext-zip` on machines without the PHP zip extension.
- Baseline: 166 tests passing, 1 known failure (`CommandPaletteTest > events page exposes the search shortcut`).

## Never touch

- `.env`, secrets/credentials, or `vendor/`. Never commit `.env`.
