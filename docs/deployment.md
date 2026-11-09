# Deployment — Bantu Desa (Docker on one server)

How the two repos run in production, and how CI checks them. Written for an
AWS EC2 Ubuntu server; Cloudflare comes on top of this at deployment time.

## What runs where

| Container   | Image (Dockerfile)                | Does                                                    | Port |
|-------------|-----------------------------------|---------------------------------------------------------|------|
| `web`       | `ai-helpdesk-laravel/Dockerfile`  | Laravel on PHP 8.2 + Apache, serves `public/`           | 80 (public) |
| `scheduler` | same image                        | `php artisan schedule:work` → `sla:notify` every 15 min | — |
| `rag`       | `ai-helpdesk-rag/Dockerfile`      | FastAPI: Sari, `/summarise`, `/predict`, retrain, Drive | 8001 (server only) |

- Database: **Supabase** (not a container). Both apps use the session pooler URL from their `.env`.
- Laravel reaches the Python service at `http://rag:8001` (set in `docker-compose.yml`, overrides the `.env`).
- No queue worker is needed: nothing is queued (the resolution sync runs after the response, in-process).
- The Python service runs **one** worker on purpose: models, retrain jobs and sync jobs live in memory.

## Server size

The Python container loads two fine-tuned IndoBERT models plus the frozen
IndoBERT for the PIC model (CPU, ~2–3 GB RAM when warm). Laravel + Apache need
little. Use at least **4 GB RAM** (e.g. `t3.medium`); `t3.micro`/`t3.small` will
run out of memory on the first `/predict`. Disk: ~6 GB for the images + the
models you copy (only ~1 GB of `models/` is used at runtime).

## Folder layout on the server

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

Copy only what the service uses from `models/` (scp from your PC):

- `champion_finetune.json` + the `.pt` file it names (category)
- `champion_priority_finetune.json` + the `.pt` file it names (priority)
- `triage_model.joblib` (PIC)

The other `.pt` files are old experiments (7.5 GB in total) and are not needed.

## First deployment

```bash
# 1. Docker
sudo apt-get update && sudo apt-get install -y docker.io docker-compose-v2
sudo usermod -aG docker $USER        # log out and in again

# 2. Code
sudo mkdir -p /opt/bantu-desa && sudo chown $USER /opt/bantu-desa
cd /opt/bantu-desa
git clone https://github.com/zc100504/ai-helpdesk-laravel.git
git clone https://github.com/zc100504/ai-helpdesk-rag.git

# 3. Secrets + models (from your PC, e.g. scp) — see the layout above
#    ai-helpdesk-laravel/.env, ai-helpdesk-rag/.env,
#    ai-helpdesk-rag/models/…, ai-helpdesk-rag/secrets/…

# 4. Build and start
cd ai-helpdesk-laravel
docker compose up -d --build
docker compose ps                    # web + rag should become "healthy"
```

The rag container runs as uid 1000. If retrain or Drive sync can't write,
`sudo chown -R 1000:1000 ../ai-helpdesk-rag/models ../ai-helpdesk-rag/data`.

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
docker compose ps                         # STATUS should say (healthy)
curl -fsS http://127.0.0.1/up             # Laravel
curl -fsS http://127.0.0.1:8001/          # Python service
curl -fsS http://127.0.0.1:8001/predict/health   # all three model files found?
docker compose logs -f web rag scheduler
```

## Before going live (checklist)

- [ ] `APP_DEBUG=false`, `APP_ENV=production` in the Laravel `.env`
- [ ] Real mail settings (password reset emails)
- [ ] `/predict/health` says `"status": "ok"`
- [ ] Domain + Cloudflare in front (DNS proxy, SSL, WAF, Turnstile) — and
      Laravel must trust Cloudflare's IP ranges first (`bootstrap/app.php`
      trustProxies), or rate limits and audit-log IPs see Cloudflare's IP
- [ ] Only ports 80/443 (and SSH) open in the EC2 security group — not 8001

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
