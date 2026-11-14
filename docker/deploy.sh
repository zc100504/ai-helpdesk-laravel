#!/usr/bin/env bash
# Bantu Desa — server-side deploy step (docs/deployment.md "Continuous delivery").
#
# Runs on the GCP VM. The GitHub Actions deploy key can run THIS SCRIPT ONLY:
# its line in ~helpdesk_desapunggul/.ssh/authorized_keys2 is
#   restrict,command="/opt/bantu-desa/deploy.sh" ssh-ed25519 AAAA... github-actions-deploy@bantu-desa
# so whatever the workflow sends arrives as $SSH_ORIGINAL_COMMAND and is checked below.
# The copy that runs is /opt/bantu-desa/deploy.sh, installed by hand (outside the
# repos), so a push cannot change what the key is allowed to do. After editing this
# file in the repo, copy it to the VM again (deployment.md, "Continuous delivery").
#
# Accepted commands:
#   laravel <40-char commit>  pull ai-helpdesk-laravel to that commit, rebuild web + scheduler
#   rag <40-char commit>      pull ai-helpdesk-rag to that commit, rebuild rag
#   check                     health checks only, changes nothing
#
# The commit must be the current origin/main (the one CI checked). If the new
# containers fail their health checks, the repo goes back to the previous commit
# and is rebuilt, and the run fails. Migrations are NOT run (dev PC and live site
# share one Supabase database — run them by hand, see deployment.md section 8).
set -euo pipefail

BASE=/opt/bantu-desa
COMPOSE_DIR=$BASE/ai-helpdesk-laravel
LOG=$BASE/deploy.log
PUBLIC_URL=https://bantudesa.dpdns.org/up

log() { echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) $*" | tee -a "$LOG"; }
fail() { log "FAILED: $*"; exit 1; }

# ---- parse + validate the request ---------------------------------------
REQUEST="${SSH_ORIGINAL_COMMAND:-$*}"
read -r TARGET SHA EXTRA <<< "$REQUEST" || true
TARGET=${TARGET:-}; SHA=${SHA:-}; EXTRA=${EXTRA:-}

case "$TARGET" in
  laravel) REPO=ai-helpdesk-laravel; SERVICES=(web scheduler) ;;
  rag)     REPO=ai-helpdesk-rag;     SERVICES=(rag) ;;
  check)   REPO="" ;;
  *)       echo "refused: expected 'laravel <commit>', 'rag <commit>' or 'check'" >&2; exit 2 ;;
esac
if [[ -n "$REPO" && ! "$SHA" =~ ^[0-9a-f]{40}$ ]]; then
  echo "refused: commit must be a full 40-character hash" >&2; exit 2
fi
if [[ -n "$EXTRA" || ( "$TARGET" == check && -n "$SHA" ) ]]; then
  echo "refused: unexpected extra arguments" >&2; exit 2
fi

# One deploy at a time
exec 9>/tmp/bantu-desa-deploy.lock
flock -n 9 || { echo "refused: another deploy is running" >&2; exit 3; }

# ---- health checks ---------------------------------------------------------
retry() { # retry <tries> <sleep> <command...>
  local tries=$1 pause=$2; shift 2
  for ((i = 1; i <= tries; i++)); do "$@" >/dev/null 2>&1 && return 0; sleep "$pause"; done
  return 1
}
rag_ok() { curl -fsS --max-time 5 http://127.0.0.1:8001/predict/health | grep -q '"status":"ok"'; }

service_running() { [[ "$(cd "$COMPOSE_DIR" && docker compose ps --format '{{.State}}' "$1")" == running ]]; }

health() {
  # The rebuilt containers themselves (e.g. scheduler, which has no healthcheck)
  local s
  for s in ${SERVICES[@]+"${SERVICES[@]}"}; do
    retry 15 2 service_running "$s" || { log "$s is not running"; return 1; }
    log "check: $s running"
  done
  retry 30 2 curl -fsS --max-time 5 http://127.0.0.1/up || { log "web /up not answering"; return 1; }
  log "check: web /up 200"
  retry 60 3 rag_ok || { log "rag /predict/health not ok"; return 1; }
  log "check: rag /predict/health ok"
  service_running cloudflared || { log "cloudflared not running"; return 1; }
  log "check: cloudflared running"
  retry 10 3 curl -fsS --max-time 10 "$PUBLIC_URL" || { log "public $PUBLIC_URL not answering"; return 1; }
  log "check: public $PUBLIC_URL 200"
}

if [[ "$TARGET" == check ]]; then
  log "check requested"
  health || fail "health check"
  log "OK: all checks pass"
  exit 0
fi

# ---- deploy --------------------------------------------------------------
cd "$BASE/$REPO"
[[ "$(git rev-parse --abbrev-ref HEAD)" == main ]] || fail "$REPO is not on main (manual rollback in place?)"
[[ -z "$(git status --porcelain)" ]] || fail "$REPO has local changes"

git fetch --quiet origin main
REMOTE=$(git rev-parse origin/main)
[[ "$REMOTE" == "$SHA" ]] || fail "$REPO origin/main is ${REMOTE:0:7}, not ${SHA:0:7} (pushed again since?) — run the workflow again"

OLD=$(git rev-parse HEAD)
if [[ "$OLD" == "$SHA" ]]; then
  log "$REPO already at ${SHA:0:7}: nothing to rebuild, checking health"
  health || fail "health check"
  log "OK: $REPO ${SHA:0:7} live"
  exit 0
fi

log "deploy $REPO ${OLD:0:7} -> ${SHA:0:7} (services: ${SERVICES[*]})"
git merge --ff-only --quiet "$SHA" || fail "$REPO cannot fast-forward to ${SHA:0:7}"

rebuild() {
  # --no-deps: a Laravel deploy must not restart rag (30 s model load, in-memory jobs).
  # No --wait: compose then fails on purpose-built containers without a healthcheck
  # (scheduler) even when everything runs — found on the first real run, DO10.
  # health() below waits instead (containers running + /up + rag health + tunnel).
  (cd "$COMPOSE_DIR" && docker compose --profile tunnel up -d --build --no-deps "${SERVICES[@]}")
}

if rebuild && health; then
  docker image prune -f >/dev/null 2>&1 || true   # old dangling images (disk)
  log "OK: $REPO ${SHA:0:7} live"
  exit 0
fi

log "new version unhealthy: rolling $REPO back to ${OLD:0:7}"
git reset --hard --quiet "$OLD"
if rebuild && health; then
  fail "$REPO ${SHA:0:7} failed its checks; rolled back to ${OLD:0:7}, which is live again"
fi
fail "$REPO ${SHA:0:7} failed and the rollback to ${OLD:0:7} is ALSO unhealthy — check the VM now"
