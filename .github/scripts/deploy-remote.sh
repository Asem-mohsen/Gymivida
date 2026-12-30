#!/usr/bin/env bash
# Remote deploy script for the marketing site, gymivida.pyraven.com (GYM-142).
# Same approach as the core platform's script.
#
# Executed ON THE PRODUCTION SERVER over SSH by .github/workflows/deploy.yaml:
#   ssh user@host 'bash -s -- <commit-sha> <site-folder>' < .github/scripts/deploy-remote.sh
#
# Guarantees:
#   - deploys exactly the commit that passed CI (no unpinned "git pull")
#   - takes a gzip'd mysqldump before migrations
#   - the site is always brought back up (EXIT trap), even when a step fails
#   - never prints secrets (DB password goes through a 0600 temp defaults file)
set -euo pipefail

DEPLOY_SHA="${1:?usage: deploy-remote.sh <commit-sha> <site-folder>}"
APP_DIR="${2:?usage: deploy-remote.sh <commit-sha> <site-folder>}"
BACKUP_ROOT="${HOME}/backups/databases"
DEPLOY_BRANCH="main"
PHP_BIN="$(command -v php)"
COMPOSER_BIN="$(command -v composer)"

if ! [[ "$DEPLOY_SHA" =~ ^[0-9a-f]{40}$ ]]; then
  echo "ERROR: expected a full 40-char commit SHA, got '${DEPLOY_SHA}'" >&2
  exit 1
fi

cd "$APP_DIR"
# The old workflow did this on every deploy; the folder may belong to another user.
git config --global --get-all safe.directory | grep -qxF "$APP_DIR" || git config --global --add safe.directory "$APP_DIR"

artisan() { "$PHP_BIN" artisan "$@"; }

# Read a single KEY=value from .env without sourcing it (values may contain shell metacharacters).
env_value() {
  local line
  line="$(grep -E "^${1}=" .env | tail -n 1 || true)"
  line="${line#*=}"
  line="${line%$'\r'}"
  line="${line#\"}"; line="${line%\"}"
  line="${line#\'}"; line="${line%\'}"
  printf '%s' "$line"
}

MYSQL_DEFAULTS_FILE=""
APP_IS_DOWN=0
CODE_CHANGED=0     # set once the working tree starts moving to DEPLOY_SHA
MIGRATED=0         # set once migrations have run against the database
PREVIOUS_SHA=""

# On failure before migrations: put the previous release back (code + vendor) and bring the site up.
# On failure after migrations: the schema may be ahead of the old code, so stay in maintenance and
# say how to restore. Never leave a half-checked-out tree serving traffic.
rollback_code() {
  echo "-> Rolling code back to ${PREVIOUS_SHA}..." >&2
  git reset --hard "$PREVIOUS_SHA" \
    && "$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --prefer-dist \
    && artisan optimize:clear
}

cleanup() {
  local rc=$?
  [[ -n "$MYSQL_DEFAULTS_FILE" ]] && rm -f "$MYSQL_DEFAULTS_FILE"
  if [[ "$rc" != "0" && "$CODE_CHANGED" == "1" ]]; then
    if [[ "$MIGRATED" == "1" ]]; then
      echo "DEPLOY FAILED after migrations. Site LEFT IN MAINTENANCE MODE on purpose." >&2
      echo "Fix forward and redeploy, or restore ${BACKUP_FILE:-<backup>} and reset to ${PREVIOUS_SHA}, then 'php artisan up'." >&2
      APP_IS_DOWN=0
    elif ! rollback_code; then
      echo "ROLLBACK FAILED. Site LEFT IN MAINTENANCE MODE. Previous release: ${PREVIOUS_SHA}." >&2
      APP_IS_DOWN=0
    fi
  fi
  if [[ "$APP_IS_DOWN" == "1" ]]; then
    echo "-> Bringing application back up (exit code ${rc})..."
    artisan up || echo "WARNING: 'artisan up' failed - remove storage/framework/down manually!" >&2
  fi
  if [[ "$rc" != "0" ]]; then
    echo "DEPLOY FAILED (exit ${rc}) at commit ${DEPLOY_SHA}. Pre-deploy DB backup: ${BACKUP_FILE:-<none taken>}" >&2
  fi
  exit "$rc"
}
trap cleanup EXIT

# ---------------------------------------------------------------- pre-flight (site still up)
DEPLOY_USER="$(id -un)"
SITE_OWNER="$(stat -c %U "$APP_DIR")"   # root may deploy into another user's folder
NOT_OWNED="$(find . -path ./storage -prune -o -path ./node_modules -prune -o ! -user "$DEPLOY_USER" -print 2>/dev/null | head -n 5)"
if [[ "$DEPLOY_USER" != root && -n "$NOT_OWNED" ]]; then
  echo "ERROR: files in ${APP_DIR} not owned by ${DEPLOY_USER} (git/composer could not replace them), e.g.:" >&2
  echo "$NOT_OWNED" >&2
  echo "Give them back to ${DEPLOY_USER} (chown). Site untouched." >&2
  exit 1
fi
if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
  echo "WARNING: tracked files were modified on the server; they will be overwritten by the deploy:" >&2
  git status --porcelain --untracked-files=no | head -n 10 >&2
fi
if ! artisan --version >/dev/null 2>&1; then
  echo "ERROR: 'php artisan' does not run on the current release; fix the server state first. Site untouched." >&2
  exit 1
fi

if [[ -z "$(env_value ADMIN_PANEL_EMAILS)" ]]; then
  echo "ERROR: ADMIN_PANEL_EMAILS is not set in .env; nobody could open the admin panel. Site untouched." >&2
  exit 1
fi

echo "-> Fetching ${DEPLOY_BRANCH} and verifying commit ${DEPLOY_SHA}..."
git fetch --prune origin "$DEPLOY_BRANCH"
git cat-file -e "${DEPLOY_SHA}^{commit}"
if ! git merge-base --is-ancestor "$DEPLOY_SHA" "origin/${DEPLOY_BRANCH}"; then
  echo "ERROR: ${DEPLOY_SHA} is not on origin/${DEPLOY_BRANCH}; refusing to deploy." >&2
  exit 1
fi
PREVIOUS_SHA="$(git rev-parse HEAD)"
echo "   current: ${PREVIOUS_SHA}"
echo "   target:  ${DEPLOY_SHA}"

echo "-> Entering maintenance mode..."
APP_IS_DOWN=1
artisan down --retry=60

# ---------------------------------------------------------------- DB backup
DB_CONNECTION="$(env_value DB_CONNECTION)"
BACKUP_FILE=""
if [[ "$DB_CONNECTION" == "mysql" || "$DB_CONNECTION" == "mariadb" ]]; then
  DB_DATABASE="$(env_value DB_DATABASE)"
  [[ -n "$DB_DATABASE" ]] || { echo "ERROR: DB_DATABASE missing in .env" >&2; exit 1; }
  # Same layout/naming as the panel's nightly backups:
  #   <root>/<db>/<YYYY-MM-DD>/<db>_<unix-ts>.sql.gz  (we add a _predeploy_<sha7> marker)
  BACKUP_DIR="${BACKUP_ROOT}/${DB_DATABASE}/$(date +%F)"
  BACKUP_FILE="${BACKUP_DIR}/${DB_DATABASE}_predeploy_${DEPLOY_SHA:0:7}_$(date +%s).sql.gz"
  mkdir -p "$BACKUP_DIR"

  MYSQL_DEFAULTS_FILE="$(mktemp)"
  chmod 600 "$MYSQL_DEFAULTS_FILE"
  {
    echo "[client]"
    echo "host=$(env_value DB_HOST)"
    DB_PORT="$(env_value DB_PORT)"
    [[ -n "$DB_PORT" ]] && echo "port=${DB_PORT}"
    echo "user=$(env_value DB_USERNAME)"
    printf 'password="%s"\n' "$(env_value DB_PASSWORD)"
  } > "$MYSQL_DEFAULTS_FILE"

  echo "-> Backing up database to ${BACKUP_FILE}..."
  mysqldump --defaults-extra-file="$MYSQL_DEFAULTS_FILE" \
    --single-transaction --quick --routines --triggers --no-tablespaces \
    "$DB_DATABASE" | gzip -c > "$BACKUP_FILE"
  gzip -t "$BACKUP_FILE"
  rm -f "$MYSQL_DEFAULTS_FILE"; MYSQL_DEFAULTS_FILE=""
  echo "   backup size: $(du -h "$BACKUP_FILE" | cut -f1)"
else
  echo "ERROR: DB_CONNECTION='${DB_CONNECTION}' - refusing to migrate without a backup." >&2
  exit 1
fi

# ---------------------------------------------------------------- code
echo "-> Checking out ${DEPLOY_SHA}..."
CODE_CHANGED=1
git checkout -f "$DEPLOY_BRANCH"
git reset --hard "$DEPLOY_SHA"

echo "-> Installing composer dependencies..."
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --prefer-dist

echo "-> Running migrations..."
MIGRATED=1
artisan migrate --force

echo "-> Optimizing Laravel..."
artisan optimize:clear
artisan optimize

echo "-> Fixing permissions..."
# As root, hand new files to the site's user; otherwise only our own: the process manager may own some logs.
if [[ "$DEPLOY_USER" == root && "$SITE_OWNER" != root ]]; then
  chown -R "${SITE_OWNER}:" "$APP_DIR"
fi
find storage bootstrap/cache -user "$DEPLOY_USER" ! -type l -exec chmod 775 {} +

echo "-> Terminating Horizon (supervisord restarts it on the new code)..."
artisan horizon:terminate || echo "WARNING: Horizon was not told to restart." >&2

echo "-> Writing the sitemap..."
artisan sitemap:generate || echo "WARNING: the sitemap was not written; the committed one is served." >&2

echo "-> Leaving maintenance mode..."
artisan up
APP_IS_DOWN=0

echo "Deployed ${DEPLOY_SHA} (was ${PREVIOUS_SHA}). Backup: ${BACKUP_FILE}"
