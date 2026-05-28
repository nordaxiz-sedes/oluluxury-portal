# OLH Portal — Theme & Design System

The admin UI design system the portal MUST follow. Derived from the public-site
brand (gold accent, dark statement surfaces, refined typography) but adapted for
an information-dense admin surface where legibility and density beat drama.

Any new view, partial, or component must consume the tokens and class patterns
defined here. No inline styles unless explicitly permitted. No new color values.

---

## 1. Tokens

### 1.1 Colors

| Token | Value | Use |
|---|---|---|
| `--c-ink` | `#0A0A0A` | Body text, headings on light surfaces |
| `--c-ink-2` | `#3A3A3A` | Secondary text |
| `--c-muted` | `#7A7A7A` | Metadata, captions |
| `--c-line` | `#E5E5E5` | Borders, dividers |
| `--c-line-2` | `#F0F0F0` | Subtle dividers, table stripes |
| `--c-surface` | `#FFFFFF` | Cards, modals |
| `--c-surface-2` | `#F5F5F7` | Page background |
| `--c-surface-3` | `#FAFAFA` | Input fields, table headers |
| `--c-primary` | `#C6A86B` | Primary CTA, key accents (brand gold) |
| `--c-primary-ink` | `#1A1A1A` | Text on `--c-primary` |
| `--c-primary-soft` | `#F4ECD9` | Selected nav row, focus tint |
| `--c-dark` | `#0F0F12` | Sidebar background |
| `--c-dark-2` | `#1A1A1F` | Sidebar hover |
| `--c-dark-ink` | `#E9E6DC` | Sidebar text |
| `--c-dark-muted` | `#8C8678` | Sidebar inactive text |
| `--c-success` | `#1E7A4B` | Confirm flash, success badges |
| `--c-success-soft` | `#E6F4EC` | Success flash background |
| `--c-danger` | `#B3261E` | Error flash, destructive buttons |
| `--c-danger-soft` | `#FBEAE9` | Error flash background |
| `--c-info` | `#264B7A` | Info flash |
| `--c-info-soft` | `#E7EEF7` | Info flash background |
| `--c-warning` | `#8A5A00` | Warning text |
| `--c-warning-soft` | `#FBF3E2` | Warning flash background |

Contrast: every text-on-surface combination must meet WCAG AA (4.5:1 for body,
3:1 for ≥18px / bold). Verify with a contrast checker when introducing pairs.

### 1.2 Typography

| Token | Value |
|---|---|
| `--ff-serif` | `'Cormorant Garamond', 'Times New Roman', serif` |
| `--ff-sans`  | `-apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif` |
| `--fs-12` | `0.75rem` |
| `--fs-14` | `0.875rem` |
| `--fs-16` | `1rem` |
| `--fs-18` | `1.125rem` |
| `--fs-20` | `1.25rem` |
| `--fs-24` | `1.5rem` |
| `--fs-30` | `1.875rem` |
| `--lh-tight` | `1.2` |
| `--lh-normal` | `1.5` |
| `--lh-loose` | `1.7` |

Headings (`h1` page title, `h2` card title) use `--ff-serif`. Body UI uses
`--ff-sans`. No third font.

### 1.3 Spacing

4-pt scale: `--s-4`, `--s-8`, `--s-12`, `--s-16`, `--s-24`, `--s-32`, `--s-48`, `--s-64`.

### 1.4 Radius & elevation

| Token | Value |
|---|---|
| `--r-sm` | `4px` |
| `--r-md` | `8px` |
| `--r-lg` | `12px` |
| `--shadow-1` | `0 1px 2px rgba(15,15,18,.06), 0 1px 1px rgba(15,15,18,.04)` |
| `--shadow-2` | `0 6px 24px rgba(15,15,18,.08), 0 2px 6px rgba(15,15,18,.04)` |

### 1.5 Motion

| Token | Value |
|---|---|
| `--t-fast` | `120ms ease` |
| `--t-base` | `180ms ease` |
| `--t-slow` | `260ms ease` |

Reserve animation for state transitions only. No decorative motion.

---

## 2. Layout

- Persistent left sidebar: `240px` wide, full height, dark surface (`--c-dark`).
- Top bar: `56px` tall, white, just shows page title.
- Content area: max width `1200px`, padding `--s-32`, on `--c-surface-2`.
- Cards: white, `--r-md`, `--shadow-1`, padding `--s-24`.
- Collapse: at viewport `<900px` the sidebar becomes a drawer triggered by a hamburger button (Phase 1.5; not in initial build).

---

## 3. Components

### 3.1 Buttons

Class pattern: `btn btn-{variant} btn-{size?}`.

Variants:
- `btn-primary`  — `--c-primary` background, `--c-primary-ink` text, used for the main action of a form/dialog. Max one per screen region.
- `btn-secondary` — white background, `--c-line` border, `--c-ink` text. Default action style.
- `btn-ghost` — transparent, `--c-ink-2` text, hover `--c-line-2` background. Toolbar / sidebar actions.
- `btn-danger` — `--c-danger` background, white text. Destructive only; always paired with a confirm modal.

Sizes: `btn-sm` (28px h), default (36px h), `btn-lg` (44px h, only on auth screens).

Every button has a visible focus ring: `0 0 0 3px var(--c-primary-soft)`.

### 3.2 Inputs

Class: `input`. Height 36px. Border `--c-line`. Radius `--r-sm`. Background `--c-surface-3`. Focus: border `--c-primary`, ring `--c-primary-soft`.
Error state: `input.is-error` — border `--c-danger`.
Label class: `label`. Required indicator: append `<span class="req">*</span>`.
Help text: `.field-help`. Error text: `.field-error`.

Group: `.field` (wraps label, input, help/error). Vertical stack `--s-8` gap.

### 3.3 Cards

`.card` (24px padding, white, shadow-1, radius md). Optional `.card-title` (h2, serif, --fs-20, mb 16).

### 3.4 Tables

`.table` — full width, header row `--c-surface-3`, dividers `--c-line-2`, cell padding `--s-12 --s-16`. Row hover `--c-surface-3`.

### 3.5 Flash banners

`.flash.flash-{type}` — types: `success`, `error`, `info`, `warning`. Padding `--s-16 --s-20`, radius `--r-sm`, inline icon + message.

### 3.6 Sidebar

- `.sidebar-brand` top, `--s-24` padding, brand mark on `--c-primary` square + "Portal" wordmark.
- `.nav-item` — full-width row, `--s-12 --s-16` padding, hover background `--c-dark-2`, active background `--c-primary`, active text `--c-primary-ink`.
- `.user-chip` bottom, avatar circle 32px (`--c-primary` background), name + role.

### 3.7 Modal

`.modal` overlay `rgba(15,15,18,.55)`, panel `--c-surface`, radius `--r-lg`, max-width 560px, `--s-24` padding. Header / body / footer slots. Focus trapped (Phase 2 of this build).

### 3.8 Drag handle

`.drag-handle` — six-dot grip glyph, cursor `grab`, color `--c-muted`, hover `--c-ink-2`. Sits left of the item title.

### 3.9 Media tile

`.media-tile` — square thumbnail, radius `--r-sm`, `--c-line` border, hover lifts to `--shadow-2`. Selected: 2px `--c-primary` border.

### 3.10 Empty state

`.empty-state` — centered, --c-muted text, optional small CTA. Used when a list is empty.

---

## 4. Accessibility rules

1. Every interactive element has a visible focus ring (`outline` removed only when replaced with a custom ring).
2. Reorder controls must be operable by keyboard. Provide "Move up / Move down" buttons in addition to any drag handle.
3. Form fields are always paired with a `<label>` (no placeholder-only labels).
4. Error text is rendered next to the field AND announced via `aria-live="polite"` on the flash region.
5. Color is never the sole carrier of meaning — pair with icon or text.
6. Modals: `role="dialog"`, `aria-modal="true"`, focus trapped, Esc closes.

---

## 5. Don'ts

- No inline `style="..."` except for setting an image's `background-image: url(...)` to a server-known media URL.
- No imported third-party CSS frameworks. No CDN fonts (host locally if a custom font is added later).
- No new color outside the tokens above. If a new use case appears, extend the token table here first.
- No emoji as icons in production UI. Use a small inline SVG sprite if/when icons are added.
- No multi-line decorative animations.
