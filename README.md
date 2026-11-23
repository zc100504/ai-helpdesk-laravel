# 🏡 Bantu Desa — Desa Punggul AI Helpdesk (Laravel)

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php)](https://php.net)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Supabase-3ECF8E?logo=supabase)](https://supabase.com)

AI-driven FAQ and help desk system for Desa Punggul Digital Village,
Badung, Bali, Indonesia. Live at **https://bantudesa.dpdns.org**.

## Overview

This repository is the web application (front end + back end). The AI
assistant and ML triage run in the companion Python service,
[ai-helpdesk-rag](https://github.com/zc100504/ai-helpdesk-rag).

- **Villagers** — chat with the AI assistant **Sari** in Bahasa Indonesia or
  English (no account needed); with an account, turn a chat into a report
  (AI-written summary), follow its status, get notifications and rate the
  result
- **Admin** — incoming-report queue with ML triage suggestions (category,
  priority, PIC) to approve or override, walk-in reports, analytics
  dashboard, staff and villager accounts, audit log, AI settings + retrain
- **PIC / Kepala Desa** — their department's reports, status updates, an
  AI-drafted reply, resolution notes, personal ratings
- **SLA tracking** — deadlines by priority, at-risk / overdue notifications

## Architecture

```
Villager / staff browser
        │ HTTPS
Cloudflare (DNS, SSL, WAF, rate limits, Turnstile)
        │ Cloudflare Tunnel (no open web port on the server)
GCP Compute Engine VM (Seoul) — Docker Compose
 ├─ cloudflared ─► web (this repo: Laravel + Apache) ─► rag (FastAPI: Sari, ML)
 └─ scheduler (SLA notifications every 15 min)
        │
Supabase PostgreSQL + pgvector · Gemini API · Google Drive · Gmail SMTP
```

Full picture and diagrams: [docs/deployment.md](docs/deployment.md) and
[docs/diagrams/](docs/diagrams/README.md).

## Tech stack

| Component | Technology |
|-----------|-----------|
| Framework | Laravel 12, PHP 8.2 |
| Database | Supabase PostgreSQL (pgvector for the knowledge base) |
| Front end | Blade, Tailwind CSS v4 (Vite); Three.js + GSAP on the landing page only |
| Auth | Phone or email (villagers), email (staff portal), Cloudflare Turnstile |
| AI | HTTP calls to the Python service (RAG with Gemini, IndoBERT triage) |
| Deployment | Docker, GitHub Actions CI + one-click CD, GCP VM, Cloudflare Tunnel |

## Local setup

Requirements: PHP 8.2 (pdo_pgsql), Composer, Node.js 18+, the Python
service running on port 8001.

```bash
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan serve --port=8080
```

Set the Supabase connection (`DB_*`) and `RAG_SERVICE_URL=http://127.0.0.1:8001`
in `.env`. The dev PC and the live site share one database — see
[docs/deployment.md](docs/deployment.md) section 8 before running migrations.

## Accounts

- Villagers sign in at `/login` with phone **or** email, or register.
- Staff (admin, PIC, Kepala Desa) sign in at `/admin/login` with **email**
  only; each portal rejects the other's accounts.
- Seeded development accounts are listed in `CLAUDE.md`. They exist on the
  live site too: change their passwords in *Kelola Staf* before sharing the
  link.

## Tests

```bash
docker compose -f docker-compose.test.yml up -d --wait
php artisan test
docker compose -f docker-compose.test.yml down
```

352 PHPUnit tests on a throwaway local Postgres (never Supabase); the Python
service is faked. Results, bugs found by testing and live deployment checks:
[docs/testing/test-results.txt](docs/testing/test-results.txt). System /
user acceptance testing on the live site (63 cases, finished 2026-11-23,
8 defects found and fixed):
[docs/testing/uat-test-cases.md](docs/testing/uat-test-cases.md). Usability
study (SUS questionnaire): [docs/testing/usability-evaluation.md](docs/testing/usability-evaluation.md).

## Deployment, CI and CD

- **CI** (`.github/workflows/ci.yml`, runs by itself on every push):
  PHPUnit, Vite build, Docker image build + `/up` check. Never deploys.
- **CD** (`.github/workflows/deploy.yml`) — the **Actions → Deploy → Run
  workflow** button on `main`, plus an automatic deploy after green CI on
  `main` while the repository variable `AUTO_DEPLOY` is `true` (switched
  off on user-testing days, since the dev PC and the live site share one
  database):

  ```
  push → CI green?
  press Deploy (or CI green + AUTO_DEPLOY=true) → CI passed on this exact commit? (else stop)
               → SSH to the VM with a deploy key that can ONLY run
                 /opt/bantu-desa/deploy.sh (server copy of docker/deploy.sh)
                   pull that commit → rebuild web + scheduler (rag untouched)
                   → wait healthy → check web /up, rag health, tunnel, public /up
                   → unhealthy? roll back to the previous commit by itself
               → check the public site again from GitHub → green = live
  ```

  The Python service has the same button in its own repo (rebuilds only
  `rag`). Migrations, `.env`, models and secrets are never changed by it.
- How to use it, what each step does, what to do when it fails, the
  secrets and everything else (VM, Cloudflare, manual updates, rollback):
  [docs/deployment.md](docs/deployment.md) — "Continuous delivery (CD)"
  and section 8.

## Documentation

| Document | Contents |
|----------|----------|
| [docs/deployment.md](docs/deployment.md) | Deployment guide, live record, changes from the original plan, CI/CD |
| [docs/testing/](docs/testing/) | Test results, UAT test cases, usability evaluation + Google Form generator |
| [docs/diagrams/](docs/diagrams/README.md) | Architecture, use case diagram + descriptions, code reference |
| [docs/demo/](docs/demo/) | Demo video script and demo data (data out of date since 2026-11-22 — re-test before a new recording) |

## Project structure

```
app/Http/Controllers/   Admin/, Pic/, Auth/, ChatController, TicketController, …
app/Services/           SLA, notifications, dashboard, RAG client
resources/views/        home, auth, chat, ticket, villager, admin, pic, layouts
docker/                 Apache/PHP config, entrypoint, deploy.sh (server side of CD)
docs/                   deployment, testing, diagrams, demo
```

## Academic context

**Project:** BIT 304/305 Final Year Project
**Institution:** HELP University
**Student:** Lim Zhen Cong (B2301202)
**Supervisors:** Dr Umi Najiah, Dr Yudi Agusta
