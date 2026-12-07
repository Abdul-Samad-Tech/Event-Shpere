# EventSphere UI audit

Static review of `routes/web.php`, `routes/auth.php`, `resources/views/livewire/**`, `resources/views/components/ui/**`, `resources/css/partials/**`, `resources/js/app.js`, and `resources/js/motion/**`. No application code was changed. Findings were not re-checked in a browser at 360px; sizes below come from the CSS and markup.

Filament `/admin` is out of scope.

Severity:

- **P1** — blocks a task, fails a basic accessibility check, or loads a heavy cost on a common page.
- **P2** — inconsistent or awkward, still usable.
- **P3** — cleanup, dead code, or a small polish gap.

---

## 1. Pages and the class behind them

Public chrome is `layouts/eventsphere.blade.php` unless noted. That layout always mounts `livewire:shared.dark-mode-toggle` (`App\Livewire\Shared\DarkModeToggle`, which only renders `x-ui.theme-switch`), `livewire:command-palette` (`App\Livewire\CommandPalette`), `x-ui.bottom-tabs` (hidden on the event show route), `x-ui.locale-switcher`, `x-ui.guest-auth-menu` or `livewire:shared.logout-button` (`App\Livewire\Shared\LogoutButton`), and `x-ui.brand-logo`.

| Route | Name | Screen | Livewire / Volt class | Main UI |
| --- | --- | --- | --- | --- |
| `GET /` | `home` | Standalone `welcome.blade.php`. Loads `welcome.js`, not `app.js`. | None. `HomeController`. | Custom header, hero, stat tickers, event rail, role cards, testimonial rail, footer. `x-ui.brand-logo`, `x-ui.locale-switcher`, `x-ui.theme-switch`, `x-ui.guest-auth-menu`, `x-ui.number-ticker`, `x-ui.event-cover`, `x-ui.relative-time`. |
| `POST /locale` | `locale.update` | No page. | None. `LocaleController`. | — |
| `GET /events` | `events.index` | `events/index.blade.php` | `App\Livewire\Events\BrowseEvents` (`#[Lazy]`, also `->lazy('on-load')`) | `x-ui.page-header`, `x-ui.surface` filters, calendar, grid/list, discover deck, mobile filter sheet. Cards: `x-ui.bento-card`, `x-ui.event-cover`, `x-ui.relative-time`, `x-ui.empty-state`, `x-ui.skeleton-event-card`. |
| `GET /events/create` | `events.create` | `events/create.blade.php` | `App\Livewire\Events\CreateEventForm` | `x-ui.page-header`, `x-ui.event-location-card`, `x-ui.capacity-dial`, `x-ui.event-cover`, `x-ui.tactile-button`. |
| `GET /events/{slug}/edit` | `events.edit` | `events/edit.blade.php` | `App\Livewire\Events\EditEventForm` | Same family as create, without the capacity dial. |
| `GET /organizer/events/{slug}/scan` | `events.scan` | `events/scan.blade.php` | `App\Livewire\Attendance\QrScanner` | `x-ui.page-header`, `x-ui.surface`, `#qr-reader`, manual payload field, `x-ui.skeleton`. |
| `GET /organizer/events/{slug}/check-ins` | `events.checkin` | `events/checkin.blade.php` | `App\Livewire\Attendance\CheckInList` (lazy) | `x-ui.page-header`, roster rows, pulse skeletons. |
| `GET /organizer/events/{slug}/check-in/roster` | `events.checkin.roster` | JSON. | None. `CheckInSyncController`. | — |
| `POST /organizer/events/{slug}/check-in/sync` | `events.checkin.sync` | JSON. | None. `CheckInSyncController`. | — |
| `GET /organizer/events/{slug}/attendance.xlsx` | `events.attendance.export` | Download. | None. `AttendanceExportController`. | — |
| `GET /events/{slug}/share.png` | `events.share-image` | Image. | None. `ShareImageController`. | — |
| `GET /offline` | `offline` | `offline.blade.php` → `errors/status.blade.php` | None. | Status page. Own reduced-motion CSS. |
| `GET /events/{slug}` | `events.show` | `events/show.blade.php` | `App\Livewire\Events\ShowEvent` | Hero cover, share and calendar menus, tabs. Children below. Bottom tabs are omitted; a fixed dock replaces them. |
| `GET /events/{slug}/venue-layout` | `events.venue-layout` | JSON for the floor plan. | None. `VenueLayoutController`. | — |
| `GET /dashboard` | `dashboard` | `dashboard.blade.php` | Embeds `OrganizerDashboard` or `ParticipantDashboard`. `DashboardController` only picks the shell. | Segmented Organizer / Participant links, then the matching dashboard. |
| `GET /dashboard/organizer` | `dashboard.organizer` | Full-page component | `App\Livewire\Dashboard\OrganizerDashboard` (lazy) | `x-ui.page-header`, stat `x-ui.bento-card`s, `x-ui.number-ticker`, door-ops select, `livewire:events.event-announcement-form`, event rows with `x-ui.event-cover`, `x-ui.empty-state`. |
| `GET /onboarding` | `onboarding` | Full-page component | `App\Livewire\Onboarding\ParticipantOnboarding` | `x-ui.page-header`, category and time-bucket choices. |
| `GET /dashboard/participant` | `dashboard.participant` | Full-page component | `App\Livewire\Dashboard\ParticipantDashboard` (lazy) | Points, quests, badges, registration list. `x-ui.bento-card`, `x-ui.number-ticker`, `x-ui.schedule-warning`, `x-ui.event-location-card`, `livewire:attendance.rotating-attendance-qr`, `x-ui.empty-state`. AOS on registration rows. |
| `GET /verify/{code?}` | `certificates.verify` | `certificates/verify.blade.php` | `App\Livewire\Certificates\VerifyCertificate` | Code form, `x-ui.ripple-button`, `x-ui.skeleton`, `x-ui.certificate-board` → `x-ui.ticket-pass`. |
| `GET /certificates/verify/{code?}` | unnamed | Redirect to `certificates.verify`. | None. | — |
| `GET /certificates/{certificate}/download` | `certificates.download` | File. | None. `CertificateController`. | — |
| `GET /certificates/{certificate}/print` | `certificates.print` | `certificates/print.blade.php` | None. | Print stylesheet with its own keyframes. |
| `GET /certificates/{certificate}/preview` | `certificates.preview` (literal name, not `RouteConstant`) | PDF preview. | None. | — |
| `GET /leaderboard` | `leaderboard` | `gamification/leaderboard.blade.php` | `App\Livewire\Gamification\Leaderboard` (lazy) | `x-ui.number-ticker`, ranked `x-ui.bento-card` (first place uses `es-bento-ink`), `x-ui.empty-state`. |
| `GET /contact` | `contact` | Full-page component | `App\Livewire\Pages\ContactPage` | Form, `x-ui.ripple-button`, `x-ui.surface`, `x-ui.mail-actions`. |
| `GET /calendar/events/{slug}.ics` | `calendar.download` | Download. | None. `CalendarController`. | — |
| `GET /profile` | `profile` | `profile.blade.php` | Volt: `livewire.profile.update-profile-information-form`, `update-password-form`, `delete-user-form`. Plus `LogoutButton`. | `x-ui.page-header`, `x-ui.surface`. |
| `GET /design-system` | `design-system` | Local only. | None. | Catalog of buttons, surfaces, toasts, skeletons. |
| `GET /design-lab` | `design-lab` | Local only. | None. | `design-lab/sample.blade.php`. |
| `GET /register` | `register` | Volt `pages.auth.register` | Anonymous Volt class, `#[Layout('layouts.guest')]` | `x-ui.google-login-button`, `x-ui.ripple-button`. |
| `GET /login` | `login` | Volt `pages.auth.login` | Same layout | Demo role buttons, `x-ui.google-login-button`. |
| `GET /forgot-password` | `password.request` | Volt `pages.auth.forgot-password` | Guest layout | `x-ui.ripple-button`. |
| `GET /reset-password/{token}` | `password.reset` | Volt `pages.auth.reset-password` | Guest layout | `x-ui.ripple-button`. |
| `GET /verify-email` | `verification.notice` | Volt `pages.auth.verify-email` | Guest layout | Resend form. |
| `GET /confirm-password` | `password.confirm` | Volt `pages.auth.confirm-password` | Guest layout | `x-ui.ripple-button`. |
| `GET /auth/google` and callback | `auth.google.*` | Redirects. | None. `GoogleAuthController`. | — |

### Event show children

`ShowEvent` renders these inside the page. Several are `lazy="on-load"`, so they request themselves as soon as the show page is in the DOM, including while their tab is hidden with `x-show`.

| Piece | Class | Shared UI |
| --- | --- | --- |
| FAQ | `App\Livewire\Events\EventFaqAssistant` | Question field. |
| Announcements (overview) | `App\Livewire\Events\EventAnnouncementForm` | List plus composer. `x-ui.relative-time`. |
| Venue tab | `App\Livewire\Events\VenueFloorPlan` (lazy) | Canvas floor plan. Alpine `venueFloorPlan` from `app.js`. |
| Gallery tab | `App\Livewire\Events\EventGallery` (lazy) | Thumb grid and lightbox. |
| Feedback tab | `App\Livewire\Feedback\FeedbackForm` (lazy) | Star group, comment, submit. |
| Pulse card | `App\Livewire\Analytics\LiveEventPulse` (lazy) | `x-ui.number-ticker`. |
| Registration card and mobile dock | `App\Livewire\Registration\RegisterButton` | `x-ui.schedule-warning`, `x-ui.event-location-card`, `livewire:attendance.rotating-attendance-qr`, `x-ui.slide-confirm`, `x-ui.skeleton`. |
| Ticket | `App\Livewire\Attendance\RotatingAttendanceQr` | `x-ui.ticket-pass`. Also used on the participant dashboard and in Filament. |

`resources/views/livewire/layout/navigation.blade.php` is the unused Breeze Volt nav (`layouts/app.blade.php` is the matching unused shell). No current view extends `layouts.app`.

---

## 2. UI inconsistencies

### P1

None that break layout by themselves. The contrast and label issues in section 3 are the ones that should be fixed first.

### P2

**Two product chromes.** Home is a one-off document (`welcome.blade.php` + `welcome.css` + `welcome.js`). Every other public page uses `layouts/eventsphere.blade.php`, `app.js`, the command button, and the mobile tab bar. Home has no command palette and no bottom tabs. Auth uses a third shell, `layouts/guest.blade.php`.

**Radius is not one system.** Tokens in `base.css` are 8px, 13.6px, 20px, 24px, and pill. Markup still mixes `rounded-es`, `rounded-xl` (12px), `rounded-2xl` (16px), `rounded-lg` (8px), and `rounded-full`. Examples: site nav links and the mobile menu in `layouts/eventsphere.blade.php` use `rounded-xl`; browse calendar and gallery use `rounded-2xl` / `rounded-lg`; bento cards use `rounded-es`. The show hero hard-codes `border-radius: 1.5rem` in `.es-show-hero` instead of `--es-radius-4`.

**Button families.** Shared actions are `.es-btn` / `.es-btn-primary` / `.es-btn-outline` in `components.css`. Home restyles outline buttons again, unlayered, in `welcome.css` (`.es-home-canvas .es-btn-outline` and the following rules), so the home outline fill is `#f4f7f7` even when the rest of the app follows the surface tokens. Auth and verify use `x-ui.ripple-button`. Create uses `x-ui.tactile-button`. Browse calendar arrows are one-off `rounded-full` icon buttons, not `.es-btn`.

**Shadows.** Tokens exist (`--es-shadow-1` through `--es-shadow-4`). Gallery tiles use Tailwind `shadow-sm` and `hover:shadow-lg`. The venue tooltip in `components.css` uses a raw `box-shadow: 0 8px 24px rgba(7, 26, 40, 0.35)`.

**Type scale.** Tokens `--es-type-*` exist. Views mostly use Tailwind (`text-sm`, `text-xs`) plus raw sizes: browse calendar `text-[0.65rem]` and `text-[0.7rem]`, dock kicker `font-size: 0.62rem`, command trigger `0.75rem`. Display type is Fraunces on home and on `.es-show-hero-title`, and also hard-coded as `Fraunces, ui-serif` on `.es-show-dock-value` instead of `font-display`.

**Spacing.** `.es-page` always pads `2.5rem 1rem 6rem`. The layout also adds `.es-tab-pad` (`5.75rem` plus the safe area) on every page except event show. Mobile pages therefore stack a large content pad and a tab-bar pad. Event show replaces that with `.es-show-page { padding-bottom: 7.5rem }` for the dock. Home uses its own section padding in `welcome.css`.

**Duplicated CSS.** `resources/css/app.css` imports every partial, including `welcome.css` and `design-lab.css`, on both the home bundle and the app bundle. Home rules never apply on app pages, and lab rules never apply outside `/design-lab`, but both ship everywhere. `welcome.css` is unlayered, so any future generic selector there will beat `@layer components`.

**Theme control is wrapped twice.** Home calls `x-ui.theme-switch` directly. The app shell mounts a Livewire component whose only job is to render that same switch.

**Copy that bypasses `app/Constants` (and often `__()`).**

| Where | Strings |
| --- | --- |
| `profile.blade.php` | `Account`, `Profile`, `Keep your campus identity current…` |
| `dashboard.blade.php` | `Organizer`, `Participant` |
| `create-event-form.blade.php`, `edit-event-form.blade.php` | `Title`, `Category`, `Description`, `Starts (UTC)`, `Ends (UTC)`, `Capacity`, `Uploading cover…`, `Uploading gallery…`, `Save changes`, `Cover preview`, `Current cover`, `Cover image`, `Selected`, `None` |
| `event-gallery.blade.php` | `Gallery`, `Photos will appear here…`, `Close`, `Gallery preview` |
| `discover-deck.blade.php` | `That's the deck`, `Every card in this list…`, `Show more events`, `Open`. Swipe hint and Skip/Save constants are printed without `__()`. |
| `resources/js/motion/gestures.js` `hint()` | Hard-coded `Save` and `Skip`, so the live region ignores locale files. |
| `show-event.blade.php` | `Organizer tools`, `Edit event`, `QR scanner`, `Check-in list` |
| `register-button.blade.php` | `Registration`, `Sign in to register…`, `Log in to register`, `You are registered…` |
| `feedback-form.blade.php` | `Your voice`, sign-in and waitlist sentences, `Rating`, `Rate N stars`, `Comment`, placeholder |
| `qr-scanner.blade.php` | `Door ops`, `QR check-in`, the lede, `Online` / `Offline`, `Or paste rotating payload`, `Check in`, `Starting camera…`, `Verifying…` |
| `layouts/guest.blade.php` | Password, verification, and default panel sentences (`Account recovery`, `Welcome back`, `Campus Night`, …). Register copy is translated; the other branches are not. |
| `design-system.blade.php` | `Ripple`, and two toast samples (`Check the door`, `Not accepted`) |

`routes/web.php` names the certificate preview route with the literal `'certificates.preview'` instead of `RouteConstant`.

### P3

- `livewire/layout/navigation.blade.php` and `layouts/app.blade.php` are the Breeze gray nav. Nothing routes to them.
- `public/images/brand/hero-concert.jpg` (152 KB) and `Gemini_Generated_Image_mlad9omlad9omlad.jpg` (97 KB) are not referenced by the current hero. The live hero is `hero-night.jpg`.
- `components/ui/marquee.blade.php` remains, and home no longer uses it.
- `resources/js/welcome/hero-scene.js` and `ticket-field.js` (a Three.js scene) are not imported by `welcome.js`.
- Design-system toast samples mix constants and inline English.

---

## 3. Accessibility

What already holds: skip links on home and the app shell, `:where(a, button, …):focus-visible` in `base.css`, coral focus rings on most custom controls, tab semantics on the home calendar and the event show tabs, `aria-expanded` on menus, a labelled command-palette input, and a focus trap on the browse filter sheet. Motion modules in `resources/js/motion/**` check `prefers-reduced-motion` before they animate. `liquid-glass.js` bails on reduced motion and on low-end devices.

### P1

**Labels are not tied to fields.** `create-event-form.blade.php` and `edit-event-form.blade.php` render `<label class="es-label">` with no `for`, and the inputs have no `id`. The same pattern is on the feedback comment (`feedback-form.blade.php`) and the scanner paste field (`qr-scanner.blade.php`, “Or paste rotating payload”). A screen reader will not announce the visible label when the control is focused.

**Glass / translucent text can fail contrast.**

- `.es-bento-ink` (`surfaces.css`) is `rgba(7, 26, 40, 0.46)` with `#f0fdfa` text and an 8px blur. Over a light page that blends to a mid gray. Leaderboard rank 1 uses this class (`leaderboard.blade.php`). Small rank and name text on that card is the failure.
- `.es-show-dock-kicker` is `#64748b` at `0.62rem` (about 10px) on `.es-glass-chrome`. The size is below the 12px body floor, and gray-on-glass is tight for a label that tells you what the seat count means.
- `.es-surface-glass` is white at 58% opacity. It is safe on the light page background. It is not safe if it is ever placed on a photo or on the coral hero scrim. The show hero itself does not use this class; it uses a navy gradient (`rgba(7, 26, 40, 0.84)` at the bottom) under `#f8fafc`, which is fine for the title sitting at the bottom of the hero.

**Gallery lightbox is a dialog without a trap.** `event-gallery.blade.php` sets `role="dialog"` and moves focus to Close, but Tab can leave the overlay. Close, the dialog name, and the preview `alt` are hard-coded English.

### P2

**AOS ignores reduced motion.** `app.js` `refreshAos()` loads `aos` and `aos.css` whenever `[data-aos]` exists, and `init` does not set `disable: 'prefers-reduced-motion'`. The only consumer is `participant-dashboard.blade.php` (`data-aos="fade-up"` on each registration row). AOS’s own CSS hides those rows until the animation runs.

**Other motion without a guard.**

- `app.js` `ticketPass` flips the pass on a timer with no reduced-motion check. CSS does zero `.es-pass-inner` under `prefers-reduced-motion`, so the flip transition is cut, but the state still changes.
- Alpine `x-transition` on the app mobile nav, account menu, and guest menu is not covered by the reduced-motion list in `animations.css`.
- Feedback stars use Tailwind `hover:scale-110` with no `motion-reduce:` variant.
- `check-in-list.blade.php` uses `animate-pulse`, which Tailwind does not disable for reduced motion. The shared `.es-skeleton` shimmer is disabled.

**Show tabs hide their scrollbar** (`.es-show-tabs { scrollbar-width: none }` and a webkit rule). Four tabs sit in one scrolling row. At 360px the later tabs (Gallery, Feedback) are off-screen with no affordance. Arrow keys do move the tab, which helps keyboard users who are already on the tablist.

**Browse calendar type is very small** (`0.65rem` weekday labels and the “+N” overflow). Event titles in a day cell are `0.7rem` from `sm` up; phones only get a count, which is the better mobile choice, but the weekday row stays at 10px.

**Scanner camera region** (`#qr-reader`) has no accessible name. Status text is a plain `<p>`, not a live region. The flash panel is `aria-hidden="true"`.

**Discover swipe hint** is visual (`x-text="hint()"`). The buttons underneath do expose Skip and Save, so the action is still available without the gesture.

### P3

- Home hero image is `alt=""`, which is correct because the headline is real text beside it.
- Star buttons expose `aria-pressed` as “this star or higher is selected”, which matches the fill but reads oddly one star at a time.
- Command palette dialog label reuses the input placeholder string.

---

## 4. Mobile at 360px

Inferred from the CSS. Not measured in a device frame in this pass.

### P1

**Event show dock versus the slide control.** Below `lg`, registration moves into `.es-show-dock` (`position: fixed; bottom: 0`, full width, `z-index: 30`). The primary action there is often `x-ui.slide-confirm`, a horizontal slider with a 2.85rem knob. At 360px the dock already shows a seat count and a countdown beside each other (`flex`, `gap: 0.75rem`) and then the slider. The slider’s hit target is one row of a thumb, and the visible label sits in the track. Missed drags are likely, and the only keyboard path is the knob’s arrow keys, which is undiscoverable.

**Five bottom tabs in a bar inset by 0.75rem.** `.es-tab-bar` is `position: fixed` with five equal columns, 12px labels, and an icon. Usable width is about 336px, so each tab is about 64px. “Discover” and the leaderboard label will wrap or overflow the column (`min-width: 0` is set, but the label is not truncated). The bar also covers the bottom of every page except event show. `.es-tab-pad` clears it, so content should not sit underneath, at the cost of a tall empty footer (see spacing in section 2).

### P2

**App header is crowded.** From `sm` down, the locale switcher hides, but the command pill (label plus padding, shortcut hidden), theme switch, account icon, and hamburger stay in one row with the logo (`gap-1.5`, `px-3`). The logo is `shrink` and can collapse. The command control is the piece that does not need to be in that row: the mobile menu already repeats “open command palette”.

**Home header is a different crowd.** Logo, locale (hidden under `sm`), theme, account, and hamburger. No bottom tabs, so home does not reserve `.es-tab-pad`. The hero canvas padding is `0.85rem 1rem`. Horizontal scroll is clipped globally (`overflow-x: clip` on `html, body`). The event rail and testimonial rail scroll inside themselves.

**Browse filters.** Desktop filters are `hidden` until `lg`. Phones use the sheet, which is the right pattern. The calendar grid is 7 columns of `min-h-14` with `p-1`. Titles are not shown in the cell; a count is. That fits. The month chrome uses 40px round buttons, which is a good target and a different radius from the rest of the page.

**Create / edit forms.** Single column until `sm`, so 360px stacks. File previews and the capacity dial need a check on a real phone because the dial is a custom control (`x-ui.capacity-dial`) with no 360px rule of its own.

**Gallery.** One column until 480px. Lightbox close is `right-4` (physical right, not `inset-inline-end`), so it sits on the wrong side in RTL.

**Auth.** Guest layout is a marketing panel plus a form. Password-recovery copy is long (`A Fresh Start Awaits`) and uses the display face. Worth a 360px check; the markup does not set a min width that would force scroll.

### P3

- Show hero `min-height: 18rem` plus a `clamp` title is fine at 360px. The title is capped at `18ch`.
- Pulse stats become one column under 420px (`min-[420px]:grid-cols-3`), so at 360px they stack.
- Scanner video is `max-w-md` and `w-full`, so it should fit.

---

## 5. Performance

### P1

**Event show mounts a crowd of Livewire components immediately.** `show-event.blade.php` includes the FAQ assistant, the venue floor plan, the gallery, the feedback form, and the pulse with `lazy="on-load"`, plus the registration button (not lazy) and, inside it, the rotating QR. `x-show` on the tabs does not stop Livewire from booting hidden children. A visit to any event therefore fires the parent snapshot plus several follow-up requests before the user opens Venue, Gallery, or Feedback.

**Three.js loads on that same visit when the device looks capable.** `app.js` statically imports `createVenueFloorPlan` from `venue-stage.js`. The stage dynamically imports `floor-plan.js`, which statically imports `three` and `OrbitControls`. `canRunVenueScene()` skips the hall only for reduced motion, Save-Data, under 4 GB RAM, or under 4 cores. A normal laptop that opens an event still downloads and starts a WebGL scene even if the user never opens the Venue tab, because the floor-plan component is already in the DOM.

**The show snapshot repeats the event.** `ShowEvent`, `EventFaqAssistant`, `VenueFloorPlan`, `EventAnnouncementForm`, `RegisterButton`, `LiveEventPulse`, `EventGallery`, and `FeedbackForm` each keep `public Event $event`. Livewire reloads the model by key, so the JSON is smaller than the full row, but every child still carries its own snapshot, and the parent `mount()` eager-loads `category`, `organizer`, and `media` into the first HTML.

### P2

**`motion` is prefetched on every app page.** `resources/js/motion/index.js` calls `loadMotion()` (`import('motion')`) on idle unless reduced motion is set. Reveal, stagger, tilt, magnetic, press, and view transitions all pull that chunk. Home does not import `motion/index.js`, but it does import `reveal.js` and `stagger.js`, which call `loadMotion()` if an `x-reveal` or `x-stagger` node exists.

**AOS is a second animation runtime** on the participant dashboard only, loaded from `app.js` together with `aos.css`. It overlaps the motion package already on the page.

**Browse re-renders on each filter change.** `search`, `venue` (300ms debounce), `category_id`, dates, and `sort` are `wire:model.live`. The mobile sheet duplicates those bindings. Each change re-renders the grid or the month, and `loadMore()` grows `limit` so the HTML keeps every card. Cover images use `coverImageUrl()` at the full file. Sample covers in `storage/app/public/covers/` are about 37–51 KB each, with no `srcset`. A grid of twelve is on the order of half a megabyte of images. `event-cover` does set `loading="lazy"`, `decoding="async"`, and a `sizes` hint. The show hero sets `eager` and `fetchpriority="high"`.

**Command palette lives in the layout and searches on the server.** `wire:model.live.debounce.250ms="query"` on every eventsphere page. Opening it and typing is a round trip per pause. The empty state still renders the recent list from Alpine, which is cheap.

**Hero and auth photos have no responsive variant.** `hero-night.jpg` is 198 KB (1024px wide) as a full-bleed `<img>` with no `srcset`. `public/images/auth/dusk.jpg` is 160 KB. The logo PNG is 132 KB.

**Fonts block first paint.** Both `welcome.blade.php` and `layouts/eventsphere.blade.php` load DM Sans and Fraunces from Google with a render-blocking stylesheet. The two pages request different weight sets, so a user who goes from home to events downloads a second cut. `locale-font` can add Noto on top for RTL.

**Participant dashboard HTML grows with history.** `render()` loads every non-cancelled registration with `event.category`, `event.media`, attendance, and certificate. That is view data, not all of it sits in the public snapshot (`public User $user` only), but the first response and each `claim` / `dismissBadge` morph still ship the list. Rows are also marked `data-aos`, so AOS walks them on every morph (`refreshHard` in `app.js`).

**File uploads.** Create and edit use `WithFileUploads` for a cover and a gallery array. Livewire sends those files on the next request; the preview uses a temporary URL. Multiple gallery images on a phone connection will stall the wizard. The “Uploading…” line is text only.

### P3

- `html5-qrcode` is dynamic (`window.loadHtml5Qrcode` in `app.js`). It should not be in the initial graph. Confirm the built chunk if the scanner feels heavy.
- Confetti in `app.js` is an 80-sprite canvas, skipped when reduced motion is on, and only runs on `quest-completed`.
- `design-lab.css` and unused home rules ride along in `app.css` (see section 2).
- Liquid glass is capped at three nodes and bails on Firefox, reduced motion, and low-end devices (`liquid-glass.js`). That path is in good shape.
- Gallery thumbs prefer the `thumb` conversion when it exists. Browse and show covers do not.

---

## Suggested fix order

1. Associate create, edit, feedback, and scanner labels with their inputs. Raise the dock kicker above 12px and put rank-1 leaderboard text on a solid surface.
2. Stop booting venue, gallery, feedback, and pulse until their tab is selected, and keep Three.js behind that same gate.
3. Point the remaining hard-coded sentences at `app/Constants` and `__()`, including the discover hint in `gestures.js`.
4. Collapse radius and button usage onto `--es-radius-*` and `.es-btn`, and drop the extra bottom padding where `.es-tab-pad` already clears the tab bar.
5. Give AOS a reduced-motion disable, or remove it from the participant list and use the existing reveal directive.
