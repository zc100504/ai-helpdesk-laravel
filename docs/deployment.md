# Deployment — Bantu Desa (Docker on one GCP VM)

How the two repos run in production, and how CI checks them. Target: one
Google Cloud **Compute Engine** VM running Docker Compose; Cloudflare goes in
front of it (DNS proxy, SSL, WAF, Turnstile).

## What runs where

| Container   | Image (Dockerfile)                | Does                                                    | Port |
|-------------|-----------------------------------|---------------------------------------------------------|------|
| `web`       | `ai-helpdesk-laravel/Dockerfile`  | Laravel on PHP 8.2 + Apache, serves `public/`           | 80 (public) |
| `scheduler` | same image                        | `php artisan schedule:work` → `sla:notify` every 15 min | — |
| `rag`       | `ai-helpdesk-rag/Dockerfile`      | FastAPI: Sari, `/summarise`, `/predict`, retrain, Drive | 8001 (VM only) |

- Database: **Supabase** (not a container). Both apps use the session pooler URL from their `.env`.
- Laravel reaches the Python service at `http://rag:8001` (set in `docker-compose.yml`, overrides the `.env`).
- No queue worker is needed: nothing is queued (the resolution sync runs after the response, in-process).
- The Python service runs **one** worker on purpose: models, retrain jobs and sync jobs live in memory.
  It loads the models right after start-up (`PRELOAD_MODELS=1`), because a cold
  load takes longer than Laravel's 30 s wait for `/predict`.

## Why these choices

- **Compute Engine VM, not Cloud Run.** Cloud Run stops idle containers: every
  wake-up would repeat the 30–60 s model load, in-memory retrain/sync jobs would
  vanish, and the scheduler would need Cloud Scheduler. One VM with Compose is
  simpler and behaves like the local setup.
- **Region asia-northeast3 (Seoul)** — next to Supabase (ap-northeast-2, Seoul).
  Every page runs several database queries, so app ↔ database distance matters
  more than user ↔ app distance. Cloudflare's network serves villagers in Bali.
- **e2-medium (2 vCPU, 4 GB) at minimum.** The Python container uses ~2 GB with
  all three models loaded. Pick **e2-standard-2 (8 GB)** if you will run
  retraining on the server (training needs far more memory than serving).

Cost (roughly, Seoul): e2-medium ≈ US$30–35/month, 30 GB disk ≈ US$3/month — the
US$300 / 90-day free-trial credit covers it. Set a budget alert (Billing →
Budgets & alerts) so nothing runs on after the credit ends.

## 1. Create the VM (Google Cloud console)

1. New project (e.g. `bantu-desa`), billing account with the free-trial credit.
2. **Compute Engine → VM instances → Create instance**
   - Name `bantu-desa`, region **asia-northeast3**, zone `asia-northeast3-a`
   - Machine: **e2-medium** (or e2-standard-2)
   - Boot disk: **Ubuntu 24.04 LTS**, balanced persistent disk, **30 GB**
   - Firewall: tick **Allow HTTP traffic** and **Allow HTTPS traffic**
3. **VPC network → IP addresses**: change the VM's external IP from Ephemeral to
   **Static** (so the domain/Cloudflare record never breaks).
4. Do **not** add a firewall rule for 8001 — the Python service is VM-internal.

Connect with the **SSH** button in the console, or from your PC:

```bash
gcloud compute ssh bantu-desa --zone asia-northeast3-a
```

## 2. Prepare the VM

```bash
# Docker + Compose
sudo apt-get update && sudo apt-get install -y docker.io docker-compose-v2
sudo usermod -aG docker $USER          # then exit and SSH in again

# 2 GB swap: a safety net for the 4 GB machine during image builds
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile
sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

## 3. Code, secrets and models

Folder layout on the VM:

```
/opt/bantu-desa/
├── ai-helpdesk-laravel/          git clone
│   ├── .env                      production values (never committed)
│   └── docker-compose.yml
└── ai-helpdesk-rag/              git clone
    ├── .env                      Gemini key, SUPABASE_DB_URL, GOOGLE_DRIVE_FOLDER_ID …
    ├── models/                   copied from your PC (not in git)
    ├── data/                     training_data.csv is in git; caches are created
    └── secrets/                  service-account.json, drive-token.json (not in git)
```

```bash
sudo mkdir -p /opt/bantu-desa && sudo chown $USER /opt/bantu-desa
cd /opt/bantu-desa
git clone https://github.com/zc100504/ai-helpdesk-laravel.git
git clone https://github.com/zc100504/ai-helpdesk-rag.git
mkdir -p ai-helpdesk-rag/secrets
```

Both repos are private: clone with a GitHub personal access token (read-only,
"Contents: Read") or a deploy key.

Copy the files that are not in git **from your PC** (run in the project folder):

```bash
gcloud compute scp .env bantu-desa:/opt/bantu-desa/ai-helpdesk-laravel/.env --zone asia-northeast3-a
```

and the same way for `ai-helpdesk-rag/.env`, `service-account.json` and
`scripts/drive-token.json` (→ `ai-helpdesk-rag/secrets/`), plus the models.
Only these model files are used at runtime (~1 GB):

- `champion_finetune.json` + the `.pt` file it names (category)
- `champion_priority_finetune.json` + the `.pt` file it names (priority)
- `triage_model.joblib` (PIC)

The other `.pt` files are old experiments (7.5 GB in total) — don't copy them.

The rag container runs as uid 1000. If retrain or Drive sync can't write:
`sudo chown -R 1000:1000 ai-helpdesk-rag/models ai-helpdesk-rag/data`.

### Laravel `.env` for production (differences from local)

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<your domain>
LOG_LEVEL=warning
MAIL_MAILER=smtp            # + the Gmail SMTP block from CLAUDE.md
```

Keep `DB_*` (Supabase), `SESSION_DRIVER=database`, `CACHE_STORE=database`.
`RAG_SERVICE_URL` and `LOG_CHANNEL` are set by `docker-compose.yml`.

## 4. Build and start

```bash
cd /opt/bantu-desa/ai-helpdesk-laravel
docker compose up -d --build           # first build downloads ~3 GB (torch)
docker compose ps                      # web + rag become "healthy"
```

The rag container reports healthy before the models finish loading; watch for
`[ML] Models warmed up` in `docker compose logs rag` before testing a report.

## Updating

```bash
cd /opt/bantu-desa/ai-helpdesk-rag && git pull
cd /opt/bantu-desa/ai-helpdesk-laravel && git pull
docker compose up -d --build
```

Database migrations never run by themselves (the database is the real
Supabase one). When a release adds one:

```bash
docker compose run --rm web php artisan migrate --force
```

## Checking it

```bash
docker compose ps                                  # STATUS should say (healthy)
curl -fsS http://127.0.0.1/up                      # Laravel
curl -fsS http://127.0.0.1:8001/                   # Python service
curl -fsS http://127.0.0.1:8001/predict/health     # all three model files found?
docker compose logs -f web rag scheduler
```

## Before going live (checklist)

- [ ] `APP_DEBUG=false`, `APP_ENV=production` in the Laravel `.env`
- [ ] Real mail settings (password reset emails)
- [ ] `/predict/health` says `"status": "ok"`, logs show `Models warmed up`
- [ ] Static external IP reserved; budget alert set
- [ ] Domain + Cloudflare in front (DNS proxy, SSL, WAF, Turnstile) — and
      Laravel must trust Cloudflare's IP ranges first (`bootstrap/app.php`
      trustProxies), or rate limits and audit-log IPs see Cloudflare's IP
- [ ] Only 80/443 (and SSH) reachable — no firewall rule for 8001

## Continuous integration (GitHub Actions)

Each repo has `.github/workflows/ci.yml`, run on every push / pull request to `main`:

| Repo | Jobs |
|------|------|
| ai-helpdesk-laravel | PHPUnit on Postgres 16 (same throwaway DB as local tests) · `npm run build` · Docker image builds and answers `/up` |
| ai-helpdesk-rag     | pytest (Gemini/Supabase/Drive faked, CPU torch) · Docker image builds and answers `/` (main only — large image) |

Test reports (JUnit XML) are attached to each run as artifacts. CI never
deploys and never reaches Supabase.

## Local image builds (Windows dev PC)

Docker Hub downloads fail on the dev network, so every `FROM` uses
`mirror.gcr.io/library/…` (Google's mirror of the same official images).

```bash
docker build -t bantu-desa-web:local .                       # in ai-helpdesk-laravel
docker build -t bantu-desa-rag:local ../ai-helpdesk-rag
```

Model loading is much slower locally (Docker Desktop reads `models/` through
the Windows folder share — minutes, not seconds); on the VM the files are on
local disk.
