# OLH Portal — Development Rules for Claude

This file applies to **all work under `portal/`**. Future Claude sessions
working in this directory MUST read it before editing anything here.

## 0. Scope & isolation

The portal is an isolated CMS. Two boundaries to respect:

1. **Project isolation from the host environment.** Whether the host is
   XAMPP locally or a shared cPanel server, treat the global config as
   immutable: never instruct the user to edit `php.ini`, `httpd.conf`,
   `my.cnf`, or any other system-wide setting. Other projects on the
   same host depend on the defaults. The portal must work against a
   default install:
   - Required extensions (`pdo_mysql`, `fileinfo`, `mbstring`) are on by
     default in every XAMPP and cPanel build — don't ask the user to
     enable them.
   - GD is **optional**. When present, uploads are converted to WebP and
     thumbnails are generated. When absent, `Media::ingest()` stores
     originals as-is and `stream()` falls back to serving them; the
     portal still works.
   - If you ever feel the urge to write "edit your php.ini" — STOP. Find
     a graceful degradation, ship without the feature, or tell the user
     the feature is unavailable in their environment.

2. **Public-site isolation.** Anything outside this repository is out of
   scope by default. If the portal is consumed by a public site living
   in a sibling folder, the integration layer lives there, not here.
   The portal's only allowed write paths are its own `storage/` tree
   and (when configured) a public media mirror at `../images/cms/`.

## 1. Style

- PHP 8.x. Every PHP file starts with `<?php` then `declare(strict_types=1);`.
- Single-quoted strings unless interpolating.
- Class names: `PascalCase`. Methods: `camelCase`. Constants: `UPPER_SNAKE`.
- Namespaces: `Olh\Portal\…` mirrors the folder structure under `src/`.
- One class per file. Filename matches the class name.
- Type-hint everything. Return types declared. `void` is a return type — use it.
- Imports at the top via `use`. No fully-qualified class names inside method bodies.
- Indent: 4 spaces. No tabs. Trailing newline at EOF.

## 2. Security — non-negotiable

These are mandatory on every code path. PRs that violate them must be rejected.

1. **All SQL goes through PDO prepared statements.** Never concatenate user
   input into SQL. Use `Db::run($sql, [...])`.
2. **All output is escaped.** Use `e($value)` in every template. Never write
   `<?= $var ?>` without `e()`. The only exception is HTML produced by the
   block renderer that has already been passed through the rich-text sanitizer.
3. **CSRF on every non-GET request.** Call `Csrf::check()` first thing in any
   `POST`/`PUT`/`DELETE` handler. Forms include `Csrf::field()`.
4. **Auth on every controller action that isn't public.** Call
   `Auth::requireUser()` (or `Auth::requireRole('owner')`) before doing anything.
5. **Write to `audit_log` on every state-changing action.** Call
   `Audit::log($action, $entity, $entityId, $payloadDiff)` after the write.
6. **Validate every input.** Use `Validator`. Never trust `$_POST` directly.
7. **File uploads:** re-validate MIME server-side via `finfo`, derive the
   extension from the MIME (not from the filename), store under a random
   filename. Reject anything outside the allowlist in `.env`.
8. **No third-party CDN in admin views.** All assets live under
   `portal/public/`. The CSP enforces this.

## 3. Database

- Schema changes go in `db/migrations/NNN_description.sql`, numbered sequentially.
- Block content lives in `blocks.content` (JSON) and `block_items.data` (JSON).
  Each block type's schema is defined in `BlockRegistry`. Adding a new field
  means updating the registry AND the seeder if it has a seeded default.
- Foreign keys are declared. ON DELETE behavior is explicit (CASCADE or SET NULL).
- The portal DB user must NOT have `DROP` or cross-schema privileges.

## 4. Views & THEME compliance

- Every view template uses the tokens and component classes in `THEME.md`.
- No inline `style="..."` except `background-image: url(...)` with a server-known URL.
- No new color values. If a new use case appears, add the token to `THEME.md`
  first, then to `portal/public/css/portal.css`, then use it.
- Use the existing partials in `views/partials/` rather than copying markup.

## 5. Workflow

- Use TodoWrite for any task with >2 steps.
- Touch the minimum number of files. Don't refactor surrounding code unless
  the task requires it.
- Don't introduce a new dependency. The portal is intentionally
  framework-free; adding Composer / Laravel / etc. needs explicit owner sign-off.
- Don't create README files / docs proactively. The plan and this file are
  the only docs.
- Don't add comments that explain WHAT the code does. Reserve comments for
  WHY when it's non-obvious.

## 6. Phase 2 boundary (now active)

Phase 2 is live. The public site renders content from this CMS via the
[public_render/](../public_render/) library.

- The portal **does** write to `../images/cms/<hash>.webp` (the public
  media mirror) — this is by design. `src/Media.php` handles it.
- The portal **does not** write to public-site HTML markup. Editing
  `index.html` / `services.html` / `fleet.html` / `contact.html` to
  change layout or chrome is a separate (manual) task, not something the
  CMS or its controllers do.
- Block content sanitized by `BlockRegistry::sanitizeRichText()` is
  trusted at render time. Anything that writes to `blocks.content` or
  `block_items.data` outside the normal save path (CLI scripts,
  migrations, seeders) **must** run input through the same sanitizer.
- New block types: add to `BlockRegistry::types()`, add a `render<Type>()`
  method to `public_render/Renderer.php`, add an entry to
  `BlockRegistry::pageLayout()` for the page that uses it, and write a
  seeder fixture if the public site needs that block from day one.

## 7. Permissions for Claude

`.claude/settings.local.json` (project-scoped) is set to allow Claude to:
- read, write, edit any file under `portal/`
- run `php`, `composer` (if ever added), `mysql`, `mysqldump`, `git` commands
- read the implementation plan and public-site HTML for context (no writes)

If a tool prompts for permission outside `portal/`, decline and ask the user
before proceeding — Phase 1 must not touch public-site files.

## 8. UX requirements for every form

These are checked at code-review time and on every PR that touches a view:

- **Every text/textarea/select input has a `placeholder`.** The field
  partial (`views/partials/field.php`) auto-derives one from the label if
  none is set; don't override that with an empty string.
- **Every `<input type="password">` is inside `.password-field` with a
  `.password-toggle` button.** The toggle is wired by `portal.js` and
  flips type between `password` and `text`. No exceptions.
- **Body-style content fields use the `rich_text` type**, not `textarea`.
  This gives the editor the inline toolbar (bold / italic / link) +
  server-side sanitization.
- **Gallery fields are `media_collection` with `data-direct-upload="1"`.**
  Drag-drop straight onto the field works in addition to the picker.

## 9. Audit log

`audit_log` records every state-changing action. Browse it at `/audit`
(filters: action, entity, user). Anything that writes to the DB MUST call
`Audit::log($action, $entity, $entityId, $payload)` — including CLI
scripts (the seeder does, the bootstrap-owner does).

## 10. Definition of done (for any portal task)

A task is **not** done until:
- Auth, CSRF, input validation, output escaping, and audit log are all in place
  on every code path that needs them.
- `php -l` passes on every changed file.
- The change works end-to-end in a browser (login → action → expected DB state).
- THEME.md is honored (no ad-hoc styles).
- No new warnings are written to `storage/logs/error.log` during the test.
- Every form input has a placeholder; every password input has the toggle.
