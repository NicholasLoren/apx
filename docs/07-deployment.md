# APXTRACT: Deploying to Hostinger

`deploy.sh` in the repository root deploys with no downtime, the way Laravel Forge does. It builds each release in its own folder and switches the live site to it in one step, after it has installed, migrated and checked it. If the site does not answer afterwards, it switches back.

It works on Hostinger's hPanel hosting (shared or cloud, SSH access, no root, no Redis, no Supervisor) and on any Linux server.

## Layout on the server

Everything lives in one folder outside `public_html`:

```
~/apxtract/                        the app folder (APP_DIR)
  repository/                      the git clone; deploy.sh runs from here
  releases/20261216-140000/        one folder per deploy; at most 5 are kept
  current -> releases/…            the release the site runs
  shared/.env                      production settings (chmod 600)
  shared/storage/                  uploads, logs, sessions, kept across releases
  shared/storage/backups/          the daily encrypted backups, 14 days (chmod 700)
  backup/                          database dumps (last 10) and the old public_html (chmod 700)
  deploy.log                       one line per deploy, rollback and failure
~/domains/example.com/public_html -> ~/apxtract/current/public
```

`public_html` points at `current/public`, not `current`: only Laravel's `public` folder may be reachable from the web. Linking `current` itself would serve `.env`, the code and the uploads. The script works out the app folder from where `repository/` sits, so `~/apxtract` can be any name.

## First deploy (once)

**In hPanel first** (the script can't do these):

1. **Advanced → PHP Configuration.** Choose PHP 8.3 or newer (CI uses 8.5; pick the newest offered). Under PHP extensions, make sure `pdo_mysql`, `mbstring`, `intl`, `bcmath`, `gd`, `fileinfo`, `zip` and `curl` are on. The script checks them, and WebP support in GD, and lists anything missing.
2. **Databases → MySQL Databases.** Create a database and a user (they look like `u123456789_apx`). Keep the password at hand.
3. **Emails.** Create a mailbox for outgoing mail, e.g. `no-reply@yourdomain.com`.
4. **Advanced → SSH Access.** Turn SSH on and connect.

**Then on the server, two commands:**

```bash
git clone https://github.com/NicholasLoren/apx.git ~/apxtract/repository
~/apxtract/repository/deploy.sh
```

The repository is public, so it clones over HTTPS without a key. The script creates everything else (`releases/`, `shared/.env` with a new `APP_KEY`, `shared/storage/`, `backup/`, `current`, Composer if the server has none) and asks, step by step, for what only you know:

1. **Site address:** it lists the domains on the account; pick one.
2. **Database:** name, user, password (typed hidden), host and port. It tries the login before going on, so a typo is caught now, not halfway through a deploy.
3. **Email:** the mailbox from step 3 and its password, or no email for now. Admins can also set or change the mail server later in **Dashboard → Settings → Email delivery** (FR-130), which overrides these `.env` values and has a **Send test email** button. Text messages are set up there too, under **Text messages** (Africa's Talking).
4. **Demo data:** on by default. Choose a password for the demo accounts (12+ characters), or leave it empty for a random one printed once. See [Demo data](#demo-data).
5. **Sign in with Google or X:** optional; it shows the callback URLs to register.

If the server has more than one PHP 8.3+, it first asks which one to use and remembers it (see [Choosing the PHP version](#choosing-the-php-version)).

It then deploys (migrate, seed, demo data), and after that first deploy offers to:

- **link `~/domains/<your domain>/public_html` to `current/public`** (Hostinger's original folder is moved into `backup/`),
- **create your own super admin** (your email, name and a password of 12+ characters; D-07, keep at least two),
- and prints the two **cron lines** for hPanel → Advanced → Cron Jobs: one runs the scheduler (data retention, export clean-up), the other works through the queue (background exports, emails) every minute, since shared hosting has no Supervisor.

**Finally, hPanel → Security → SSL:** install the free certificate for the domain and force HTTPS (`SESSION_SECURE_COOKIE=true` needs it).

Each question comes with a suggestion already typed in (the domain is guessed from the folder the app is in, under `~/domains/<domain>/`): press Enter to accept it, or edit it with the arrow keys. Answers are saved as you go. If you stop part-way (Ctrl+C, or the connection drops), run `deploy.sh` again and it continues from the step you were on; the steps already answered are not asked again (progress is kept in `shared/.setup-step`).

To change the answers later, run `~/apxtract/repository/deploy.sh setup`. Enter keeps each current value, and the passwords are never shown. Deploy again afterwards so the live site uses them. Anything not asked is in `~/apxtract/shared/.env`. Leave `APP_KEY` as it is: changing it signs everyone out and makes encrypted values unreadable.

Run on its own (from cron, or without a terminal), the first deploy cannot ask, so it writes `shared/.env` from the template and stops for you to fill it in.

### Choosing the PHP version

Hostinger has several PHP versions side by side (`/opt/alt/php83`, `php84`, …), and the `php` command may not be the one the website uses. The script remembers which one to use in `~/apxtract/.php-path`, for deploys, Composer, migrations and the cron lines it prints:

```bash
~/apxtract/repository/deploy.sh php                              # show the one in use and the others available
~/apxtract/repository/deploy.sh php /opt/alt/php84/usr/bin/php   # use PHP 8.4 from now on
PHP=/opt/alt/php84/usr/bin/php ~/apxtract/repository/deploy.sh   # the same, while deploying
```

Left to choose on its own, it takes the newest PHP 8.3+ that has every extension the app needs (Hostinger's default `php` is often older, and the newest version may lack `intl`, `gd` or `zip`). `deploy.sh php` lists each version with what it is missing. It refuses anything older than 8.3; if the remembered one disappears it warns and picks another; and if the one in use lacks an extension, the deploy stops and names the versions on the server that would work. Pick the **same version for the website** in hPanel → Advanced → PHP Configuration (with the extensions above on for it), and after changing it, replace the cron lines with the ones `deploy.sh php` prints.

### A deploy key for GitHub (optional; needed if the repository becomes private)

GitHub accepts a deploy key on one repository only, so each site on the account gets its own key and an SSH alias, like your other sites (`github-edstoreug`, …). One command does it:

```bash
~/apxtract/repository/deploy.sh github-key
```

It creates `~/.ssh/github_apxtract`, adds a `github-apxtract` entry to `~/.ssh/config` (your other entries are left as they are), points the clone's `origin` at `git@github-apxtract:NicholasLoren/apx.git`, and prints the public key. Copy that whole line (`ssh-ed25519 … apxtract deploy …`) into GitHub: NicholasLoren/apx → Settings → Deploy keys → Add deploy key, with **write access off**. Check it with `ssh -T git@github-apxtract`. Running it again changes nothing.

## Demo data

While the site is a demo, `shared/.env` has `APP_DEMO=true` (the default in `.env.production.example`), and the first deploy runs `DemoSeeder`. It creates the same data as a local install:

- **Accounts for every role:** `super@`, `admin@`, `staff@`, `analyst@`, `lister@` and `client@apxtract.test`, verified, so you can show each role's dashboard.
- **Content:** 6 listings with photos (3 live, 2 waiting for moderation, 1 draft), 7 consultations from New to Lost (2 booked), 3 enquiries on live listings and 1 role request, alongside the atlas minerals and 30 days of sample prices.

**Passwords.** The demo accounts never get `password` on a server, because that would let anyone sign in as the demo super admin. They get `DEMO_PASSWORD` from `shared/.env` if you set it before the first deploy; otherwise a random one, printed once by that deploy. Running the seeder again keeps existing accounts and their passwords. To change one later, sign in as it and use Your account, or run `php artisan tinker` in `~/apxtract/current`.

**No email.** Every demo address ends in `.test`, which the app never emails, so demo activity does not bounce off Hostinger's mail server.

**Not indexed.** `APP_INDEXABLE=false` keeps search engines away from the made-up listings.

**Re-running.** Each part skips what is already there, so `SEED=1 ~/apxtract/repository/deploy.sh` is safe; it also seeds the demo data if you turn `APP_DEMO` on later.

**Before launch:** set `APP_DEMO=false`, empty `APP_INDEXABLE` (production is then indexable), and remove the demo accounts and their content from the dashboard (Users, Listings, Consultations, then the trash).

## Every deploy after that

```bash
~/apxtract/repository/deploy.sh
```

The script fetches `main` and builds the release from it. After a successful deploy it also moves `repository/` to that commit, so the next deploy runs the newest `deploy.sh`. (If you edited files in `repository/`, it leaves them alone and says so.) To deploy another branch: `BRANCH=staging ~/apxtract/repository/deploy.sh`. A short alias helps: `echo "alias deploy='~/apxtract/repository/deploy.sh'" >> ~/.bashrc`.

What a deploy does, in order:

1. Takes a lock, so two deploys never run at once.
2. Fetches the branch and unpacks that commit into a new `releases/<time>` folder (`git archive`, so no `.git` folder ends up in the release).
3. Links `shared/.env`, `shared/storage` and `public/storage` into it.
4. `composer install --no-dev` with an optimised autoloader.
5. Checks the release boots (`artisan about`).
6. Backs up the database to `backup/<release>-before.sql.gz` (gzipped `mysqldump`, the password passed in a private file, never on the command line). If the backup fails, the deploy stops before migrating. The last 10 are kept (`BACKUPS=20` to keep more; `SKIP_BACKUP=1` skips it, not recommended).
7. `migrate --force`, then the roles seeder, so permissions new in this release reach their roles (D-19). `SEED=1` runs the full seed again; it is safe to repeat.
8. `artisan optimize`: config, routes, views and events cached.
9. Switches `current` to the new release in one atomic rename, and tells queue workers to restart.
10. Calls `APP_URL/up`. If it does not answer within about 15 seconds, it switches back to the previous release, deletes the failed one and exits with an error.
11. Records the result in `deploy.log`, deletes releases beyond the last 5 (`KEEP=10` to keep more), but never the release it just replaced: PHP caches resolved paths for up to 2 minutes, so some requests can still run the old release right after the switch.

If any step before the switch fails, the half-built release is removed and the live site is not touched.

`public/build` is committed (CLAUDE.md), so the server needs no Node.js.

## Rolling back

```bash
~/apxtract/repository/deploy.sh releases    # * marks the live release
~/apxtract/repository/deploy.sh rollback    # back to the last release that served the site
~/apxtract/repository/deploy.sh backup      # back up the database now, to backup/manual-<time>
```

A rollback switches the code only, to the newest older release that `deploy.log` shows went live. If the release you are leaving changed the database, it prints two ways to undo that: its own `migrate:rollback`, or restoring the backup taken just before it (which loses anything saved since):

```bash
cd ~/apxtract/releases/<the newer release> && php artisan migrate:rollback --force
gunzip < ~/apxtract/backup/<the newer release>-before.sql.gz | mysql -u <user> -p <database>
```

## Online payments (Pesapal)

Clients pay invoices through Pesapal (FR-80, D-35). Nothing goes in `.env`: an admin sets it up in **Dashboard → Settings → Online payments**.

1. Start with **Sandbox** and Pesapal's published demo keys for Uganda (developer.pesapal.com, Test data). Pesapal must reach `https://<domain>/payments/pesapal/ipn`, so test on staging, not on a computer without a public address.
2. Save, then **Check the connection**: it checks the keys and registers the notification address with Pesapal.
3. Turn on **Let clients pay invoices online**, issue a test invoice to a test client, and pay it with one of Pesapal's test cards. The invoice should turn paid within a minute.
4. For real payments, switch to **Live** and enter the live keys from the Pesapal merchant account at the same time (sandbox keys do not work live), then **Check the connection** again.

The scheduler's cron line also asks Pesapal every ten minutes about payments still waiting (`apx:payments:check`), in case a notification was missed. Refunds requested from an invoice need approving in the Pesapal merchant account.

Exchange orders (FR-85): once invoices work, turn on **Let buyers pay exchange orders online**. Buyers' money then sits in APXTRACT's Pesapal account until each order is complete; finance sends payouts from the settlement bank account and records them in **Dashboard → Payouts**. Commission (FR-83) is in **Settings → Commission**, off by default. Get counsel's advice on holding client money before turning either on in live mode. New permissions (`settings.commission`, `payouts.send`) reach roles through the seeder `deploy.sh` runs.

## File storage

Uploads stay in `storage/app` until an admin sets a bucket in **Settings → File storage** (P0-16): any S3-compatible service (Cloudflare R2, Backblaze B2, Amazon S3, MinIO). Test it there, switch it on, then run `php artisan apx:storage:move` to move older files (back up first). The `league/flysystem-aws-s3-v3` package is installed for this.

## Search (optional)

The site searches the database out of the box. To use Meilisearch (T-22), run a Meilisearch server (a binary, Docker image or Meilisearch Cloud) with a master key, set its address and key in **Settings → Search**, rebuild the index there, then choose Meilisearch. The scheduler keeps the index current (`apx:search:sync`).

## News sources

The scheduler reads the news feeds in Dashboard → Mineral news (`apx:news:fetch`, every 15 minutes; each source only every *Read each source every* hours). The server needs outbound HTTPS to news.google.com and each publisher's site. New articles only become drafts; turn reading off in **Settings → Mineral news**.

## Price feeds

Prices for copper, tin, gold, iron ore and phosphates come from the World Bank's free monthly workbook by default (FR-34, D-36); the server needs outbound HTTPS to `thedocs.worldbank.org` and `www.worldbank.org`. Paid daily services (Metals-API, MetalpriceAPI, Metals.dev) are switched on by an admin who pastes the key in **Settings → Prices** and sets each mineral's feed in **Dashboard → Prices**; nothing goes in `.env`. The scheduler's cron line runs `apx:prices:fetch` every five minutes; it asks each source only as often as Settings allows. To fill prices straight after the first deploy, run `php artisan apx:prices:fetch --force`.

## Daily backups

Every night at 02:30 the scheduler runs `php artisan apx:backup` (NFR-07). It saves the database (with `mysqldump`, the password in a private options file) and every uploaded file (`storage/app/private` and `storage/app/public`, without upload scratch space and expiring exports) in one file, `storage/backups/<app>-<date>-<id>.apxbak`. The file is gzipped and encrypted with `BACKUP_KEY` (libsodium secretstream: each chunk is authenticated, so a changed or cut-off file is refused). Backups are kept 14 days (`BACKUP_KEEP_DAYS`); the newest good one is never removed. Every Sunday the newest backup is decrypted and checked (`apx:backup:restore latest --check`).

These are separate from the dumps `deploy.sh` takes before each migration, which stay in `backup/`.

- **The key.** `deploy.sh` creates `BACKUP_KEY` in `shared/.env` on the first deploy that lacks one, and says so. **Copy it somewhere safe off the server** (a password manager the owners can reach). Without it no backup can be read; anyone with it and a backup file can read everything. `php artisan apx:backup:key` prints a new one; after changing it, keep the old one for 14 days for the backups made with it.
- **A second copy.** Backups on the same server go down with it. Set `BACKUP_DISK` to a filesystem disk elsewhere (an S3 bucket or SFTP server, defined in `config/filesystems.php`) and each backup is copied there and pruned there too. Without one, a super admin should download a backup now and then from Dashboard → Backups. Hostinger's own backups, if your plan has them, are a further layer, not a replacement.
- **Dashboard → Backups** (`system.backups`, admins by default) lists every run with its size and contents, warns when the key is missing or the last good backup is over 26 hours old, and has **Back up now** (run by the queue worker). Downloading a file needs `system.backupsDownload`, which only super admins have by default; downloads are audited. A failed backup, or a failed off-site copy, emails everyone with `system.backups`.

### Restoring

```bash
cd ~/apxtract/current
php artisan apx:backup:restore latest              # or a file: storage/backups/….apxbak; unpacks into storage/restore/<name>
mysql -u <user> -p <database> < storage/restore/<name>/database.sql
cp -a storage/restore/<name>/files/private/. storage/app/private/
cp -a storage/restore/<name>/files/public/.  storage/app/public/
rm -rf storage/restore/<name>                      # it holds personal data, unencrypted
```

`apx:backup:restore` only unpacks: nothing in the live site changes until you load the dump and copy the files. On a new server, deploy first, put the old `BACKUP_KEY` in `shared/.env`, copy the backup file over, then restore as above. Run a restore drill on staging before launch and after any change to the backup set-up (FR acceptance 8).

## Virus scanning of uploads

Every file uploaded to a form can be scanned with ClamAV before it is kept (NFR-05). Shared hosting cannot run the ClamAV daemon, so on Hostinger scanning is off (`UPLOAD_SCAN=none`) and Dashboard → Settings → Uploads warns admins. On a VPS or any server with `clamd`:

```bash
sudo apt install clamav-daemon && sudo systemctl enable --now clamav-daemon
# in shared/.env
UPLOAD_SCAN=clamav
CLAMAV_SOCKET=unix:///var/run/clamav/clamd.ctl
# then
php artisan config:cache && php artisan apx:uploads:check
```

Set clamd's `StreamMaxLength` to at least the largest upload in Settings → Uploads (50 MB by default), or large files are refused as unscanned. While scanning is on, the scheduler checks it every hour and writes an error to the log if it stops answering; uploads are refused until it is fixed.

## Rules this places on the code

- **Migrations must work with the code before them.** For a moment during each deploy, the old release runs against the new schema. Add columns and tables in one release; drop or rename what the old code reads only in a later one.
- **Uploads and anything else written at runtime go to `storage/`**, which is shared. Anything written inside a release folder is lost on the next deploy.
- **`public/.htaccess` compresses text and caches the build files** (T-04): pages are about 6× smaller gzipped, and files in `/build/assets`, whose names carry a content hash, are cached for a year. LiteSpeed and Apache both read it. After the first deploy, check it took: `curl -sI -H 'Accept-Encoding: gzip' https://<domain>/ | grep -i content-encoding` should print `gzip` (or `br`).
- **`.env` changes need a deploy** (or `cd ~/apxtract/current && php artisan config:cache`), because the config is cached.

## Without Redis

`.env.production.example` uses the database for sessions, cache and the queue. Horizon (`/horizon`) needs Redis, so its dashboard does not work on shared hosting; the queue cron line does the work instead. On a VPS with Redis, set `SESSION_DRIVER`, `CACHE_STORE` and `QUEUE_CONNECTION` to `redis` and run `php artisan horizon` under Supervisor instead of the queue cron line.

## Settings for the script

| Variable | Default | Meaning |
|---|---|---|
| `APP_DIR` | the folder above `repository/`, else `~/apxtract` | The app folder |
| `BRANCH` | `main` | Branch to deploy |
| `KEEP` | `5` | Releases to keep |
| `BACKUPS` | `10` | Database backups to keep |
| `SKIP_BACKUP` | `0` | `1` migrates without a backup |
| `PHP` | remembered in `~/apxtract/.php-path`; else `php`, then the newest `/opt/alt/php8*` that is 8.3+ | PHP binary. Giving it once (`PHP=/opt/alt/php84/usr/bin/php …/deploy.sh`) remembers it |
| `COMPOSER` | `composer2`, `composer`, or a checked download to `shared/composer.phar` | Composer command |
| `SEED` | `0` | `1` runs the full seed on this deploy (it always runs on the first) |

Commands: `deploy.sh` (deploy; the first run asks the setup questions), `setup`, `php [PATH]`, `github-key`, `link-public PATH`, `rollback`, `releases`, `backup`, `cron`.

## Tested

The script was run end to end on 16 Dec 2026 with a SQLite database and `.env.production.example`, in the layout above (`apxtract/repository`):

- First run creates `releases/`, `shared/`, `backup/` and `.env`, then stops; the first deploy migrates and seeds, including the demo data and its printed password.
- `link-public` moves the old `public_html` into `backup/` and links `current/public`; the demo listings, photos and dashboard queues show, and the demo admin can sign in.
- Later deploys back up the database first, go live, record it in `deploy.log` and move `repository/` to the deployed commit.
- With no answer on `/up`, a deploy switches back by itself and deletes the failed release; `rollback` goes to the last release that served the site, never a failed one; `backup` takes a dump on demand.
- A deploy with `KEEP=1` while about 940 requests hit the site had no failed request. (Before the replaced release was protected from pruning, the same test failed 185 requests in the 2 seconds after the switch.)

The setup questions were run with scripted answers in a pseudo-terminal: a failed database login is reported and can be retried, a short demo password is refused, and values with spaces, quotes, `$` and `#` are written so Laravel reads them back exactly; running `setup` again and pressing Enter throughout leaves `.env` unchanged. `github-key` was run against an SSH config with other entries, which it left as they were, and a second run changed nothing. After a first deploy in a pseudo-terminal, it linked `public_html` and reached the super-admin prompts (Laravel's own `apx:make-admin`, which a scripted test can't type into). The MySQL backup was tested once against a local MySQL database (all 38 tables dumped, no password file left behind).

The script has not yet run on a Hostinger account.
