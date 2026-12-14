# APXTRACT

Uganda's minerals platform: a mineral atlas with live prices, a moderated marketplace, an expert network, and booked services.

Planning documents are in [`docs/`](docs/00-README.md). Read [`docs/04-technology-stack.md`](docs/04-technology-stack.md) before changing architecture. Clickable prototypes are in `docs/prototypes/`.

## Stack

Laravel 13 · Livewire 4 · Blade · Alpine.js · Tailwind CSS v4 · **APX UI** (our own components) · MySQL 8 · Redis · Meilisearch · Horizon · Pest.

Public pages are server-rendered for search engines. There is no SPA and no JSON API.

## Local setup

Requirements: PHP 8.3+ (with `pdo_mysql`, `redis`, `intl`, `gd`), Composer, Node 20+, MySQL 8, Redis, Meilisearch.

1. Create the database (once):

   ```sh
   sudo mysql -e "CREATE DATABASE apx_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     CREATE USER 'apxtract'@'localhost' IDENTIFIED BY '<password from .env>';
     GRANT ALL ON apx_db.* TO 'apxtract'@'localhost';"
   ```

2. Install, migrate, seed and build:

   ```sh
   composer setup
   ```

3. Start Meilisearch with the key from `.env` (`MEILISEARCH_KEY`):

   ```sh
   meilisearch --master-key="$MEILISEARCH_KEY" --db-path storage/meilisearch
   ```

4. Run the app (web server, queue and Vite together):

   ```sh
   composer dev
   ```

Open http://localhost:8000.

### Local accounts (seeded only when `APP_ENV=local`)

| Email | Password | Role |
|---|---|---|
| super@apxtract.test | password | Super admin: everything, including roles and admins |
| admin@apxtract.test | password | Admin: users, invitations, audit log, `/horizon` |
| staff@apxtract.test | password | Staff moderator: consultations and role requests |
| client@apxtract.test | password | Client: own requests, request a role |
| lister@apxtract.test | password | Lister: six demo listings (live, in review, draft) |

Mail goes to `storage/logs/laravel.log` locally (`MAIL_MAILER=log`). Open the verification link from there.

To create the first super admin on a server: `php artisan apx:make-admin you@example.com --super` (keep at least two). Everyone else joins by invitation from `/dashboard/invitations`.

## Useful URLs

| URL | What |
|---|---|
| `/` | Home |
| `/styleguide` | APX UI reference: every component and variant. Staff-only in production. |
| `/login`, `/register` | Auth (Fortify, APX UI screens) |
| `/dashboard` | One dashboard for everyone; the menu follows permissions (D-11) |
| `/account` | Profile, password, sign-in methods, your data (signed in, verified) |
| `/horizon` | Queue dashboard (Admin) |
| `/up` | Health check |

## Where things go

| Path | Contents |
|---|---|
| `resources/views/components/ui/` | APX UI base components: `<x-ui.button>`, `<x-ui.field>`, `<x-ui.input>` … |
| `resources/views/components/apx/` | Domain components built from APX UI: `<x-apx.section>`, `<x-apx.page-header>` … |
| `resources/views/layouts/app.blade.php` | Page layout with SEO tags (`title`, `description`, `canonical`, `noindex` props) |
| `resources/views/pages/` | Server-rendered Blade pages |
| `app/Livewire/` + `resources/views/livewire/` | Livewire components (class-based) |
| `resources/css/app.css` | Tailwind v4 entry and design tokens (`@theme`) |
| `app/Enums/Role.php`, `Permission.php` | FRD roles and staff permissions; seeded by `RolesAndPermissionsSeeder` |

Rules: components use semantic tokens (`bg-primary`, `text-muted-foreground`), never raw hex (a test enforces this). Every Livewire action re-authorizes. In Livewire 4 use `wire:model.live.blur` for validate-on-blur; plain `.blur` no longer sends a request.

## Checks

```sh
composer test    # Pest: features, Livewire, components, architecture
composer lint    # Pint (fix)
composer check   # Pint --test + tests (what CI runs)
npm run build
```
