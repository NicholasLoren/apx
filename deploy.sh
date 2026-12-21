#!/usr/bin/env bash
#
# APXTRACT zero-downtime deploy, Forge style, for Hostinger (hPanel shared or
# cloud hosting over SSH) or any Linux host without root.
#
# Everything lives in one folder outside public_html:
#
#   ~/apxtract/                        APP_DIR
#     repository/                      the git clone; this script runs from here
#     releases/20261216-140000/        one folder per deploy, the last KEEP (5) kept
#     current -> releases/…            the release the site runs
#     shared/.env                      production settings, kept across releases
#     shared/storage/                  uploads, logs, sessions, kept across releases
#     backup/                          a database dump before every migration
#     deploy.log                       one line per deploy
#   ~/domains/example.com/public_html -> ~/apxtract/current/public
#
# Each deploy builds a new release, links in the shared .env and storage,
# installs, backs up the database, migrates and caches, checks the app boots,
# and only then points `current` at it in one atomic step. Visitors keep using
# the old release until that moment. If the site does not answer afterwards,
# it switches straight back.
#
# Usage (see docs/07-deployment.md):
#   git clone https://github.com/NicholasLoren/apx.git ~/apxtract/repository
#   ~/apxtract/repository/deploy.sh                 deploy the latest commit of BRANCH;
#                                                   the first run asks for every setting it needs
#   ~/apxtract/repository/deploy.sh setup           answer the setup questions again
#   ~/apxtract/repository/deploy.sh github-key      create an SSH deploy key and alias for GitHub
#   ~/apxtract/repository/deploy.sh php [PATH]      show or change the PHP deploys and cron use
#   ~/apxtract/repository/deploy.sh link-public P   point the domain's public_html at current/public (once)
#   ~/apxtract/repository/deploy.sh rollback        go back to the previous release
#   ~/apxtract/repository/deploy.sh releases        list releases, marking the live one
#   ~/apxtract/repository/deploy.sh backup          back up the database now
#   ~/apxtract/repository/deploy.sh cron            print the cron lines to add in hPanel
#
# Settings (environment variables):
#   APP_DIR      the app folder        default: the folder above repository/, else ~/apxtract
#   BRANCH       branch to deploy      default: main
#   KEEP         releases to keep      default: 5
#   BACKUPS      database backups kept default: 10
#   SKIP_BACKUP  1 to migrate without a backup (not recommended)
#   PHP          PHP 8.3+ binary; remembered in APP_DIR/.php-path once given
#                (or chosen in setup, or with `deploy.sh php PATH`).
#                Without one: php on the PATH, else the newest /opt/alt/php8*
#   COMPOSER     composer command      default: found, or downloaded to shared/
#   SEED         1 to run the full idempotent seed on this deploy (it always
#                runs on the first): taxonomy, minerals, locations, demo data

set -Eeuo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
if [ -z "${APP_DIR:-}" ]; then
    if [ "$(basename "$REPO_DIR")" = "repository" ]; then APP_DIR="$(dirname "$REPO_DIR")"; else APP_DIR="$HOME/apxtract"; fi
fi
BRANCH="${BRANCH:-main}"
PHP_GIVEN="${PHP:-}"; PHP=""   # PHP=… given on the command line; PHP is the one in use
KEEP="${KEEP:-5}"
BACKUPS="${BACKUPS:-10}"
SHARED="$APP_DIR/shared"
RELEASES="$APP_DIR/releases"
CURRENT="$APP_DIR/current"
BACKUP_DIR="$APP_DIR/backup"
SELF="$REPO_DIR/deploy.sh"

say()  { printf '\033[1;34m==>\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33m!!\033[0m %s\n' "$*" >&2; }
die()  { printf '\033[1;31mxx\033[0m %s\n' "$*" >&2; exit 1; }

# ---------------------------------------------------------------- tools

PHP_FILE="$APP_DIR/.php-path"

# The PHP version of a binary ("8.4.12"), or "not found" if it doesn't run.
php_version() { local v; v=$("$1" -r 'echo PHP_VERSION;' 2>/dev/null || true); printf '%s' "${v:-not found}"; }

# A PHP that runs and is 8.3 or newer.
php_ok() {
    { command -v "$1" >/dev/null 2>&1 || [ -x "$1" ]; } && "$1" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' >/dev/null 2>&1
}

remember_php() {
    mkdir -p "$APP_DIR"
    printf '%s\n' "$1" > "$PHP_FILE"
}

# PHP=… on the command line wins and is remembered; then the remembered one;
# then `php` on the PATH, then the newest /opt/alt/php8*.
find_php() {
    local bin saved=""
    [ -n "$PHP" ] && return   # already found in this run
    if [ -n "$PHP_GIVEN" ]; then
        php_ok "$PHP_GIVEN" || die "PHP=$PHP_GIVEN is not PHP 8.3 or newer ($(php_version "$PHP_GIVEN"))."
        PHP="$(command -v "$PHP_GIVEN" 2>/dev/null || echo "$PHP_GIVEN")"
        if [ "$(cat "$PHP_FILE" 2>/dev/null || true)" != "$PHP" ]; then
            remember_php "$PHP"
            say "Using PHP $(php_version "$PHP") at $PHP, remembered for next time."
        fi
        return
    fi
    [ -f "$PHP_FILE" ] && saved=$(head -n1 "$PHP_FILE")
    if [ -n "$saved" ]; then
        if php_ok "$saved"; then PHP="$saved"; return; fi
        warn "The remembered PHP ($saved) no longer runs or is older than 8.3; looking for another."
    fi
    # Prefer the newest PHP 8.3+ that has every extension the app needs, then any PHP 8.3+
    # (check_php then says what is missing and which versions would do).
    local candidates=(php $(ls -d /opt/alt/php8*/usr/bin/php 2>/dev/null | sort -rV))
    for bin in "${candidates[@]}"; do
        if php_ok "$bin" && [ -z "$(missing_extensions "$bin")" ]; then PHP="$(command -v "$bin" 2>/dev/null || echo "$bin")"; return; fi
    done
    for bin in "${candidates[@]}"; do
        if php_ok "$bin"; then PHP="$(command -v "$bin" 2>/dev/null || echo "$bin")"; return; fi
    done
    die "PHP 8.3 or newer not found. Choose PHP 8.3+ in hPanel (Advanced → PHP Configuration), or run: $SELF php /opt/alt/php84/usr/bin/php"
}

# PHP versions on this server: "path version" lines, newest first.
php_choices() {
    local bin seen=""
    for bin in $(ls -d /opt/alt/php8*/usr/bin/php 2>/dev/null | sort -rV) "$(command -v php 2>/dev/null || true)"; do
        [ -n "$bin" ] && [[ " $seen " != *" $bin "* ]] || continue
        seen="$seen $bin"
        php_ok "$bin" || continue
        local miss; miss=$(missing_extensions "$bin")
        printf '%s %s%s\n' "$bin" "$(php_version "$bin")" "${miss:+  (missing: $miss)}"
    done
}

# `deploy.sh php` shows the PHP in use; `deploy.sh php PATH` changes it.
php_command() {
    if [ -n "${1:-}" ]; then
        php_ok "$1" || die "$1 is not PHP 8.3 or newer ($(php_version "$1"))."
        [ -z "$(missing_extensions "$1")" ] || warn "$1 is missing: $(missing_extensions "$1"). Deploys will stop until they are on."
        remember_php "$(command -v "$1" 2>/dev/null || echo "$1")"
        PHP="$(head -n1 "$PHP_FILE")"
        say "Deploys will use PHP $(php_version "$PHP") at $PHP."
        warn "Set the same version for the website in hPanel → Advanced → PHP Configuration, and update the cron lines:"
        cron
        return
    fi
    find_php
    echo "  In use: $PHP (PHP $(php_version "$PHP"))$([ -f "$PHP_FILE" ] && echo ", remembered in $PHP_FILE")"
    echo "  Available (8.3 or newer):"
    php_choices | sed 's/^/    /'
    echo "  Change it with: $SELF php /opt/alt/php84/usr/bin/php"
}

# Extensions the app needs that a PHP lacks, comma-separated; empty when it has them all.
missing_extensions() {
    "$1" -r '
        $need = ["pdo_mysql", "mbstring", "intl", "bcmath", "gd", "fileinfo", "openssl", "tokenizer", "xml", "ctype", "curl", "zip"];
        $miss = array_values(array_filter($need, fn ($e) => ! extension_loaded($e)));
        if (extension_loaded("gd") && ! function_exists("imagewebp")) { $miss[] = "gd with WebP"; }
        echo implode(", ", $miss);' 2>/dev/null
}

check_php() {
    local missing others bin
    missing=$(missing_extensions "$PHP")
    [ -z "$missing" ] && return
    # Name the versions on this server that would work instead.
    others=$(php_choices | while read -r bin _; do
        [ "$bin" != "$PHP" ] && [ -z "$(missing_extensions "$bin")" ] && printf '      %s php %s\n' "$SELF" "$bin"
    done)
    echo
    warn "PHP $(php_version "$PHP") at $PHP is missing: $missing."
    if [ -n "$others" ]; then
        warn "These PHP versions on this server have everything; switch with one of:"
        printf '%s\n' "$others" >&2
    else
        warn "Turn them on in hPanel → Advanced → PHP Configuration → PHP extensions for that version,"
        warn "or switch to another version with: $SELF php /opt/alt/php84/usr/bin/php"
    fi
    exit 1
}

find_composer() {
    if [ -n "${COMPOSER:-}" ]; then return; fi
    if [ -f "$SHARED/composer.phar" ]; then COMPOSER="$PHP $SHARED/composer.phar"; return; fi
    local bin
    bin=$(command -v composer2 2>/dev/null || command -v composer 2>/dev/null || true)
    # Run a composer phar with our PHP, so it checks the same version the site uses.
    if [ -n "$bin" ] && head -n1 "$bin" | grep -q 'php'; then COMPOSER="$PHP $bin"; return; fi
    if [ -n "$bin" ]; then COMPOSER="$bin"; return; fi

    say "Downloading Composer to $SHARED/composer.phar"
    local expected actual
    expected=$(curl -fsSL https://composer.github.io/installer.sig)
    curl -fsSL https://getcomposer.org/installer -o "$SHARED/composer-setup.php"
    actual=$("$PHP" -r "echo hash_file('sha384', '$SHARED/composer-setup.php');")
    [ "$expected" = "$actual" ] || { rm -f "$SHARED/composer-setup.php"; die "Composer installer checksum did not match."; }
    "$PHP" "$SHARED/composer-setup.php" --quiet --install-dir="$SHARED" --filename=composer.phar
    rm -f "$SHARED/composer-setup.php"
    COMPOSER="$PHP $SHARED/composer.phar"
}

# One deploy at a time.
lock() {
    mkdir -p "$APP_DIR"
    exec 9>"$APP_DIR/.deploy.lock"
    if command -v flock >/dev/null 2>&1; then
        flock -n 9 || die "Another deploy is running ($APP_DIR/.deploy.lock)."
    fi
}

artisan() { (cd "$1" && shift && $PHP artisan "$@"); }

# A value from shared/.env, without surrounding quotes.
env_value() {
    local line
    line=$(grep -E "^$1=" "$SHARED/.env" 2>/dev/null | tail -n1 || true)
    line="${line#*=}"
    if [[ "$line" == \"*\" ]]; then
        line="${line:1:${#line}-2}"; line="${line//\\\"/\"}"; line="${line//\\\\/\\}"
    elif [[ "$line" == \'*\' ]]; then
        line="${line:1:${#line}-2}"
    fi
    printf '%s' "$line"
}

# Point `current` at a release in one step (a rename is atomic; a plain ln -sf is not).
switch_to() {
    ln -sfn "releases/$(basename "$1")" "$APP_DIR/current.next"
    mv -Tf "$APP_DIR/current.next" "$CURRENT"
}

live_release() { [ -L "$CURRENT" ] && basename "$(readlink "$CURRENT")" || true; }

log_line() { printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >> "$APP_DIR/deploy.log"; }

# ---------------------------------------------------------------- first run

init_dirs() {
    mkdir -p "$RELEASES" "$SHARED" "$BACKUP_DIR"
    chmod 700 "$BACKUP_DIR"
    if [ "$(basename "$REPO_DIR")" != "repository" ] && [ "$REPO_DIR" != "$APP_DIR/repository" ]; then
        warn "This clone is at $REPO_DIR. The usual place is $APP_DIR/repository."
    fi
}

# ---------------------------------------------------------------- setup wizard

is_tty() { [ -t 0 ] && [ -t 1 ]; }

# ask "Question" "suggestion": the suggestion is typed in already, to accept with Enter
# or edit (arrow keys, Home, End work); the answer in $ANSWER.
ask() {
    local value
    read -e -r -i "${2:-}" -p "  $1: " value || exit 130
    ANSWER="$value"
}

# ask_secret "Question" "current": typed without echo; empty keeps the current value.
ask_secret() {
    local value
    read -rsp "  $1${2:+ (Enter keeps the current one)}: " value; echo
    ANSWER="${value:-${2:-}}"
}

# ask_yes "Question" y|n: true for yes.
ask_yes() {
    local value hint="Y/n"
    [ "${2:-y}" = "n" ] && hint="y/N"
    read -rp "  $1 [$hint]: " value
    value="${value:-${2:-y}}"
    [[ "$value" =~ ^[Yy] ]]
}

section() { printf '\n\033[1m%s\033[0m\n' "$*"; }

# Write KEY=value into shared/.env, quoted so dotenv reads it back exactly.
set_env() {
    local key="$1" value="$2" line
    if [[ "$value" =~ [[:space:]\#\"\'\$\\] ]]; then
        if [[ "$value" != *"'"* ]]; then
            line="$key='$value'"   # single quotes: taken literally
        else
            value="${value//\\/\\\\}"; value="${value//\"/\\\"}"
            line="$key=\"$value\""
        fi
    else
        line="$key=$value"
    fi
    (umask 077
     K="$key" L="$line" awk 'BEGIN { done = 0 }
        index($0, ENVIRON["K"] "=") == 1 { if (!done) print ENVIRON["L"]; done = 1; next }
        { print }
        END { if (!done) print ENVIRON["L"] }' "$SHARED/.env" > "$SHARED/.env.tmp")
    cat "$SHARED/.env.tmp" > "$SHARED/.env"
    rm -f "$SHARED/.env.tmp"
}

# Try the database login; prints "ok" or the error. Secrets go through the environment, not argv.
db_check() {
    DB_H="$1" DB_P="$2" DB_N="$3" DB_U="$4" DB_W="$5" "$PHP" -r '
        try {
            new PDO("mysql:host=".getenv("DB_H").";port=".getenv("DB_P").";dbname=".getenv("DB_N"), getenv("DB_U"), getenv("DB_W"), [PDO::ATTR_TIMEOUT => 5]);
            echo "ok";
        } catch (Throwable $e) { echo $e->getMessage(); }'
}

# Create shared/.env from the template, with a new APP_KEY.
new_env() {
    cp "$REPO_DIR/.env.production.example" "$SHARED/.env"
    chmod 600 "$SHARED/.env"
    set_env APP_KEY "base64:$("$PHP" -r 'echo base64_encode(random_bytes(32));')"
    say "Created $SHARED/.env with a new APP_KEY."
}

SETUP_FILE="$SHARED/.setup-step"   # the last setup step answered, or "done"

# Mark a setup step as answered, so an interrupted setup continues after it.
step_done() { printf '%s\n' "$1" > "$SETUP_FILE"; }

# True if setup step $1 still has to be asked in this run.
step_due() { [ "$1" -gt "$SETUP_FROM" ]; }

# The domain the app folder sits in (~/domains/<domain>/…), if any.
domain_from_path() {
    case "$APP_DIR" in "$HOME/domains/"*/*) local d="${APP_DIR#"$HOME/domains/"}"; printf '%s' "${d%%/*}" ;; esac
}

# Ask for every value the site needs and write them to shared/.env.
# setup all: every question; setup resume: only the steps not answered yet.
setup() {
    is_tty || die "The setup asks questions; run it in an SSH session: $SELF setup"
    mkdir -p "$SHARED"
    [ -f "$SHARED/.env" ] || new_env
    local current host
    SETUP_FROM=0
    if [ "${1:-all}" = "resume" ]; then
        SETUP_FROM=$(cat "$SETUP_FILE" 2>/dev/null || echo 0)
        [[ "$SETUP_FROM" =~ ^[0-9]+$ ]] || SETUP_FROM=0
    fi
    # Ctrl+C: put the terminal back (a hidden password prompt turns echo off) and say how to go on.
    trap 'stty echo 2>/dev/null; echo; warn "Setup stopped. Answers so far are saved; run $SELF to continue where you left off."; exit 130' INT

    echo
    if [ "$SETUP_FROM" -gt 0 ]; then
        echo "  Continuing the setup after step $SETUP_FROM of 6; earlier answers are kept."
        echo "  To answer everything again: $SELF setup"
    else
        echo "  APXTRACT setup, 6 steps. Each suggestion is filled in: press Enter to accept it,"
        echo "  or edit it (arrow keys work). If you stop, run the script again to continue."
    fi
    echo "  Answers are saved in $SHARED/.env (only you can read it)."

    if step_due 1; then
        section "1. PHP"
        local choices
        choices=$(php_choices)
        if [ "$(printf '%s\n' "$choices" | grep -c .)" -gt 1 ]; then
            echo "  PHP versions on this server:"
            printf '%s\n' "$choices" | sed 's/^/    /'
            while :; do
                ask "PHP for this site" "$PHP"
                php_ok "$ANSWER" && break
                warn "$ANSWER is not PHP 8.3 or newer."
            done
            PHP="$(command -v "$ANSWER" 2>/dev/null || echo "$ANSWER")"
        fi
        remember_php "$PHP"
        echo "  Using PHP $(php_version "$PHP") at $PHP. Pick the same version for the website in hPanel → PHP Configuration."
        step_done 1
    fi

    if step_due 2; then
        section "2. Site address"
        current=$(env_value APP_URL); current="${current#https://}"; current="${current#http://}"
        if [ -z "$current" ] || [ "$current" = "example.com" ]; then current=$(domain_from_path); fi
        if [ -z "$current" ] && [ -d "$HOME/domains" ]; then
            echo "  Domains on this account: $(ls -1 "$HOME/domains" 2>/dev/null | tr '\n' ' ')"
        fi
        while :; do
            ask "Domain the site runs on" "$current"
            host="${ANSWER#https://}"; host="${host#http://}"; host="${host%%/*}"
            [[ "$host" =~ ^[A-Za-z0-9.-]+\.[A-Za-z]{2,}$ ]] && break
            warn "That does not look like a domain, e.g. apxtract.com"
        done
        set_env APP_URL "https://$host"
        step_done 2
    fi
    host=$(env_value APP_URL); host="${host#https://}"; host="${host#http://}"

    if step_due 3; then
        section "3. Database (hPanel → Databases → MySQL Databases)"
        local db_name db_user db_pass db_host db_port result
        while :; do
            # Each answer is saved straight away, so a stopped setup suggests it next time.
            ask "Database name" "$(env_value DB_DATABASE)"; db_name="$ANSWER"; set_env DB_DATABASE "$db_name"
            current=$(env_value DB_USERNAME); ask "Database user" "${current:-$db_name}"; db_user="$ANSWER"; set_env DB_USERNAME "$db_user"
            ask_secret "Database password" "$(env_value DB_PASSWORD)"; db_pass="$ANSWER"; set_env DB_PASSWORD "$db_pass"
            current=$(env_value DB_HOST); ask "Database host" "${current:-127.0.0.1}"; db_host="$ANSWER"; set_env DB_HOST "$db_host"
            current=$(env_value DB_PORT); ask "Database port" "${current:-3306}"; db_port="$ANSWER"; set_env DB_PORT "$db_port"
            if [ -z "$db_name" ] || [ -z "$db_user" ] || [ -z "$db_pass" ]; then warn "Name, user and password are all needed."; continue; fi
            result=$(db_check "$db_host" "$db_port" "$db_name" "$db_user" "$db_pass")
            if [ "$result" = "ok" ]; then say "Connected to $db_name."; break; fi
            warn "Could not connect: $result"
            ask_yes "Try again?" y || { warn "Saved anyway; the deploy will stop until the database answers."; break; }
        done
        set_env DB_CONNECTION mysql
        step_done 3
    fi

    if step_due 4; then
        section "4. Email (hPanel → Emails): password resets, invitations, notifications"
        if ask_yes "Send email through a mailbox on $host?" y; then
            current=$(env_value MAIL_FROM_ADDRESS)
            if [ -z "$current" ] || [[ "$current" == *example.com ]]; then current="no-reply@$host"; fi
            ask "Mailbox address" "$current"; set_env MAIL_FROM_ADDRESS "$ANSWER"; set_env MAIL_USERNAME "$ANSWER"
            ask_secret "Mailbox password" "$(env_value MAIL_PASSWORD)"; set_env MAIL_PASSWORD "$ANSWER"
            current=$(env_value MAIL_HOST); ask "SMTP server" "${current:-smtp.hostinger.com}"; set_env MAIL_HOST "$ANSWER"
            set_env MAIL_MAILER smtp; set_env MAIL_SCHEME smtps; set_env MAIL_PORT 465
        else
            set_env MAIL_MAILER log
            warn "No email will be sent (it goes to the log). Run $SELF setup to add it later."
        fi
        step_done 4
    fi

    if step_due 5; then
        section "5. Demo data"
        echo "  Accounts for every role (…@apxtract.test), listings, consultations and enquiries,"
        echo "  so the site can be shown before real content exists. Search engines are kept out."
        if ask_yes "Load demo data?" "$( [ "$(env_value APP_DEMO)" = "false" ] && echo n || echo y )"; then
            set_env APP_DEMO true; set_env APP_INDEXABLE false
            echo "  Demo accounts need a password (12+ characters). Leave it empty for a random one, printed once."
            while :; do
                ask_secret "Demo password" "$(env_value DEMO_PASSWORD)"
                [ -z "$ANSWER" ] || [ "${#ANSWER}" -ge 12 ] && break
                warn "Use at least 12 characters, or leave it empty."
            done
            set_env DEMO_PASSWORD "$ANSWER"
        else
            set_env APP_DEMO false; set_env APP_INDEXABLE ""; set_env DEMO_PASSWORD ""
        fi
        step_done 5
    fi

    if step_due 6; then
        section "6. Sign in with Google or X (optional)"
        if ask_yes "Set them up now?" n; then
            echo "  Callback URLs: https://$host/auth/google/callback and https://$host/auth/x/callback"
            echo "  Clear a client ID to leave that provider off."
            ask "Google client ID" "$(env_value GOOGLE_CLIENT_ID)"; set_env GOOGLE_CLIENT_ID "$ANSWER"
            [ -z "$ANSWER" ] || { ask_secret "Google client secret" "$(env_value GOOGLE_CLIENT_SECRET)"; set_env GOOGLE_CLIENT_SECRET "$ANSWER"; }
            ask "X client ID" "$(env_value X_CLIENT_ID)"; set_env X_CLIENT_ID "$ANSWER"
            [ -z "$ANSWER" ] || { ask_secret "X client secret" "$(env_value X_CLIENT_SECRET)"; set_env X_CLIENT_SECRET "$ANSWER"; }
        fi
    fi
    step_done done
    trap - INT

    section "Saved"
    echo "  Site      https://$host"
    echo "  Database  $(env_value DB_USERNAME)@$(env_value DB_HOST):$(env_value DB_PORT)/$(env_value DB_DATABASE)"
    echo "  Email     $( [ "$(env_value MAIL_MAILER)" = "smtp" ] && echo "$(env_value MAIL_FROM_ADDRESS) via $(env_value MAIL_HOST)" || echo "off (log only)")"
    echo "  Demo data $(env_value APP_DEMO)"
    echo "  Other settings can be changed in $SHARED/.env; run $SELF setup to answer these questions again."
    # A running site keeps its cached config until the next deploy.
    if [ -L "$CURRENT" ]; then echo "  Deploy again for the live site to use them."; fi
}

# True while the setup has not been finished: a step is recorded but not "done", or there is
# no record (an older script or a hand-made .env) and the database password is still empty.
setup_unfinished() {
    local state
    state=$(cat "$SETUP_FILE" 2>/dev/null || true)
    [ "$state" = "done" ] && return 1
    [ -n "$state" ] || [ -z "$(env_value DB_PASSWORD)" ]
}

init_env() {
    if [ ! -f "$SHARED/.env" ] || setup_unfinished; then
        if is_tty; then
            setup resume
            check_php   # setup may have picked another PHP
            echo
            ask_yes "Deploy now?" y || exit 0
        elif [ ! -f "$SHARED/.env" ]; then
            new_env
            echo
            echo "  Fill in APP_URL, the database and mail, then run this again (or run $SELF in an SSH session to be asked):"
            echo "    nano $SHARED/.env"
            echo
            exit 0
        else
            die "The setup is not finished. Run $SELF in an SSH session to continue it."
        fi
    fi
    if [ "$(env_value DB_CONNECTION)" = "mysql" ] && [ -z "$(env_value DB_PASSWORD)" ]; then
        die "The database password is not set. Run $SELF setup."
    fi
    # NFR-07: the daily backups are encrypted with their own key. Make one once; it must also be kept off the server.
    if [ -z "$(env_value BACKUP_KEY)" ]; then
        set_env BACKUP_KEY "base64:$("$PHP" -r 'echo base64_encode(random_bytes(32));')"
        warn "Created BACKUP_KEY in $SHARED/.env for the daily encrypted backups."
        warn "Copy it somewhere safe off this server (a password manager): without it no backup can be read."
    fi
}

# After the first deploy: point the domain at the app, create the first admin, show the cron lines.
first_run() {
    is_tty || return 0
    local host target
    host=$(env_value APP_URL); host="${host#https://}"; host="${host#http://}"
    target="$HOME/domains/$host/public_html"

    section "Point $host at the app"
    if [ -L "$target" ] && [ "$(readlink "$target")" = "$CURRENT/public" ]; then
        say "$target already points here."
    elif [ -d "$HOME/domains/$host" ] && ask_yes "Link $target to $CURRENT/public? (the old folder is kept in backup/)" y; then
        link_public "$target"
    else
        echo "  Later: $SELF link-public /path/to/public_html"
    fi

    section "Your super admin account"
    echo "  Use your own email; the demo accounts are for showing the site."
    if ask_yes "Create it now?" y; then
        (cd "$CURRENT" && $PHP artisan apx:make-admin --super) || warn "Not created. Later: cd $CURRENT && $PHP artisan apx:make-admin --super"
    fi

    section "Last steps in hPanel"
    echo "  - Security → SSL: install the free certificate for $host and force HTTPS."
    echo
    cron
}

# Create an SSH key and alias for this repository (GitHub allows a deploy key on one repository only).
github_key() {
    local key="$HOME/.ssh/github_apxtract" alias="github-apxtract" url repo
    mkdir -p "$HOME/.ssh"; chmod 700 "$HOME/.ssh"
    if [ -f "$key" ]; then
        say "$key already exists; using it."
    else
        ssh-keygen -q -t ed25519 -C "apxtract deploy ($(hostname))" -f "$key" -N ""
        say "Created $key."
    fi
    chmod 600 "$key"
    touch "$HOME/.ssh/config"; chmod 600 "$HOME/.ssh/config"
    if grep -qE "^Host[[:space:]]+$alias([[:space:]]|$)" "$HOME/.ssh/config"; then
        say "$alias is already in ~/.ssh/config."
    else
        printf '\nHost %s\n    HostName github.com\n    User git\n    IdentityFile %s\n    IdentitiesOnly yes\n' "$alias" "$key" >> "$HOME/.ssh/config"
        say "Added $alias to ~/.ssh/config."
    fi

    # Fetch through the alias from now on.
    url=$(git -C "$REPO_DIR" remote get-url origin 2>/dev/null || true)
    repo=$(printf '%s' "$url" | sed -E 's#^(https://github\.com/|git@[^:]+:)##; s#\.git$##')
    if [ -n "$repo" ] && [ "$url" != "git@$alias:$repo.git" ]; then
        git -C "$REPO_DIR" remote set-url origin "git@$alias:$repo.git"
        say "origin is now git@$alias:$repo.git"
    fi

    section "Add this key to GitHub"
    echo "  github.com/${repo:-<owner>/<repo>} → Settings → Deploy keys → Add deploy key."
    echo "  Title: Hostinger. Leave \"Allow write access\" off. Copy this whole line:"
    echo
    cat "$key.pub"
    echo
    echo "  Then check it with: ssh -T git@$alias"
}

init_storage() {
    # The release's storage skeleton (with its .gitignore files) seeds shared/storage once.
    if [ ! -d "$SHARED/storage" ]; then
        cp -a "$1/storage" "$SHARED/storage"
        say "Created $SHARED/storage."
    fi
    mkdir -p "$SHARED/storage/app/public" "$SHARED/storage/app/private" "$SHARED/storage/logs" \
             "$SHARED/storage/framework/cache/data" "$SHARED/storage/framework/sessions" "$SHARED/storage/framework/views"
}

# ---------------------------------------------------------------- backups

# Dump the database to backup/<name>.sql.gz (MySQL) or copy it (SQLite). The
# password goes through a private options file, never the command line.
backup_database() {
    local name="$1" driver file
    driver=$(env_value DB_CONNECTION)
    mkdir -p "$BACKUP_DIR"; chmod 700 "$BACKUP_DIR"
    case "$driver" in
        mysql|mariadb)
            command -v mysqldump >/dev/null 2>&1 || die "mysqldump not found, so the database can't be backed up. Run with SKIP_BACKUP=1 to deploy anyway."
            file="$BACKUP_DIR/$name.sql.gz"
            local options
            options=$(mktemp "$BACKUP_DIR/.my.XXXXXX"); chmod 600 "$options"
            printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword="%s"\n' \
                "$(env_value DB_HOST)" "$(env_value DB_PORT)" "$(env_value DB_USERNAME)" "$(env_value DB_PASSWORD | sed 's/\\/\\\\/g; s/"/\\"/g')" > "$options"
            # --no-tablespaces: shared hosting users lack the PROCESS privilege it would need.
            if ! mysqldump --defaults-extra-file="$options" --single-transaction --quick --no-tablespaces --routines \
                    "$(env_value DB_DATABASE)" 2>"$BACKUP_DIR/.dump-error" | gzip > "$file.part"; then
                rm -f "$options" "$file.part"
                die "Database backup failed: $(cat "$BACKUP_DIR/.dump-error"). Nothing was changed."
            fi
            rm -f "$options" "$BACKUP_DIR/.dump-error"
            ;;
        sqlite)
            local db
            db=$(env_value DB_DATABASE)
            [ -f "$db" ] || { warn "SQLite database $db not found; no backup taken."; return; }
            file="$BACKUP_DIR/$name.sqlite.gz"
            gzip -c "$db" > "$file.part"
            ;;
        *)
            warn "No backup for the $driver database driver."
            return
            ;;
    esac
    mv "$file.part" "$file"
    chmod 600 "$file"
    say "Database backed up to $file ($(du -h "$file" | cut -f1))"
    # Keep the newest BACKUPS files.
    ls -1t "$BACKUP_DIR" | grep -E '\.(sql|sqlite)\.gz$' | tail -n +"$((BACKUPS + 1))" | while read -r old; do rm -f "$BACKUP_DIR/$old"; done
}

# ---------------------------------------------------------------- deploy

deploy() {
    find_php; check_php; lock; init_dirs; init_env; find_composer

    git -C "$REPO_DIR" rev-parse --git-dir >/dev/null 2>&1 || die "$REPO_DIR is not a git clone."
    say "Fetching $BRANCH"
    git -C "$REPO_DIR" fetch --quiet origin "$BRANCH"
    local commit release name previous
    commit=$(git -C "$REPO_DIR" rev-parse "origin/$BRANCH")
    name="$(date +%Y%m%d-%H%M%S)"
    release="$RELEASES/$name"
    previous=$(live_release)

    # Remove a half-built release if anything fails before the switch.
    BUILDING="$release"
    trap 'if [ -n "${BUILDING:-}" ]; then warn "Deploy failed; the live site was not touched."; rm -rf "$BUILDING"; log_line "failed  ${commit:-unknown}"; fi' EXIT

    say "Building release $name from ${commit:0:7}"
    mkdir -p "$release"
    git -C "$REPO_DIR" archive "$commit" | tar -x -C "$release"
    echo "$commit" > "$release/REVISION"
    [ -f "$release/public/build/manifest.json" ] || die "public/build is not committed. Run npm run build and commit it."
    rm -f "$release/public/hot"

    init_storage "$release"
    rm -rf "$release/storage"
    ln -s "$SHARED/storage" "$release/storage"
    ln -s "$SHARED/.env" "$release/.env"
    ln -s ../storage/app/public "$release/public/storage"
    mkdir -p "$release/bootstrap/cache"

    say "Installing PHP packages"
    (cd "$release" && $COMPOSER install --no-dev --prefer-dist --optimize-autoloader --classmap-authoritative \
        --no-interaction --no-progress --quiet)

    say "Checking the new release boots"
    artisan "$release" about --only=environment >/dev/null

    if [ -n "$previous" ] && [ "${SKIP_BACKUP:-0}" != "1" ]; then
        backup_database "$name-before"
    fi

    say "Migrating the database"
    # --isolated locks through the cache_locks table, which exists only after the first migrate.
    if [ -n "$previous" ]; then artisan "$release" migrate --force --isolated; else artisan "$release" migrate --force; fi
    if [ -z "$previous" ] || [ "${SEED:-0}" = "1" ]; then
        say "Seeding roles, taxonomy, minerals, Uganda's locations and, with APP_DEMO=true, demo data (safe to repeat)"
        artisan "$release" db:seed --force
    else
        # New permissions in a release reach the roles whose defaults include them (D-19).
        artisan "$release" db:seed --class=RolesAndPermissionsSeeder --force
    fi

    say "Caching config, routes, views and events"
    artisan "$release" optimize >/dev/null

    BUILDING=""
    say "Going live"
    switch_to "$release"
    artisan "$CURRENT" queue:restart >/dev/null 2>&1 || true

    if ! health_check; then
        if [ -n "$previous" ]; then
            warn "The site did not answer on /up; switching back to $previous."
            switch_to "$RELEASES/$previous"
            rm -rf "$release" # it never served the site; the logs are in shared/storage
            log_line "rolled back  $name  ${commit:0:7}  (site did not answer)"
            die "Deploy of ${commit:0:7} rolled back. See $SHARED/storage/logs/. The database backup is in $BACKUP_DIR."
        fi
        warn "The site did not answer on /up. Check the domain points here ($SELF link-public …) and the log."
    fi

    prune "$name" "$previous"
    # Compiled views of releases that are gone pile up in the shared storage.
    find "$SHARED/storage/framework/views" -type f -name '*.php' -mtime +14 -delete 2>/dev/null || true
    log_line "live  $name  ${commit:0:7}"
    say "Live: $name (${commit:0:7})"
    update_repository "$commit"
    [ -n "$previous" ] || first_run
}

# Bring the clone's files (this script included) up to the deployed commit, so
# the next run uses the newest deploy.sh. Bash keeps reading the old copy.
update_repository() {
    if [ -n "$(git -C "$REPO_DIR" status --porcelain --untracked-files=no)" ]; then
        warn "$REPO_DIR has local changes, so it was left as it is. Deploys still use origin/$BRANCH."
        return
    fi
    git -C "$REPO_DIR" checkout --quiet -B "$BRANCH" "$1" 2>/dev/null || warn "Could not update $REPO_DIR to ${1:0:7}."
}

health_check() {
    local url
    url="$(env_value APP_URL | sed 's:/*$::')"
    [ -n "$url" ] && command -v curl >/dev/null 2>&1 || return 0
    # PHP may keep the old path for a moment after the switch; give it a few tries.
    for _ in 1 2 3 4 5; do
        curl -fs -o /dev/null --max-time 15 "$url/up" && return 0
        sleep 3
    done
    return 1
}

# Delete releases beyond KEEP, but never the live one or the one it replaced:
# PHP caches resolved paths (realpath_cache_ttl, 120 s by default), so requests
# can still run the replaced release for a while after the switch.
prune() {
    local live="$1" replaced="$2" old
    for old in $(ls -1 "$RELEASES" | sort -r | tail -n +"$((KEEP + 1))"); do
        [ "$old" = "$live" ] || [ "$old" = "$replaced" ] && continue
        rm -rf "${RELEASES:?}/$old"
    done
}

# ---------------------------------------------------------------- other commands

rollback() {
    find_php; lock
    local live target restore
    live=$(live_release)
    [ -n "$live" ] || die "Nothing is live yet."
    # The newest release older than the live one that deploy.log says went live.
    target=$(ls -1 "$RELEASES" | sort -r | awk -v live="$live" 'found { print } $0 == live { found = 1 }' | while read -r r; do
        grep -qE "  live  $r  " "$APP_DIR/deploy.log" 2>/dev/null && { echo "$r"; break; }
    done)
    [ -n "$target" ] || die "No earlier release that served the site to go back to."
    switch_to "$RELEASES/$target"
    artisan "$CURRENT" queue:restart >/dev/null 2>&1 || true
    log_line "rollback  $target  (was $live)"
    say "Live: $target (was $live)"
    warn "Only the code went back. If $live changed the database, either undo its migrations with its own code:"
    warn "  cd $RELEASES/$live && $PHP artisan migrate:rollback --force"
    restore=$(ls -1 "$BACKUP_DIR" 2>/dev/null | grep "^$live-before" | head -n1 || true)
    if [ -n "$restore" ]; then
        warn "or restore the backup taken just before it (this loses anything saved since):"
        case "$restore" in
            *.sql.gz) warn "  gunzip < $BACKUP_DIR/$restore | mysql -u $(env_value DB_USERNAME) -p $(env_value DB_DATABASE)" ;;
            *) warn "  gunzip -c $BACKUP_DIR/$restore > $(env_value DB_DATABASE)" ;;
        esac
    fi
}

releases() {
    local live r
    live=$(live_release)
    for r in $(ls -1 "$RELEASES" 2>/dev/null | sort -r); do
        printf '%s %s  %s\n' "$([ "$r" = "$live" ] && echo '*' || echo ' ')" "$r" "$(cut -c1-7 "$RELEASES/$r/REVISION" 2>/dev/null)"
    done
}

link_public() {
    local target="${1:-}"
    [ -n "$target" ] || die "Usage: $SELF link-public ~/domains/example.com/public_html"
    [ -L "$CURRENT" ] || die "Deploy once before linking public_html."
    if [ -L "$target" ]; then
        rm "$target"
    elif [ -e "$target" ]; then
        local moved
        moved="$BACKUP_DIR/public_html-$(date +%Y%m%d-%H%M%S)"
        mkdir -p "$BACKUP_DIR"
        mv "$target" "$moved"
        say "Moved the old $target to $moved"
    fi
    # current/public, not current: only the public folder may be reachable from the web.
    ln -s "$CURRENT/public" "$target"
    say "$target → $CURRENT/public"
}

cron() {
    find_php
    PHP="$(command -v "$PHP")" # cron jobs don't load your shell's PATH
    cat <<EOF
Add in hPanel → Advanced → Cron Jobs (every minute, "Custom"):

  * * * * * cd $CURRENT && $PHP artisan schedule:run >> /dev/null 2>&1
  * * * * * cd $CURRENT && $PHP artisan queue:work --stop-when-empty --max-time=55 --tries=3 >> /dev/null 2>&1

The first runs the daily jobs (data retention, export clean-up). The second
works through queued jobs (background exports, emails) without Supervisor.
EOF
}

main() {
    case "${1:-deploy}" in
        deploy) deploy ;;
        rollback) rollback ;;
        releases) releases ;;
        backup) lock; init_dirs; backup_database "manual-$(date +%Y%m%d-%H%M%S)" ;;
        link-public) link_public "${2:-}" ;;
        cron) cron ;;
        setup) find_php; init_dirs; setup all ;;
        github-key) github_key ;;
        php) php_command "${2:-}" ;;
        *) die "Unknown command: $1 (deploy, setup, php, github-key, rollback, releases, backup, link-public, cron)" ;;
    esac
}

# All on one line, so bash has read it before a deploy updates this file.
main "$@"; exit $?
