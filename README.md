# OLH Portal

Self-hosted CMS for **Olu Luxury Holdings** — drives the dynamic content on
[olhmobilityservices.com](https://olhmobilityservices.com) (home, services,
fleet, and the contact phone/address).

Vanilla **PHP 8.x + MariaDB / MySQL**. No framework, no Composer dependencies,
no external CDNs. Designed to drop into XAMPP locally and into shared cPanel
hosting for production.

---

## Features

- **Page-based editor** — every public page (`home`, `services`, `fleet`,
  `contact`) lists its blocks in document order; click to edit.
- **Block registry** with 17 typed block kinds (hero slider, service tabs,
  fleet card galleries, FAQ, accordion, rotating-text banner, …).
- **Drag-and-drop media library** with SHA-256 dedup, optional WebP
  conversion (when GD is available — see "Optional dependencies" below),
  thumbnail generation, and a shared picker modal.
- **Inline WYSIWYG** for body fields (bold / italic / link / Ctrl+B/I/K),
  sanitized server-side to an allowlist.
- **Global settings** (brand phone, email, social links, footer copy)
  surfaced to every page.
- **Owner / editor roles**, login throttling, password show/hide, CSRF on
  every form, session timeouts, full audit log with filters.
- **Path-portable** — works equally well at
  `http://localhost/olhm/oluluxury/portal/` (XAMPP) or
  `https://portal.olhmobilityservices.com/` (cPanel subdomain).

---

## Repository layout

```
.
├── bootstrap.php              ← env loader, autoloader, session/CSRF/CSP setup
├── index.php                  ← front controller + route table
├── .htaccess                  ← front-controller rewrite + deny rules
├── .env.example               ← config template (copy to `.env`)
│
├── bin/
│   ├── bootstrap-owner.php    ← create first owner; writes CRED.md
│   └── genkey.php             ← generate APP_KEY (32-byte hex)
│
├── db/
│   ├── schema.sql             ← runnable DDL — 9 tables
│   └── seed.php               ← optional content seeder (for the OLH site)
│
├── src/                       ← Auth, Audit, Csrf, Db, Media, Router,
│   ├── BlockRegistry.php      ←   Validator, BlockRegistry +
│   ├── Controllers/           ←   one Controller per area +
│   └── Repository/            ←   thin repositories per table
│
├── views/                     ← server-rendered PHP templates
│   ├── layouts/  partials/  auth/  dashboard/  pages/
│   └── blocks/  media/  settings/  users/  audit/
│
├── public/                    ← web-accessible static assets
│   ├── css/portal.css         ← admin UI styles (THEME.md tokens)
│   └── js/portal.js           ← drag-drop, picker, reorder, WYSIWYG, etc.
│
├── storage/                   ← NOT web-accessible (denied by .htaccess)
│   ├── uploads/  thumbs/      ← media binaries
│   └── logs/                  ← error.log, seed.log, audit
│
├── CLAUDE.md                  ← dev rules / non-negotiables
├── THEME.md                   ← admin UI design tokens
└── README.md                  ← you are here
```

---

## Local development (XAMPP, Windows)

> No global XAMPP / `php.ini` changes are needed. The portal works against
> the default extensions XAMPP ships enabled (`pdo_mysql`, `fileinfo`,
> `mbstring`). GD is optional — if present you get WebP conversion +
> thumbnails; if not, originals are stored as-is.

### 1. Drop the repo into XAMPP

```powershell
cd C:\xampp\htdocs
git clone https://github.com/nordaxiz-sedes/oluluxury-portal.git portal
# OR drop the folder into an existing project at any depth
```

Both layouts work:
- `C:\xampp\htdocs\portal\` → `http://localhost/portal/`
- `C:\xampp\htdocs\olhm\oluluxury\portal\` → `http://localhost/olhm/oluluxury/portal/`

### 2. Create the database

In phpMyAdmin or via CLI:

```sql
CREATE DATABASE olh_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

On a default XAMPP install you can use the `root` user with no password.

### 3. Configure `.env`

```powershell
cd C:\xampp\htdocs\…\portal
Copy-Item .env.example .env

# Generate an APP_KEY and paste the output into .env
C:\xampp\php\php.exe bin\genkey.php
```

Edit `.env` and set at minimum:

```ini
APP_URL=http://localhost/path/to/portal       # whatever URL you use to reach the portal
APP_KEY=<paste-from-genkey>
DB_USER=root
DB_PASS=
BOOTSTRAP_OWNER_EMAIL=you@example.com
BOOTSTRAP_OWNER_NAME=Your Name
# Leave BOOTSTRAP_OWNER_PASSWORD blank to auto-generate a strong one
```

### 4. Load schema + create the first owner

```powershell
C:\xampp\mysql\bin\mysql.exe -u root olh_portal < db\schema.sql
C:\xampp\php\php.exe bin\bootstrap-owner.php
```

The owner credentials are written to `CRED.md` (gitignored, chmod 600).
Open it, sign in, then **rotate the password** (Users → Edit) and **delete
CRED.md**.

### 5. Browse

`http://localhost/olhm/oluluxury/portal/` (or whatever your `APP_URL` is).

---

## Production deployment — cPanel + subdomain

This guide walks you through deploying the portal at
`https://portal.olhmobilityservices.com/`. The same steps work for any
subdomain on cPanel or similar shared hosts.

### Prerequisites

- cPanel account with PHP 8.x available (most modern hosts default to 8.1+).
- MySQL / MariaDB.
- Subdomain DNS already pointed at your cPanel server (if the parent
  domain is hosted there, cPanel will set up DNS automatically when you
  create the subdomain).

### Step 1 — Create the subdomain

In cPanel:

1. **Domains → Subdomains** (or **Domains → Create A New Domain** on newer
   cPanels).
2. Subdomain: `portal`
3. Domain: `olhmobilityservices.com`
4. Document Root: leave the suggested default, e.g.
   `public_html/portal.olhmobilityservices.com/` or
   `public_html/portal/` — **note the exact path**, you'll upload there.
5. Click *Create*.

cPanel will create the folder and a DNS A/CNAME record. Allow a few minutes
for DNS to propagate if it isn't instant.

### Step 2 — Enable HTTPS for the subdomain

1. **Security → SSL/TLS Status**.
2. Find `portal.olhmobilityservices.com` in the list.
3. Click **Run AutoSSL** (or *Install* if a Let's Encrypt cert is offered).
4. After issuance: **Domains → Subdomains**, click **Manage** next to
   `portal.…`, enable **Force HTTPS Redirect**.

### Step 3 — Create the MySQL database

In cPanel:

1. **Databases → MySQL Databases**.
2. **Create New Database:** `youracct_olhportal` → *Create*.
3. **MySQL Users → Add New User:**
   - Username: `youracct_olhport`
   - Password: generate a strong one and save it
   - Click *Create User*.
4. **Add User To Database:** select the user and the database, click *Add*.
5. Privileges: tick **All Privileges** → *Make Changes*.

(cPanel prefixes everything with `youracct_` automatically.)

### Step 4 — Upload the portal files

Pick one of these:

#### Option A — cPanel Git Version Control (recommended)

1. **Files → Git Version Control → Create**.
2. **Clone URL:** `https://github.com/nordaxiz-sedes/oluluxury-portal.git`
3. **Repository Path:** the document root of the subdomain
   (e.g. `/home/youracct/public_html/portal.olhmobilityservices.com`).
4. Click *Create*. cPanel clones the repo into the subdomain root.

To deploy updates later: open the same Git Version Control entry and click
*Pull or Deploy*.

#### Option B — File Manager / SFTP

1. Download or `git archive` the repo locally.
2. Upload all files into the subdomain document root via cPanel File
   Manager or SFTP. Make sure hidden files (`.htaccess`, `.gitignore`) come
   along.

### Step 5 — Configure `.env` on the server

In cPanel **File Manager**, in the subdomain root:

1. Copy `.env.example` to `.env`.
2. Edit `.env`:

```ini
APP_NAME="OLH Portal"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://portal.olhmobilityservices.com
APP_KEY=                                          # generate via Terminal: php bin/genkey.php

DB_HOST=localhost
DB_PORT=3306
DB_NAME=youracct_olhportal
DB_USER=youracct_olhport
DB_PASS=the-password-you-saved-in-step-3
DB_CHARSET=utf8mb4

SESSION_NAME=olh_portal_sess
SESSION_IDLE_MINUTES=60
SESSION_ABSOLUTE_HOURS=12

LOGIN_MAX_PER_EMAIL=5
LOGIN_MAX_PER_IP=20
LOGIN_WINDOW_MINUTES=15

UPLOAD_MAX_BYTES=8388608
UPLOAD_ALLOWED_MIME="image/jpeg,image/png,image/webp,image/avif"

BOOTSTRAP_OWNER_EMAIL=admin@olhmobilityservices.com
BOOTSTRAP_OWNER_NAME=Site Admin
BOOTSTRAP_OWNER_PASSWORD=                         # leave blank — one is generated
```

### Step 6 — Load the database schema

In cPanel:

1. **Databases → phpMyAdmin**.
2. Select `youracct_olhportal` on the left.
3. **Import** tab → choose `db/schema.sql` from your local copy of the
   repo (or upload via File Manager and import from the server) → *Go*.

You should see 9 tables created (`users`, `pages`, `blocks`, `block_items`,
`media`, `settings`, `audit_log`, `revisions`, `login_attempts`).

### Step 7 — Generate APP_KEY and create the first owner

You'll need either **cPanel Terminal** (under *Advanced → Terminal*) or
**SSH** access.

```bash
cd ~/public_html/portal.olhmobilityservices.com    # or wherever the subdomain root is

# Generate APP_KEY — copy the 64-char hex into .env's APP_KEY=
php bin/genkey.php

# After saving .env, create the first owner
php bin/bootstrap-owner.php
```

**No terminal access?** Two alternatives:

- **Web-based one-shot**: temporarily upload a file `setup.php` to the
  subdomain root with the contents:

  ```php
  <?php require __DIR__ . '/bootstrap.php';
        require __DIR__ . '/bin/bootstrap-owner.php';
  ```

  Visit `https://portal.olhmobilityservices.com/setup.php` once, save the
  credentials shown in `CRED.md`, then **delete `setup.php` immediately**.

- **Cron Jobs**: cPanel → *Advanced → Cron Jobs* → add a one-time job
  `php /home/youracct/public_html/portal.…/bin/bootstrap-owner.php` and
  delete it after running.

### Step 8 — Set permissions

The portal writes to `storage/` (uploads, thumbnails, logs). cPanel's
default permissions usually work, but if you see "could not create
directory" errors:

```bash
chmod -R 775 storage/
chmod -R 775 images/cms/                            # if the parent site shares an /images/cms/ mirror
```

(On most cPanel hosts the PHP process runs as your user, so files are
already writable — only relax further if you hit errors.)

### Step 9 — Test

1. Visit `https://portal.olhmobilityservices.com/login`.
2. Sign in with the credentials from `CRED.md`.
3. Rotate the password (Users → click your row → Edit → Reset password).
4. **Delete `CRED.md`** via File Manager.
5. (Optional, if you're using this portal to drive a public site that
   lives in the parent account) follow the public-site integration notes
   in the parent project's `LESSONS_LEARNED.md`.

### Step 10 — Lock it down

- Make sure `.env` is **not** publicly readable. The portal's `.htaccess`
  denies `.env` by extension; double-check by visiting
  `https://portal.olhmobilityservices.com/.env` — you should get a 403.
- Confirm `https://portal.olhmobilityservices.com/storage/logs/error.log`
  returns 404 (storage/ is denied).
- Confirm `Force HTTPS` is on (Step 2).
- Consider enabling **Hotlink Protection** in cPanel for the subdomain.

---

## Configuration reference (`.env`)

| Key | Default | Notes |
|---|---|---|
| `APP_NAME` | `"OLH Portal"` | Page title prefix. |
| `APP_ENV` | `local` | `production` in prod. |
| `APP_DEBUG` | `true` | **MUST be `false` in production.** Exposes stack traces otherwise. |
| `APP_URL` | — | Full URL the portal is reachable at. Drives cookie path and all generated links. |
| `APP_KEY` | — | 32-byte hex. Generate with `php bin/genkey.php`. |
| `DB_HOST` | `127.0.0.1` | `localhost` on cPanel. |
| `DB_PORT` | `3306` | |
| `DB_NAME` | `olh_portal` | cPanel adds `youracct_` prefix. |
| `DB_USER` | `olh_portal` | cPanel adds `youracct_` prefix. |
| `DB_PASS` | — | |
| `SESSION_IDLE_MINUTES` | `60` | Auto-logout after idle. |
| `SESSION_ABSOLUTE_HOURS` | `12` | Max session lifetime. |
| `LOGIN_MAX_PER_EMAIL` | `5` | Failed attempts before lockout per email. |
| `LOGIN_MAX_PER_IP` | `20` | Failed attempts before lockout per IP. |
| `LOGIN_WINDOW_MINUTES` | `15` | Lockout window. |
| `UPLOAD_MAX_BYTES` | `8388608` | 8 MB. |
| `UPLOAD_ALLOWED_MIME` | `image/jpeg,image/png,image/webp,image/avif` | Allowlist. |
| `BOOTSTRAP_OWNER_*` | — | Only used by `bin/bootstrap-owner.php`. Clear after first run. |

---

## Optional dependencies

| Extension | Required? | Used for |
|---|---|---|
| `pdo_mysql` | Yes | Database. On by default in XAMPP / cPanel. |
| `fileinfo`  | Yes | Server-side MIME detection of uploads. On by default. |
| `mbstring`  | Yes | UTF-8 string handling. On by default. |
| `gd` (with WebP) | **No** | WebP conversion + thumbnail generation. If absent, originals are stored as-is and the library shows full-size images as thumbnails — the portal still works fully. |

---

## Path portability

The portal derives its URL base from `APP_URL` at runtime, so the same
codebase works under:

- `http://localhost/olhm/oluluxury/portal/` (XAMPP subdirectory)
- `https://portal.olhmobilityservices.com/` (cPanel subdomain root)

The `.htaccess` has no `RewriteBase` and uses no hardcoded paths, so
Apache picks up the directory automatically.

---

## Security posture

- Session cookies: `HttpOnly`, `SameSite=Strict`, `Secure` when HTTPS is
  detected.
- Passwords: `password_hash(..., PASSWORD_BCRYPT, ['cost' => 12])`.
- CSRF: per-session token verified on every non-GET request.
- Inputs validated and escaped on output via `e()`; rich-text fields
  sanitized to an allowlist (`<p>`, `<br>`, `<strong>`, `<em>`,
  `<a href>` with scheme validation).
- File uploads MIME-checked via `finfo`, stored under random filenames
  derived from content hash.
- CSP: `default-src 'self'; script-src 'self'; …` — no third-party
  scripts.
- Login throttling per email + per IP.
- Full audit log of every state-changing action.

---

## License

Proprietary — internal Olu Luxury Holdings tool. All rights reserved.
