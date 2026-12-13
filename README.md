# APXTRACT

Uganda's minerals platform: a mineral atlas with live prices, a moderated marketplace, an expert network, and booked services.

Planning documents are in [`docs/`](docs/00-README.md). Read [`docs/04-technology-stack.md`](docs/04-technology-stack.md) before changing architecture. Clickable prototypes are in `docs/prototypes/`.

## Stack

Laravel 13 · Livewire 4 · Blade · Alpine.js · Tailwind CSS v4 · **APX UI** (our own components) · MySQL 8 · Redis · Meilisearch · Filament 5 (staff panel) · Horizon · Pest.

Public pages are server-rendered for search engines. There is no SPA and no JSON API.

## Local setup

Requirements: PHP 8.3+ (with `pdo_mysql`, `redis`, `intl`, `gd`), Composer, Node 20+, MySQL 8, Redis, Meilisearch.

1. Create the database (once):

   ```sh
   sudo mysql -e "CREATE DATABASE apxtract CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     CREATE USER 'apxtract'@'localhost' IDENTIFIED BY '<password from .env>';
     GRANT ALL ON apxtract.* TO 'apxtract'@'localhost';"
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
| admin@apxtract.test | password | Admin: `/admin` (Filament) and `/horizon` |
| client@apxtract.test | password | Client |

Mail goes to `storage/logs/laravel.log` locally (`MAIL_MAILER=log`). Open the verification link from there.

To create an admin on a server: `php artisan apx:make-admin you@example.com`.

## Useful URLs

| URL | What |
|---|---|
| `/` | Home |
| `/styleguide` | APX UI reference: every component and variant. Staff-only in production. |
| `/login`, `/register` | Auth (Fortify, APX UI screens) |
| `/account` | Profile and password (signed in, verified) |
| `/admin` | Staff panel (Staff and Admin roles) |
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
| `app/Filament/` | Staff panel resources |

Rules: components use semantic tokens (`bg-primary`, `text-muted-foreground`), never raw hex (a test enforces this). Every Livewire action re-authorizes. In Livewire 4 use `wire:model.live.blur` for validate-on-blur; plain `.blur` no longer sends a request.

## Checks

```sh
composer test    # Pest: features, Livewire, components, architecture
composer lint    # Pint (fix)
composer check   # Pint --test + tests (what CI runs)
npm run build
```
