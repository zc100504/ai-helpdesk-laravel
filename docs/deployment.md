# Deployment — Bantu Desa

Everything needed to put Bantu Desa online and keep it running: one Google
Cloud VM running Docker Compose, reached only through Cloudflare Tunnel.
Follow the sections in order the first time.

## Changes from the original plan

Kept here so the report can explain them.

| Date | Change | Why |
|------|--------|-----|
| 2026-11-10 | **AWS EC2 → Google Cloud Compute Engine** | Free-trial credit (US$300 / 90 days) covers the 4 GB VM the models need (AWS free tier = t3.micro, too small); the project already uses Google (Gemini, Drive) |
| 2026-11-10 | **Region asia-northeast3 (Seoul)** | Next to Supabase (ap-northeast-2, Seoul): every page runs several DB queries, so app ↔ DB distance matters most. Cloudflare serves users in Bali |
| 2026-11-10 | **VM, not Cloud Run** | Cloud Run scales idle containers to zero: every wake-up repeats the 30–60 s model load and in-memory retrain/sync jobs are lost |
| 2026-11-10 | **Cloudflare Tunnel instead of open HTTP/HTTPS ports** | No inbound web port on the VM at all (only SSH), no origin certificate to manage, nobody can bypass Cloudflare by finding the VM's IP |
| 2026-11-10 | **Laravel trusts the tunnel's forwarded headers** (`bootstrap/app.php`) | Otherwise every visitor shares one IP (rate limits lock everyone out, audit logs useless) and Laravel builds `http://` links on the `https://` site |
| 2026-11-10 | **Docker log size limits** (`docker-compose.yml`) | Docker keeps logs forever by default and would fill the disk |
| 2026-11-10 | **Python service loads its models at start-up** | A cold load (30 s – minutes) is longer than Laravel waits for `/predict` (30 s) |

## Architecture

```
Villager / staff browser
        │ HTTPS
        ▼
Cloudflare (DNS, SSL, WAF, rate limits)
        │ outbound tunnel, started from the VM
        ▼
GCP VM (asia-northeast3) ── Docker Compose ─────────────────────────────┐
│  cloudflared ──► web (Laravel, Apache :80) ──► rag (FastAPI :8001)    │
│                  scheduler (sla:notify every 15 min)                  │
└───────────────────────────┬──────────────────────────────┬────────────┘
                            ▼                              ▼
                 Supabase Postgres (Seoul)      Gemini API, Google Drive
```

| Container     | Image                             | Does |
|---------------|-----------------------------------|------|
| `web`         | `ai-helpdesk-laravel/Dockerfile`  | Laravel on PHP 8.2 + Apache |
| `scheduler`   | same image                        | `php artisan schedule:work` → `sla:notify` |
| `rag`         | `ai-helpdesk-rag/Dockerfile`      | Sari, `/summarise`, `/predict`, retrain, Drive sync — ONE worker (jobs + models in memory) |
| `cloudflared` | `cloudflare/cloudflared:2026.10.7`| The tunnel — the only way in from the internet (`tunnel` profile) |

`web` and `rag` are bound to `127.0.0.1` only (for checks on the VM). No
queue worker is needed. Supabase is not a container.

## 0. Accounts and costs (do these first)

| What | Cost | Notes |
|------|------|-------|
| Google Cloud project + billing | US$300 free credit, 90 days | e2-medium Seoul ≈ US$30–35/month + 30 GB disk ≈ US$3. **Set a budget alert** (Billing → Budgets & alerts, e.g. US$20) |
| Domain name | see below | Needed for a permanent `https://` address with Cloudflare |
| Cloudflare account | Free plan | DNS, SSL, WAF, tunnel — all free |
| Gmail app password | Free | For password-reset emails (section 4) |
| Supabase | Free plan works | **Free projects pause after ~1 week without activity** — open the dashboard and restore it if so, especially before a demo. Check what backups your plan includes |

### Domain options

- **Free for students:** the GitHub Student Developer Pack has included a free
  domain for one year (e.g. `.me` via Namecheap, `.tech` via get.tech). Check
  the current offer at education.github.com/pack with your HELP University email.
- **Cheap:** `.xyz` / `.site` / `.online` often cost US$1–3 for the first year
  (renewals cost more). Cloudflare Registrar sells `.com` at cost (~US$10/year).
- **The village's own domain:** if Desa Punggul already has a website domain,
  the village could point a subdomain (e.g. `bantu.<their domain>`) at the tunnel.
- **No domain yet (testing only):** a free *quick tunnel* gives a random
  `https://….trycloudflare.com` address — see section 6b. It changes on every
  restart and has no WAF/rules, so it is not for production.
- **Not suitable:** link shorteners like dub.co (they redirect links; they
  cannot serve a web app or be managed in Cloudflare).

## 1. Create the VM (Google Cloud console)

1. **Compute Engine → VM instances → Create instance**
   - Name `bantu-desa`, region **asia-northeast3**, zone `asia-northeast3-a`
   - Machine: **e2-medium** (2 vCPU, 4 GB). Pick **e2-standard-2 (8 GB)** if you
     will retrain models on the server (training needs much more memory)
   - Boot disk: **Ubuntu 24.04 LTS**, balanced persistent disk, **30 GB**
   - Firewall: leave **Allow HTTP** and **Allow HTTPS unticked** — the tunnel
     needs no inbound port. SSH (22) is open by default
2. A static external IP is **not** needed (the tunnel connects outwards).
3. Never add a firewall rule for 80, 443 or 8001.

Connect with the **SSH** button in the console, or from your PC
(`gcloud compute ssh bantu-desa --zone asia-northeast3-a`).

## 2. Prepare the VM

```bash
# Docker + Compose
sudo apt-get update && sudo apt-get install -y docker.io docker-compose-v2
sudo usermod -aG docker $USER          # then exit and SSH in again

# 2 GB swap: a safety net for the 4 GB machine during image builds
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile
sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab

# Automatic security updates (on by default in Ubuntu — check it says "1")
cat /etc/apt/apt.conf.d/20auto-upgrades
```

## 3. Code, secrets and models

```
/opt/bantu-desa/
├── ai-helpdesk-laravel/          git clone
│   ├── .env                      production values (section 4)
│   └── docker-compose.yml
└── ai-helpdesk-rag/              git clone
    ├── .env                      Gemini key, SUPABASE_DB_URL, GOOGLE_DRIVE_FOLDER_ID …
    ├── models/                   copied from your PC (not in git)
    ├── data/                     training_data.csv is in git; caches are created
    └── secrets/                  service-account.json, drive-token.json (not in git)
```

Both repos are private. Create a **fine-grained personal access token** on
GitHub (Settings → Developer settings): only these two repositories,
permission *Contents: Read-only*, with an expiry date. Use it as the password
when git asks:

```bash
sudo mkdir -p /opt/bantu-desa && sudo chown $USER /opt/bantu-desa
cd /opt/bantu-desa
git config --global credential.helper store      # remembers the read-only token for git pull
git clone https://github.com/zc100504/ai-helpdesk-laravel.git
git clone https://github.com/zc100504/ai-helpdesk-rag.git
mkdir -p ai-helpdesk-rag/secrets
```

Copy what is not in git **from your PC** (PowerShell or Git Bash, in
`C:\Users\zc\Final Year Project`):

```bash
gcloud compute scp ai-helpdesk-rag/.env bantu-desa:/opt/bantu-desa/ai-helpdesk-rag/.env --zone asia-northeast3-a
gcloud compute scp ai-helpdesk-rag/service-account.json ai-helpdesk-rag/scripts/drive-token.json bantu-desa:/opt/bantu-desa/ai-helpdesk-rag/secrets/ --zone asia-northeast3-a
gcloud compute scp ai-helpdesk-rag/models/champion_finetune.json ai-helpdesk-rag/models/champion_priority_finetune.json ai-helpdesk-rag/models/indobert_ft_run1_lr2e5.pt ai-helpdesk-rag/models/priority_indobert_pri_run1_lr2e5_b8.pt ai-helpdesk-rag/models/triage_model.joblib bantu-desa:/opt/bantu-desa/ai-helpdesk-rag/models/ --zone asia-northeast3-a
```

The two `.pt` names are the current champions — check `model_path` in the two
champion JSON files first. The other `.pt` files are old experiments (7.5 GB);
don't copy them. If `drive-token.json` doesn't exist yet, Drive uploads are
skipped and resolutions are still learned (see ai-helpdesk-rag CLAUDE.md).

The Laravel `.env` is written on the VM in section 4 (it differs from local).

The rag container runs as uid 1000. If retrain or Drive sync can't write:
`sudo chown -R 1000:1000 ai-helpdesk-rag/models ai-helpdesk-rag/data`.

## 4. Laravel production `.env`

Start from your local `.env` (copy it up the same way) and change:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<your domain>
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=helpdesk.desapunggul@gmail.com
MAIL_PASSWORD=<16-character Gmail app password>
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=helpdesk.desapunggul@gmail.com

CLOUDFLARE_TUNNEL_TOKEN=<from section 6>
```

Keep `APP_KEY` (never generate a new one: it would log everyone out and break
encrypted data), the Supabase `DB_*` values, `SESSION_DRIVER=database`,
`CACHE_STORE=database`. `RAG_SERVICE_URL` and `LOG_CHANNEL` are set by
`docker-compose.yml`.

**Gmail app password:** the Gmail account needs 2-Step Verification on → Google
Account → Security → *App passwords* → create one named "Bantu Desa" → paste
the 16 characters (no spaces) as `MAIL_PASSWORD`.

## 5. First start (without the tunnel) and checks

```bash
cd /opt/bantu-desa/ai-helpdesk-laravel
docker compose up -d --build           # first build downloads ~3 GB (torch)
docker compose ps                      # web + rag become "healthy"
docker compose logs rag | grep ML      # wait for: [ML] Models warmed up
curl -fsS http://127.0.0.1/up
curl -fsS http://127.0.0.1:8001/predict/health    # "status": "ok"
```

To look at the site in your own browser before the tunnel exists, forward a
port over SSH (from your PC) and open http://localhost:8080:

```bash
gcloud compute ssh bantu-desa --zone asia-northeast3-a -- -L 8080:127.0.0.1:80
```

No migrations are needed for the existing Supabase database. They never run by
themselves; when a release adds one: `docker compose run --rm web php artisan migrate --force`.

## 6. Cloudflare

### 6a. With a domain (production)

1. Cloudflare dashboard → **Add a site** → your domain → Free plan → change the
   domain's **nameservers** at the registrar to the two Cloudflare gives you
   (takes minutes to a few hours).
2. **SSL/TLS → Edge Certificates:** *Always Use HTTPS* on, *Minimum TLS
   Version* 1.2.
3. **Zero Trust → Networks → Tunnels → Create a tunnel** → type *Cloudflared* →
   name `bantu-desa` → choose *Docker* and copy only the **token** (the long
   string after `--token`) into the Laravel `.env` as `CLOUDFLARE_TUNNEL_TOKEN`.
4. In the tunnel → **Public hostname**: your domain (no path) → Service
   **HTTP**, URL **`web:80`**.
5. On the VM:

   ```bash
   docker compose --profile tunnel up -d
   docker compose logs cloudflared       # "Registered tunnel connection" ×4
   ```

6. Open `https://<your domain>` — log in as a villager and as staff.

### 6b. Without a domain (temporary testing only)

```bash
docker run --rm --network ai-helpdesk-laravel_default cloudflare/cloudflared:2026.10.7 \
  tunnel --no-autoupdate --url http://web:80
```

It prints a random `https://….trycloudflare.com` address that works until you
press Ctrl+C. Fine to show someone the site; not for real use.

### 6c. Protection rules (Free plan)

- **Security → WAF → Managed rules:** turn on the *Cloudflare Free Managed Ruleset*.
- **Security → Bots:** *Bot Fight Mode* on.
- **Security → WAF → Rate limiting rules** (1 free rule): e.g. URI path is in
  `/login`, `/register`, `/forgot-password`, `/admin/login` → more than 20
  requests per 10 seconds from one IP → Block for 10 seconds. (Laravel's own
  limits stay: login 5/min, chat 30/min, tickets 10/min.)
- **Turnstile** (CAPTCHA alternative) on register / login / forgot password
  needs a small code change — planned, not done yet.

## 7. Monitoring, backups, updates

- **Uptime alert:** Google Cloud → Monitoring → *Uptime checks* → HTTPS,
  `https://<your domain>/up`, every 5 minutes → alert by email.
- **Disk snapshots:** Compute Engine → *Snapshots* → *Create snapshot schedule*
  (daily, keep 7 days) and attach it to the VM's disk. Protects the models,
  `.env` files and secrets that exist only on the VM.
- **Database backup before go-live** (match the major version Supabase runs —
  Dashboard → Settings → Infrastructure):

  ```bash
  docker run --rm postgres:<major version> pg_dump "<SUPABASE_DB_URL>" > bantu-desa-$(date +%F).sql
  ```

- **OS security updates** install automatically (section 2). Reboot now and
  then (`sudo reboot`); every container restarts by itself.
- **Disk space:** `df -h` and `docker system df`; old images can be removed
  with `docker image prune`.

## 8. Updating and rolling back

```bash
cd /opt/bantu-desa/ai-helpdesk-rag && git pull
cd /opt/bantu-desa/ai-helpdesk-laravel && git pull
docker compose --profile tunnel up -d --build
```

Only update when both CI runs on GitHub are green. If an update breaks
something, go back to the previous commit in the repo that changed and rebuild:

```bash
git log --oneline -5                    # find the last good commit
git checkout <good commit>
docker compose --profile tunnel up -d --build
git checkout main                       # later, once the fix is pushed and pulled
```

Database changes are not rolled back by this — take a backup (section 7)
before deploying a release that has a migration.

## 9. Troubleshooting

| Symptom | Likely cause → fix |
|---------|-------------------|
| Cloudflare error 502 / 1033 | Tunnel or `web` down → `docker compose ps`, `logs cloudflared`; public hostname must be `http://web:80` |
| "419 Page Expired" after login | Old cookies or https mix-up → check `APP_URL` is `https://…`, `SESSION_SECURE_COOKIE=true`; clear cookies |
| Every visitor rate-limited together, audit logs show one IP | Requests not via the tunnel, or trustProxies removed from `bootstrap/app.php` |
| "Layanan AI sedang tidak tersedia" / no AI suggestion | `rag` not warmed up yet or crashed → `docker compose logs rag`, `/predict/health` |
| Sari answers with an error | Gemini key / quota → `docker compose logs rag` |
| Password-reset emails never arrive | Gmail app password / 2-Step Verification → `docker compose logs web` |
| 500 errors on every page | Supabase paused or wrong `DB_*` → Supabase dashboard; `docker compose logs web` |
| `rag` keeps restarting, `dmesg` shows "Out of memory" | Machine too small → e2-standard-2 |
| Disk full | `docker image prune`, check `docker system df` |

## 10. Go-live checklist

- [ ] Budget alert set on the GCP billing account
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`
- [ ] Gmail app password set; a password-reset email arrives
- [ ] `/predict/health` = ok; `docker compose logs rag` shows `Models warmed up`
- [ ] Tunnel connected; site works at `https://<domain>`; HTTP redirects to HTTPS
- [ ] VM firewall: no rule for 80 / 443 / 8001
- [ ] WAF managed rules, Bot Fight Mode, rate-limiting rule on
- [ ] Uptime check emailing you; snapshot schedule attached; DB backup taken
- [ ] Supabase project not paused; you know how to restore it
- [ ] Villager + staff + PIC log in, a test report goes chat → ticket → AI suggestion → approve → resolve → rating

## Continuous integration (GitHub Actions)

Each repo has `.github/workflows/ci.yml`, run on every push / pull request to `main`:

| Repo | Jobs |
|------|------|
| ai-helpdesk-laravel | PHPUnit on Postgres 16 (same throwaway DB as local tests) · `npm run build` · Docker image builds and answers `/up` |
| ai-helpdesk-rag     | pytest (Gemini/Supabase/Drive faked, CPU torch) · Docker image builds and answers `/` (main only — large image) |

Test reports (JUnit XML) are attached to each run. CI never deploys and never
reaches Supabase.

## Deliberately simple (future improvements)

Choices that fit a single-team FYP; a larger production team would usually:

- build images in CI and push them to **Artifact Registry** instead of building on the VM
- keep secrets in **Secret Manager** instead of `.env` files on the VM
- run more than one VM behind a load balancer (no downtime during updates)
- ship logs and metrics to Cloud Logging / Monitoring with the Ops Agent
- use Supabase point-in-time recovery (paid plan)

## Local image builds (Windows dev PC)

Docker Hub downloads fail on the dev network, so every `FROM` uses
`mirror.gcr.io/library/…` (Google's mirror of the official images); the
cloudflared image is also available as `mirror.gcr.io/cloudflare/cloudflared`.
On the VM Docker Hub works normally.

```bash
docker build -t bantu-desa-web:local .                       # in ai-helpdesk-laravel
docker build -t bantu-desa-rag:local ../ai-helpdesk-rag
```

Model loading is much slower locally (Docker Desktop reads `models/` through
the Windows folder share — minutes, not seconds); with the models on the VM's
disk the service is ready ~30 s after start (measured: up 16 s, warm 31 s,
first `/predict` 0.3 s, ~1.9 GB RAM).
