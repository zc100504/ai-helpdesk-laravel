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
| 2026-11-10 | **Free DigitalPlat domain `bantudesa.dpdns.org` for now** (Student Pack domain later) | The Student Pack approval was pending. `publicvm.com` names were rejected: not on the Public Suffix List, so Cloudflare's free plan can't add them; DigitalPlat's suffixes are on it. Swapping the domain later = new Cloudflare zone + tunnel route + `APP_URL` |
| 2026-11-12 | **Continuous delivery: a manual "Deploy" button in GitHub Actions** (both repos), not deploy-on-every-push | Dev PC and live site share one Supabase database, so a push on a UAT or recording day must not change the live site by surprise. The button refuses unless CI passed on that commit, deploys over SSH with a key that can only run `/opt/bantu-desa/deploy.sh`, health-checks and rolls back by itself |
| 2026-11-22 | **Optional automatic deploy after green CI** (both repos): `deploy.yml` also starts when CI finishes green after a push to `main`, but only while the repository variable `AUTO_DEPLOY` = `true`; the button stays | Student asked why CI is automatic but CD isn't. The shared-database risk is unchanged, so automatic deploys are a switch: on for normal development, **off on UAT, usability and recording days**. Turns continuous delivery into continuous deployment while it is on |
| 2026-11-25 | **Backups and a recovery plan** (section 7): nightly encrypted `pg_dump` of the database by GitHub Actions (`db-backup.yml`) into a private GCS bucket (30 days) **and** a GitHub artifact (7 days, outside GCP); daily VM disk snapshots (7 days); a tested restore; a runbook per failure | Nothing protected the data before: Supabase's free plan gives no backups you can restore yourself, and the VM's `.env` files, secrets and models existed only on its disk. The copy outside GCP is there because a closed billing account (DO11) would take the VM, its snapshots and the bucket at once. Supabase Pro point-in-time recovery (US$25 a month) = the choice for a real rollout |
| 2026-11-10 | **Database stays on Supabase (not Cloud SQL, not a Postgres container on the VM)** | Considered moving it to GCP. Supabase is free, already holds the data and knowledge-base vectors, and keeps the data safe if the GCP trial ends (~2027-02-08) — only the app would stop. Cloud SQL in Singapore/Jakarta (with the VM there) = future work for a long-term deployment |

## Current deployment (live record)

Update this when anything on the server changes. Test evidence for each step:
`docs/testing/test-results.txt` section 4c (D1–D32, observations DO1–DO12).

| Setting | Value |
|---|---|
| GCP project | `bantu-desa-helpdesksystem` (free trial, US$300 credit, registered 2026-11-10, ends ~2027-02-08 — check Billing → Credits) |
| VM | `bantu-desa`, zone `asia-northeast3-a`, e2-medium (2 vCPU, 4 GB), Ubuntu 24.04.5 LTS, 30 GB pd-balanced, Shielded VM, no network tags |
| External IP | ephemeral, changes after stop/start (`34.22.85.81` since 2026-11-19; was `34.50.13.62`). The site doesn't depend on it (tunnel), but the CD secret `VM_HOST` does — update it after every stop/start |
| Firewall | GCP defaults only: SSH 22, ICMP, internal, RDP 3389 (unused). No 80/443/8001 |
| Linux user | `helpdesk_desapunggul` (uid 1002, in `docker` + group 1000); owns `/opt/bantu-desa` and the saved read-only GitHub token |
| Connect from the PC | `gcloud compute ssh helpdesk_desapunggul@bantu-desa --zone asia-northeast3-a` |
| Code | `/opt/bantu-desa/ai-helpdesk-laravel` (deployed: `1d755cc` — backup workflow + runbook, hero badge removed, /privasi mentions backups — 2026-11-26 09:40 UTC, automatic deploy), `/opt/bantu-desa/ai-helpdesk-rag` (deployed: `de5b25d` — Drive mirror, English questions translated before the search, no English summaries — 2026-11-22 10:28 UTC, automatic deploy; `8351af7` clarifying-question language fix pushed, deploy pending at the end of 2026-11-22; rag `.env` has no `GEMINI_MODEL` → default `gemini-3.5-flash-lite`) |
| Knowledge base | = the 18 documents of the Drive folder "Desa Punggul Knowledge Base" (251 chunks, 2026-11-22), incl. "Info Umum Desa Punggul.md"; no English summaries / FAQ. Drive OAuth token in rag `secrets/drive-token.json` (renewed 2026-11-22; OAuth client in GCP project `desa-punggul-helpdesk-506613`) |
| rag files | `models/` (3 champion files, SHA-256 checked), `data/`, `secrets/` owned by uid 1000 (the container user), group-writable; secrets 640 |
| Laravel `.env` | copy of the dev `.env`, chmod 600, with `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `APP_URL=https://bantudesa.dpdns.org`, `CLOUDFLARE_TUNNEL_TOKEN` (pasted by the student); Gmail SMTP as on the dev PC |
| Running | `docker compose --profile tunnel up -d`: web, rag, scheduler, cloudflared |
| Deploy (CD) | `/opt/bantu-desa/deploy.sh` (copy of `docker/deploy.sh`, installed by hand 2026-11-12), log `/opt/bantu-desa/deploy.log`. Deploy key `github-actions-deploy@bantu-desa` (ed25519, SHA256:9sgeMhgz…) in `~helpdesk_desapunggul/.ssh/authorized_keys2` with `restrict,command="/opt/bantu-desa/deploy.sh"` (authorized_keys2 so Google's guest agent, which manages `authorized_keys`, leaves it alone). VM host key SHA256:H5b+8SUY… |
| Turnstile | Widget `Bantu Desa` (Managed) for `bantudesa.dpdns.org`; keys only in the VM's Laravel `.env` (`TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`). Live since 2026-11-11 |
| Backups | Database: `.github/workflows/db-backup.yml`, nightly 18:00 UTC (02:00 WITA) → `gs://bantu-desa-db-backups/daily/` (asia-northeast3, private, public access prevented, deleted after 30 days) + run artifact (7 days). GitHub signs in keyless: Workload Identity pool `github` / provider `github-oidc` (only `zc100504/ai-helpdesk-laravel`) → service account `db-backup@bantu-desa-helpdesksystem.iam.gserviceaccount.com` (role on the bucket: Storage Object Creator only). Secrets `SUPABASE_DB_URL` + `BACKUP_PASSPHRASE`. VM disk: snapshot schedule `bantu-desa-daily` (18:30 UTC, keep 7 days, stored in asia-northeast3) attached to disk `bantu-desa` (2026-11-25) |
| Public URL | **https://bantudesa.dpdns.org** (live 2026-11-10) |
| Domain | `bantudesa.dpdns.org`, free from DigitalPlat (registered 2026-11-10, expires 2027-11-10, free renewal within 120 days of expiry), nameservers `alaric.ns.cloudflare.com` + `arya.ns.cloudflare.com`. Temporary while the GitHub Student Pack domain is pending |
| Cloudflare | Free plan, zone `bantudesa.dpdns.org`; AI bots: search allowed, training blocked, agents disallowed. Tunnel `bantu-desa` (ID f76b9138-…), published application `bantudesa.dpdns.org` → `http://web:80` (DNS record created by the route). Token only in the VM's Laravel `.env`. Always Use HTTPS on. Rate-limit rule `login-forms` (2026-11-11): URI path in `/login` `/register` `/forgot-password` `/admin/login`, 20 req / 10 s per IP → Block 10 s (tested: D24). WAF Cloudflare Free Managed Ruleset + Bot Fight Mode: on (student, 2026-11-11; pages still 200 afterwards) |

| Date | Step | Result |
|---|---|---|
| 2026-11-10 | Sections 0–5: trial, project, VM, Docker + swap, clone, secrets + models, `.env`, first start | All checks pass (D1–D16); two setup problems found and fixed (D6 SSH user, D7 container file permissions); one prediction to re-check in UAT (DO1) |
| 2026-11-10 | Private browser preview via SSH port-forward (PC port 8090, because `php artisan serve` holds 8080) | D17 pass: pages, admin login, Pengaturan AI. Found DO2: retrain text promises a GPU the VM doesn't have |
| 2026-11-10 | Section 6a: free domain bantudesa.dpdns.org → Cloudflare, tunnel `bantu-desa` started with `--profile tunnel`, route → `http://web:80` | D18–D21 pass: site live over HTTPS via Cloudflare, https links, Secure cookies. D22 found: http not redirected → fixed the same day with Always Use HTTPS (http → 301 https). Section 6c protection rules not done yet |

| 2026-11-11 | First update via section 8: pulled Laravel `81094f2` + rag `8b76b2a` (DO2–DO5 fixes; CI green on both, confirmed by the student), `docker compose --profile tunnel up -d --build` | web/rag/scheduler recreated, models warm in ~30 s, public site 200, no API key in the new rag log. Live demo-data replay found **DO6** (first question of a chat rewritten and cut off by Gemini) → fixed in the next rag commit |
| 2026-11-11 | rag `e6643c5` (DO6 fix): pull + `docker compose --profile tunnel up -d --build rag` (only rag rebuilt) | Warm in ~30 s; live replay 12/12 demo questions answered with stable scores, demo story OK in the runs that completed. Found **DO7**: the replay's ~50 Gemini calls hit the key's per-minute quota (429) and one chat request hung > 2 min |

| 2026-11-11 | rag `83a9416` (DO7: time budgets, short waits, timeouts, busy reply) + Laravel `e5137c6` (test + records only, web not rebuilt) | rag healthy, public site 200, no key in the log. A gentle 3-query check got one busy reply: the **Gemini free tier's daily quota (500 generate requests/day for gemini-3.5-flash-lite) was used up by the day's testing** (DO8) — resets ~16:00 Malaysia time |

| 2026-11-11 | Laravel `40cedfa` (Turnstile): student added the real widget keys to the VM `.env`, `docker compose --profile tunnel up -d --build web scheduler` | Live `/register` serves the widget with the real site key; in the (automated) browser pane Cloudflare's Managed mode showed the "Verifikasi bahwa Anda adalah manusia" box, i.e. domain + key accepted. The full sign-up / sign-in with the check is confirmed by the student in their own browser. Noticed: Cloudflare auto-injects its Web Analytics beacon (`static.cloudflareinsights.com`), which the CSP blocks (console error only) |
| 2026-11-11 | rag `71ba88c` (answer model = setting); VM rag `.env` `GEMINI_MODEL=gemini-3.1-flash-lite` (flash-lite's daily quota used up), `up -d --build rag` | Live Sari answers again (domicile ID + EN in 5–8 s); 2 of 4 story turns got the busy reply — Google answered 503 / timed out for gemini-3.1-flash-lite (overload on Google's side, not quota). Switch back to `gemini-3.5-flash-lite` after its reset if 3.1 stays flaky |
| 2026-11-11 16:46 MYT | Quota check from the VM: `gemini-3.5-flash-lite` HTTP 200 (daily quota reset). Removed `GEMINI_MODEL` from the VM rag `.env` (backup `/tmp/rag.env.bak`), `docker compose up -d rag` | rag healthy, `printenv GEMINI_MODEL` empty → default `gemini-3.5-flash-lite`. 2 demo questions answered in 2–3 s, no busy replies. Demo drain story NOT reaching the report suggestion any more (0.66 → 0.81–0.84, 2 runs): `resolution_TICKET-020.md` (a run-through's drain ticket, resolved on the live site 2026-11-11 04:19 MYT, written only to the VM's `data/resolutions/` + Supabase `knowledge_base` — no Drive token on the VM) now answers it. See test-results DO9 |
| 2026-11-11 ~17:00 MYT | DO9 clean-up (student's OK): `delete_chunks_by_source('resolution_TICKET-020.md')` inside the rag container (2 chunks, 274 → 272), file copied to `/tmp/resolution_TICKET-020.md.removed` then deleted via `docker compose exec rag rm …` (the host user can't write `data/resolutions/`), `docker compose restart rag` | rag healthy; demo story: clarify ×3, report suggestion at message 4, 1.8–3.3 s per reply |
| 2026-11-11 evening | Section 6c by the student in the Cloudflare dashboard: rate-limit rule `login-forms`, Free Managed Ruleset, Bot Fight Mode. Claude: live Turnstile enforcement check with curl (made-up email) | D23 no / fake Turnstile token refused; D24 burst → 60 × 429 (error 1015), lifts after 10 s; D25 pages still 200. Open: the student passing Turnstile in their own browser; min TLS 1.2 |
| 2026-11-12 | Laravel `a48251c` (O6: `POST /register` throttle 5/min + records): `git pull --ff-only`, `docker compose --profile tunnel up -d --build web scheduler` (rag restarted with them, healthy again after the model load) | web healthy; route list shows the throttle. D26: 7 failing sign-ups on the live `/register` → 5 × 302, then 429 (Laravel's limit — Cloudflare's rule starts at 20/10 s); no account created; `/`, `/chat`, `/login`, `/up` 200. CI status not checked from the PC (`gh` not installed) — student checks the Actions tab |
| 2026-11-12 | CD set up: `docker/deploy.sh` installed as `/opt/bantu-desa/deploy.sh`, restricted deploy key added to `authorized_keys2`; workflows `.github/workflows/deploy.yml` in both repos (not pushed yet) | Tested from the PC with the deploy key (D27): `check` → web, rag, tunnel and public `/up` all OK; `laravel a48251c…` (already live) → "nothing to rebuild", health OK; refused: any other command, a short hash, an empty command (no shell), `check; id`, a commit that is not origin/main. Rag origin/main is `f76d49b` (records pushed 2026-11-11, not deployed yet) — the first rag button run will deploy it. Nothing was rebuilt |
| 2026-11-13 | Student committed + pushed everything from 2026-11-12: Laravel `c5e8222` (O7 fix, Deploy workflow, records, UAT + usability docs), rag `f72c3c0` (Deploy workflow, records) | Checked on the VM: still serving Laravel `a48251c` + rag `71ba88c` (all healthy); `deploy.log` has no GitHub run yet. Next: secrets + first Deploy run per repo |
| 2026-11-13 18:29 UTC | **First real Deploy run** (Laravel `c5e8222`, from GitHub, CI green) | FAILED, site stayed up: the new version came up healthy, but `docker compose up --wait` exits 1 on the scheduler ("no healthcheck configured", disabled on purpose) → deploy.sh rolled back to `a48251c`, same error → "ALSO unhealthy" (false alarm). Found + fixed (**DO10**): `deploy.sh` without `--wait`, checks each rebuilt container is running + the 4 health checks; installed on the VM (backup `deploy.sh.2026-11-12.bak`), new rebuild command exit 0 on the live commit, `check` over the deploy key OK. Live: still `a48251c`. Next: run Deploy again |
| 2026-11-14 06:37 UTC | **Deploy button re-run** (Laravel `c5e8222`, fixed `deploy.sh` on the VM, before it was committed) | **PASS (D28)**: rebuilt web + scheduler, all checks OK, live in 24 s; O7 guard in the running container. Live: Laravel `c5e8222`, rag `71ba88c` (rag Deploy not run yet). The repo's `docker/deploy.sh` still differs from the VM copy until the fix is committed |
| 2026-11-14 06:43–06:50 UTC | Student committed the DO10 fix (`808660d`), CI green in both repos, Deploy button in **both** repos | **Both PASS**: Laravel `c5e8222 → 808660d` live in 36 s; rag `71ba88c → f72c3c0` live in 35 s (models warm after 34 s). VM `deploy.sh` = repo `docker/deploy.sh`. Private deploy key deleted from the dev PC (only in the GitHub secrets now). **CD finished** |
| 2026-11-14 18:05 – 2026-11-15 09:36 UTC | Student committed the UAT fixes (`6f9e0f5`, DEF-1–DEF-5, Laravel run 9) and a rag README update (`b2e1ba0`), CI green, Deploy button in both repos | **Both PASS** (D29): Laravel `808660d → 6f9e0f5` live in 55 s; rag `f72c3c0 → b2e1ba0` live in 40 s. Fixes confirmed inside the running web container (route `ticket.sent`, `lang/id` + `lang/en`, `alreadyReported`). Live re-test = UAT A02, C02, C04, D05, H06 |
| 2026-11-26 ~14:00 UTC | First "DB backup" run by hand (student) **FAILED** — bucket empty. Cause: `gcloud storage cp` checks the destination first (needs read), the backup account may only create. Workflow changed to upload with the Cloud Storage API (`ifGenerationMatch=0`, create-only), tested as the backup account (D32). First scheduled VM snapshot READY (18:40 UTC 2026-11-25) | Fix pushed as `1c4aefe`, but that commit had a duplicated `with:` key → GitHub rejected the workflow file (run #3). Corrected and checked with actionlint; to push, then re-run |
| 2026-11-26 09:40 UTC | Student committed + pushed `1d755cc` (backup workflow, runbook, badge removed, /privasi backup paragraph) after adding the secrets `SUPABASE_DB_URL` + `BACKUP_PASSPHRASE`; automatic deploy `9beedbc → 1d755cc` **PASS** (all health checks) | Live checked from outside: home page has no badge, `/privasi` shows the backup paragraph and "25 November 2026". Bucket still empty — first "DB backup" run not started yet (D32) |
| 2026-11-25 | **Backups set up** (student's OK; no change to the running site). Claude with `gcloud`: bucket `bantu-desa-db-backups` (30-day delete rule), service account `db-backup` + Workload Identity pool/provider for GitHub, snapshot schedule `bantu-desa-daily` attached to the VM disk. `db-backup.yml` written (not pushed yet). Restore test on the PC (D31) | D31 PASS: Supabase is Postgres 17.6, public schema 17 MB → 4.2 MB dump; restored into a throwaway pgvector Postgres 17 in 2 s with no errors; all 17 tables' row counts equal live, vector search works; gpg round trip identical; local copy deleted. Open: the student adds the 2 secrets, pushes, runs "DB backup" once by hand (D32). `/privasi` "Berapa lama data disimpan" now says nightly encrypted copies are kept 30 days (GCS, Seoul) / 7 days (GitHub), so deleted data leaves the backups within 30 days (PrivacyPageTest 4/4 pass) |
| 2026-11-23 09:01–09:02 UTC | Laravel automatic deploy `f3edea6 → 97d2ba7` **PASS** (all health checks, 39 s): `d79c920` Kelola Staf asks *Peran* first and fills in the Kepala Desa department (UAT OBS-8) + `97d2ba7` docs. Tested live the same day in UAT run 3 (OBS-8, G06, G07 Pass). |
| 2026-11-23 09:24–09:25 UTC | Laravel automatic deploy `97d2ba7 → 9beedbc` **PASS** (all health checks): "Kepala Desa (otomatis)" text centred + UAT run 3 finished (docs). After this the UAT is complete — every one of the 63 cases has a final result (docs/testing/uat-test-cases.md section 6b) |
| 2026-11-22 13:54 UTC | Student untracked the cache (`git rm -r --cached data/drive_cache`, commit `05fd5f8`); automatic deploy `de5b25d → 05fd5f8` **PASS** (includes `8351af7`, clarifications in the villager's language) | VM: 0 tracked cache files, checkout clean. Sync afterwards: 18 documents, 17 re-downloaded into the emptied cache, KB unchanged (18 sources / 251 chunks), checkout still clean — the drive_cache problem is closed |
| 2026-11-22 13:00 UTC | rag `8351af7` automatic deploy **REFUSED** again ("local changes"): `de5b25d` still TRACKS all 31 `data/drive_cache/` files — the `.gitignore` line was committed but `git rm -r --cached data/drive_cache` wasn't, and the 10:4x sync deleted the old cache file again. Claude copied the file back (no git, LF endings) → checkout clean | Live stays `de5b25d` (healthy). Student: run the untrack command, commit, push — that deploy also brings `8351af7`. Until then don't press "Perbarui Referensi Sari" |
| 2026-11-22 10:27–10:45 UTC | rag `8c0d2c8 → de5b25d` automatic deploy **PASS** (English questions translated before the search, no English summaries, `data/drive_cache/` untracked). Then: "Info Umum Desa Punggul.md" uploaded to the Drive KB folder (from the PC with the OAuth token), sync, the 14 English chunks deleted (hand-made FAQ + 3 old summaries), `docker compose restart rag` | KB = the 18 Drive documents (251 chunks), nothing else. Live: English questions answered in English from Indonesian documents; out-of-scope ones clarified. Found: clarifying questions in Indonesian for English chats → fixed in rag run 14 (not deployed yet) |
| 2026-11-22 09:55–09:59 UTC | Automatic deploys of the "fix" commits: Laravel `6a75ef8 → f3edea6` **PASS** (single sync message); rag `fb66563` **REFUSED** — "ai-helpdesk-rag has local changes": `data/drive_cache/` was tracked in git and the new Drive mirror had deleted `data/drive_cache/1ijR0….md` on the VM | Live rag stays `8c0d2c8` (healthy). Fix: `data/drive_cache/` added to the rag `.gitignore`, student untracks it (`git rm -r --cached`), the deleted file is put back on the VM, then Deploy again. Lesson: anything the running service changes must never be tracked in git. 10:19 UTC (student's OK): the file copied back from the PC with sudo install (ubuntu:ubuntu 664, like its neighbours), CRLF → LF (the PC copy had Windows line endings from git's checkout, 1204 → 1182 bytes); read-only `git status` on the VM: clean |
| 2026-11-22 ~10:00 UTC | Knowledge base = Drive (student's OK): deleted 2 old manual copies that duplicated Drive documents — "PERDES NO 1 TAHUN 2025 … 2025.pdf" (6 chunks) and "SK KESENIAN ADAT.pdf" (4 chunks), each only after checking its Drive copy is indexed; `docker compose restart rag`. Earlier the first live sync (09:42) had removed an old Drive-less resolution and an old copy of "tata-cara-pengaduan-…" | KB now 18 sources / 260 chunks = 17 Drive documents + `english_faq_summary.txt` (kept). Check: "SK kesenian adat" question answered from the Drive copy, confidence 0.80. Note: Drive itself holds "PERDES NO 1 TAHUN 2025 …" twice (two file ids) |
| 2026-11-22 09:36 UTC | **Drive OAuth token replaced (DO12)**: the VM's `secrets/drive-token.json` (from 2026-11-10) had expired, so resolution uploads to Drive failed. Student published the OAuth consent screen (project `desa-punggul-helpdesk-506613`) and re-ran `scripts/authorize_drive.py`; Claude installed the new token with `sudo install -o 1000 -g 1000 -m 640` (old one kept as `drive-token.json.expired-2026-11-22`), `docker compose restart rag` | rag healthy in 12 s; inside the container: write enabled, knowledge-base folder writable, `Resolutions` folder found. Next resolved report should appear in Drive `Resolutions/2026-11/` |
| 2026-11-22 ~09:00 UTC | UAT B04 clean-up (student's OK): `delete_chunks_by_source('resolution_TICKET-021.md')` in the rag container (5 chunks; KB now 22 sources / 277 chunks, no resolution documents), file backed up to `/tmp/resolution_TICKET-021.md.removed` on the host and removed, `docker compose restart rag` | rag healthy after 18 s; drain story replayed on `/query`: clarify ×3, report suggestion at message 4 (B04 PASS). Still open: Drive OAuth token for resolution uploads (DO12) |
| 2026-11-19 01:17 – 05:18 UTC | **Outage (DO11):** the GCP billing account was closed / billing disabled on the project → Google stopped the VM (01:17 UTC) → no tunnel connections → Cloudflare **Error 1033**. Student re-enabled billing in the Console; Claude started the VM (`gcloud compute instances start`) | Containers restarted by themselves: web + rag healthy within 1 min, rag models OK (CPU), cloudflared up; public `/`, `/chat`, `/login`, `/admin/login`, `/up` all 200 at 05:18 UTC. Host key unchanged (same machine). New external IP `34.22.85.81` → `VM_HOST` secret updated by the student in both repos (2026-11-22; the next Deploy run confirms it) |

**Gemini quota (free tier, checked 2026-11-11):** 500 generate requests per
day per project for `gemini-3.5-flash-lite`, plus a per-minute limit. A
chat message uses 1–3 of them. Check it **from the VM** (a request from the
dev PC with the same key can succeed while the VM is still over its quota):
a direct `generateContent` call on the VM returns `quotaId` and
`retryDelay` when the quota is used up.

**Switching the answer model** (each model has its own free daily quota):
set `GEMINI_MODEL=<model>` in `/opt/bantu-desa/ai-helpdesk-rag/.env`, then
`docker compose up -d rag` (no rebuild; models reload in ~30 s). Default
`gemini-3.5-flash-lite`; tested fallback `gemini-3.1-flash-lite`.
`gemini-3.5-flash` allows only 20 requests/day on the free tier — don't use
it for the live site. Never change the embedding model (the stored
knowledge-base vectors depend on it). Optional `GEMINI_THINKING=minimal`
only for models that think by default (verified on gemini-3.5-flash). Plan recording and UAT days around it, run
no automated real-Gemini tests on those days. Decision (2026-11-11): stay
on the free tier and plan around it — revisit only if UAT runs out. A new
key in the same project does not get a new quota.

Lessons from section 6a (the order that worked): register the domain with
"Configure later" → add it to Cloudflare first (Free plan, skip records)
to get the two nameservers → paste them into the registrar → create the
tunnel (choose **Docker** to copy the token; nothing is installed on the PC)
→ the tunnel shows "Connected" only after `docker compose --profile tunnel
up -d` on the VM → add the route as a **Published application** with service
`http://web:80` (not https, not localhost). A PC that looked the name up
before it existed keeps a cached "does not exist" for a while; check with
`nslookup bantudesa.dpdns.org 1.1.1.1`.

**Private preview before the domain** (only you can see it, only while the
command runs). From PowerShell `--` gets eaten, so use `--ssh-flag`:

```bash
gcloud compute ssh helpdesk_desapunggul@bantu-desa --zone asia-northeast3-a --ssh-flag="-N" --ssh-flag="-L 8090:127.0.0.1:80"
```

Then open http://localhost:8090 (8080 is taken by `php artisan serve`).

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

Report-quality versions of this picture (draw.io, Google Cloud icons):
`docs/diagrams/gcp-architecture.drawio` and `system-architecture.drawio` —
update them when the deployment changes (see `docs/diagrams/README.md`).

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
- **Not suitable: free sub-domains** such as `bantudesa.publicvm.com`
  (checked 2026-11-10). Cloudflare's free plan only accepts a whole
  registered domain; `publicvm.com` is not on the Public Suffix List, so
  Cloudflare treats the name as a sub-domain of someone else's domain and
  won't add it, and the tunnel's public hostname needs a domain in your own
  Cloudflare account. Free names that ARE on that list can work:
  `*.eu.org` (approval can take days to weeks) and DigitalPlat's
  `*.dpdns.org`, `*.us.kg`, `*.qzz.io`, `*.xx.kg` (all on the list,
  checked 2026-11-10). With those, set the domain's nameservers to the two
  Cloudflare gives you (section 6a). Free suffixes carry some risk: a whole
  suffix can be blocked by spam/phishing filters or school networks, so
  test the reset-password email and the site from a phone network.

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

**Use one Linux user.** The console SSH button logs in as a user named after
the Google account (here `helpdesk_desapunggul`), while `gcloud compute ssh`
from a PC defaults to the Windows user name. Whoever runs the git clone owns
the code and its saved GitHub token, so from the PC connect as that same user:
`gcloud compute ssh helpdesk_desapunggul@bantu-desa --zone asia-northeast3-a`,
and give it Docker access (`sudo usermod -aG docker helpdesk_desapunggul`).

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

The rag container runs as uid 1000 (on Ubuntu GCP images that is the `ubuntu`
user, NOT the console SSH user, which gets 1001+). Hand it the mounted folders
and keep group access for your own user (it is in group 1000 by default):

```bash
cd /opt/bantu-desa/ai-helpdesk-rag
sudo chown -R 1000:1000 models data secrets
sudo chmod -R g+rwX models data
sudo chmod 750 secrets && sudo chmod 640 secrets/*
```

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
- **Turnstile** (Cloudflare's "are you human?" check) on register, villager
  login, staff login and forgot password — built 2026-11-11, switched on by
  two keys:
  1. Cloudflare → **Turnstile → Add widget**: name `Bantu Desa`, hostnames
     `bantudesa.dpdns.org` (+ `localhost` if you want the real widget on
     the PC), mode **Managed** → copy the **Site Key** and **Secret Key**.
  2. On the VM, in `/opt/bantu-desa/ai-helpdesk-laravel/.env` (the student
     pastes them; the secret is a credential):
     `TURNSTILE_SITE_KEY=…` and `TURNSTILE_SECRET_KEY=…`
  3. `docker compose --profile tunnel up -d` (web + scheduler pick up the
     new `.env`), then open `/register`: the widget shows above the button.
  - Without the keys the check is simply off (local dev, tests). The dev
    PC uses Cloudflare's public test keys (always pass, red "testing only"
    line in the widget).
  - If Cloudflare's verify endpoint is unreachable, sign-in still works and
    a warning is logged (`Turnstile verify unreachable`); a token Cloudflare
    rejects is always refused.
  - Code: `app/Rules/Turnstile.php`, `resources/views/partials/turnstile.blade.php`,
    CSP in `app/Http/Middleware/SecurityHeaders.php` allows
    `challenges.cloudflare.com` (script + frame) only.

## 7. Monitoring, backups, updates

- **Uptime alert:** Google Cloud → Monitoring → *Uptime checks* → HTTPS,
  `https://<your domain>/up`, every 5 minutes → alert by email.
- **Backups and recovery:** see "Backups and recovery" below.
- **OS security updates** install automatically (section 2). Reboot now and
  then (`sudo reboot`); every container restarts by itself.
- **Disk space:** `df -h` and `docker system df`; old images can be removed
  with `docker image prune`.

### Backups and recovery (set up 2026-11-25)

**Targets.** Lose at most **24 hours** of data (one nightly dump); be back
within **about 2 hours** of noticing a failure.

**What is backed up, where (3-2-1: three copies, two kinds of storage, one outside GCP)**

| What | How | Kept | Where |
|---|---|---|---|
| Database (public schema: users, tickets, chats, notifications, audit logs, knowledge-base vectors…) | `.github/workflows/db-backup.yml`, 18:00 UTC = 02:00 WITA, or by hand (Actions → DB backup → Run workflow). `pg_dump` 17 → checked (size, table list) → **encrypted with gpg AES-256** before upload | 30 days | `gs://bantu-desa-db-backups/daily/` |
| the same file | run artifact | 7 days | GitHub (outside GCP) |
| VM disk (`.env` files, rag `secrets/`, `models/`, `data/`) | snapshot schedule `bantu-desa-daily`, 18:30 UTC | 7 days | GCP snapshots, asia-northeast3 |
| Code | git | always | GitHub (both repos) |
| Knowledge-base documents, resolution summaries | Google Drive | always | Drive (re-indexed by "Perbarui Referensi Sari") |

Not in the dump on purpose: Supabase's own schemas (`auth`, `storage`, …),
which the app doesn't use. **Keep your own copy** of the two `.env` files, the
Drive token and `BACKUP_PASSPHRASE` in your password manager — snapshots only
help while the GCP account works, and without the passphrase no dump can be
opened.

**Restore a database dump** (tested 2026-11-25, D31)

```bash
# 1. Get the file: GCS (gcloud storage cp gs://bantu-desa-db-backups/daily/<name>.dump.gpg .)
#    or the newest "DB backup" run's artifact in GitHub (unzip it)
# 2. Decrypt (asks for BACKUP_PASSPHRASE)
gpg -d -o db.dump <name>.dump.gpg
# 3a. Practice / check: a throwaway Postgres 17 with pgvector (data in RAM)
docker run -d --name restore-test -e POSTGRES_PASSWORD=x -e POSTGRES_DB=restore --tmpfs /var/lib/postgresql/data -v "$PWD:/in:ro" pgvector/pgvector:pg17
docker exec restore-test pg_restore -U postgres -d restore --no-owner --no-privileges --exit-on-error --clean --if-exists /in/db.dump
docker exec restore-test psql -U postgres -d restore -c "select count(*) from tickets"
docker rm -f restore-test && rm db.dump        # it holds personal data
# 3b. For real: the same pg_restore against the target database URL
#     (a new Supabase project's SESSION pooler URL, port 5432)
```

**Runbook — what to do when…**

| Failure | Recovery | Time |
|---|---|---|
| Data deleted or damaged in Supabase | Set `AUTO_DEPLOY=false`. Restore the last good dump into a throwaway database (3a) and copy back only what was lost; restore the whole schema (3b) only if most of it is damaged — that loses everything since the dump | 30–60 min |
| Supabase project paused (free projects pause after ~1 week idle) | Supabase dashboard → Restore project. Nothing is lost | minutes |
| Supabase project gone | New Supabase project (Seoul) → enable `vector` → restore the latest dump (3b) → new `DB_HOST` / `DB_USERNAME` / `DB_PASSWORD` in the VM and PC `.env` + the `SUPABASE_DB_URL` secret → `docker compose --profile tunnel up -d` | 1–2 h |
| VM broken (bad update, disk full, deleted files) | Compute Engine → Snapshots → newest `bantu-desa-daily` → *Create disk* → stop the VM, swap its boot disk (or create a VM from the snapshot) → start. Containers come back by themselves. New external IP → `VM_HOST` secret in both repos | 30–60 min |
| VM lost, or the GCP account/billing closed (DO11) | Sections 1–6 of this guide on a new VM (any account); `.env` files and Drive token from your own copy; models from the PC; the database is unaffected (Supabase) | 2–3 h |
| Backups failing | GitHub emails the workflow's owner when a scheduled run fails; GitHub also disables schedules after 60 days without repository activity — look at the Actions tab before demos | — |


How a code change reaches the live site (automatic only while that repo's
`AUTO_DEPLOY` variable is `true`, see "Automatic deploys"):

1. Change and test on the PC (`php artisan serve`, `php artisan test`, and
   for the Python service `python -m pytest`).
2. Commit and push to GitHub (the student does every git command).
3. Wait for GitHub Actions CI to be green on that commit.
4. **`AUTO_DEPLOY` on:** the Deploy workflow starts by itself when CI turns
   green — nothing to press, just watch it in the Actions tab.
   **`AUTO_DEPLOY` off:** in that repo on GitHub, Actions → **Deploy** → Run
   workflow (branch `main`). Either way it refuses if CI isn't green, pulls exactly
   that commit on the VM, rebuilds only that repo's containers, checks
   health and rolls back by itself on failure (see "Continuous delivery").
   Changed both repos? Run both buttons, one after the other.
5. Check the page that changed. The run's log and `/opt/bantu-desa/deploy.log`
   show what was deployed.

The manual way below still works (for a migration, an `.env` change, or if
GitHub is down). Claude can run it on request ("deploy the latest").

**The dev PC and the live site use the SAME Supabase database.** Anything
done while testing locally (reports, accounts, ratings, notifications) is
real data on the live site, and a migration run locally changes the live
database at once — back up first (section 7) and only run migrations that
the deployed code can live with. `php artisan test` is safe (it refuses any
database but the local test Postgres).

Not in git, so copied by hand when they change: either `.env` (edit on
the VM, then `docker compose --profile tunnel up -d`), model files and
`secrets/` (`gcloud compute scp`, see section 3).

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
- [ ] Uptime check emailing you
- [x] Snapshot schedule attached; DB backup workflow + one tested restore (2026-11-25; first GitHub run still to do)
- [ ] Supabase project not paused; you know how to restore it
- [ ] Villager + staff + PIC log in, a test report goes chat → ticket → AI suggestion → approve → resolve → rating

## Continuous integration (GitHub Actions)

Each repo has `.github/workflows/ci.yml`, run on every push / pull request to `main`:

| Repo | Jobs |
|------|------|
| ai-helpdesk-laravel | PHPUnit on Postgres 16 (same throwaway DB as local tests) · `npm run build` · Docker image builds and answers `/up` |
| ai-helpdesk-rag     | pytest (Gemini/Supabase/Drive faked, CPU torch) · Docker image builds and answers `/` (main only — large image) |

Test reports (JUnit XML) are attached to each run. CI never deploys and never
reaches Supabase. Deploying is a separate workflow (`deploy.yml`, next
section) that only runs when someone presses its button.

## Continuous delivery (CD): the Deploy button

**Status (2026-11-22): working in both repos, automatic deploys on.** First
run failed on `compose --wait` (DO10, fixed); 2026-11-22 one rag run was
refused because `data/drive_cache/` was tracked in git (fixed — the
safety check worked as designed). Live: Laravel `9beedbc` (2026-11-23), rag `05fd5f8`
(rag `8351af7` pushed, deploy pending at the end of the day). History: built and
tested from the PC 2026-11-12 (D27); workflows pushed 2026-11-13; the 3
secrets added as **repository** secrets in both repos the same day; first
run 2026-11-13 18:29 UTC failed (DO10, site stayed up); fixed and green
from 2026-11-14 06:37 UTC (D28). Full timeline: the "Current deployment"
step log above.

**Built 2026-11-12** (after the demo recording, as agreed). Continuous
**delivery**, not deploy-on-every-push: each repo has a `Deploy` workflow
(`.github/workflows/deploy.yml`) that runs only when someone presses
**Actions → Deploy → Run workflow**. A button rather than auto-deploy
because the dev PC and the live site share one Supabase database, and a
push on a UAT or recording day must not change the live site by surprise.
**Since 2026-11-22 it can also run by itself** — see "Automatic deploys"
below.

### Automatic deploys (the `AUTO_DEPLOY` switch, added 2026-11-22)

`deploy.yml` in both repos has a second trigger, `workflow_run` on the
**CI** workflow. When CI finishes, the Deploy job runs only if ALL of these
hold, otherwise the run shows as **skipped** and nothing happens:

- the repository variable `AUTO_DEPLOY` is exactly `true`
- CI's result is `success`
- CI was started by a **push** (not a pull request, not a manual re-run)
  to `main` in this repository

It then deploys the commit CI just tested (`workflow_run.head_sha`), with
the same steps as the button: CI guard, restricted deploy key,
`deploy.sh`, health checks, automatic rollback, public `/up` check. The
button keeps working whatever the switch says.

**The switch** (each repo separately): GitHub → repo → Settings → Secrets
and variables → Actions → **Variables** tab → `AUTO_DEPLOY`.

| When | `AUTO_DEPLOY` |
|---|---|
| Normal development | `true` — every green push to `main` goes live |
| UAT, usability sessions, demo recording, or any day someone is using the live site for a test | `false` (or delete the variable) — use the button when you choose |

**Details worth knowing**
- Two quick pushes: the first run reaches the VM after `main` has moved on,
  so `deploy.sh` refuses it ("origin/main is …, not …") and the run fails
  red; the second push's own run deploys the newer commit. Harmless.
- Docs-only commits are deployed too (new commit → rebuild, ~10 s of web
  restart for Laravel, ~30 s of model reload for rag). Push records in
  batches, or switch it off, if that matters.
- Migrations and `.env` changes are still never automatic (section 8).
- The variable is read **when CI finishes**. Setting it afterwards doesn't
  revive a run that was already skipped — press the button instead (seen
  on the first Laravel push, 2026-11-22, D30).
- GitHub reads the `workflow_run` trigger from the workflow file on `main`,
  so it works from the first push that contains this version of
  `deploy.yml`.

```
push → CI (tests, asset build, image build)          [automatic]
press Deploy → CI green on this commit? ── no → stop
             → SSH (deploy key) → /opt/bantu-desa/deploy.sh
                 pull exactly this commit → rebuild that repo's containers
                 → rebuilt containers running? → web /up, rag /predict/health,
                   cloudflared running, public /up
                 → unhealthy? roll back to the previous commit + rebuild
             → public /up checked again from GitHub
```

| Repo | Button deploys | Rebuilds |
|------|----------------|----------|
| ai-helpdesk-laravel | `laravel <commit>` | `web`, `scheduler` (`--no-deps`: rag keeps running, no model reload) |
| ai-helpdesk-rag | `rag <commit>` | `rag` (models reload, ~30–60 s) |

**Safety built in**

- **CI guard:** the job asks the GitHub API for the CI result of the exact
  commit and stops unless it is `success`. Only `main` can be deployed.
- **Exact commit:** `deploy.sh` refuses unless the commit is the current
  `origin/main` (no surprise newer code), the checkout is on `main` and has
  no local changes.
- **Restricted key:** the deploy key's line in
  `~helpdesk_desapunggul/.ssh/authorized_keys2` is
  `restrict,command="/opt/bantu-desa/deploy.sh" ssh-ed25519 …` — no shell, no
  port forwarding; whatever is sent is only an argument for the script,
  which accepts `laravel <40-char commit>`, `rag <40-char commit>` or
  `check`. The script that runs is a copy outside the repos, so a push
  cannot change what the key may do. Host key pinned
  (`StrictHostKeyChecking=yes`).
- **One at a time:** a GitHub concurrency group plus a lock file on the VM.
- **Automatic rollback:** if the new containers fail the checks, the repo
  is reset to the previous commit and rebuilt, and the run fails.
- **Not automated on purpose:** database migrations (shared database — run
  them by hand, section 8) and `.env` / model / secret changes.

**One-time setup (the student, in GitHub, for EACH repo):** Settings →
Secrets and variables → Actions → New repository secret:

| Secret | Value |
|--------|-------|
| `VM_SSH_KEY` | the whole private key file Claude generated (`-----BEGIN OPENSSH PRIVATE KEY-----` … `END …`), then delete the file from the PC (done 2026-11-14 — the key now exists only in the two repos' secrets; a lost key = make a new pair, see "Revoking the key") |
| `VM_HOST` | the VM's external IP (`34.22.85.81` since 2026-11-19, was `34.50.13.62`; it changes if the VM is stopped and started — update this secret then) |
| `VM_KNOWN_HOSTS` | `bantu-desa ssh-ed25519 AAAA…` (the VM's host key line; the alias keeps it valid when the IP changes) |

**Using it (every deploy)**

1. Push to `main` and wait until the **CI** run for that commit is green
   (Actions tab).
2. Open the repo → **Actions** → **Deploy** (left list) → **Run workflow**
   → branch `main` → **Run workflow**.
3. Watch the run. Its steps, in order:

   | Step in the Actions log | What happens | Typical time |
   |---|---|---|
   | Only main is deployed | stops if the run was started on another branch | 1 s |
   | CI must have passed on this commit | asks the GitHub API for the CI result of this exact commit; anything but `success` stops here | 2 s |
   | Set up the deploy key | writes the key and the VM's pinned host key from the secrets (never printed) | 1 s |
   | Deploy on the VM | SSH → `deploy.sh`: fetch, check the commit is `origin/main`, fast-forward, rebuild the containers, wait for health, run the 4 checks — each line is printed with a time | Laravel 2–4 min, rag 4–8 min (image build + model load) |
   | Public site answers from outside | GitHub fetches `https://bantudesa.dpdns.org/up` (a Cloudflare bot challenge, 403, only gives a warning — the VM already checked it) | 2 s |
   | Summary | "Deployed … live" on the run's summary page | — |

4. Green = live. Check the page you changed. Changed both repos? Run the
   other repo's Deploy afterwards (the VM runs one deploy at a time).

**When it fails** (the live site keeps working in every case below)

| Message in the log | Meaning → what to do |
|---|---|
| `CI has not passed on abc1234` | CI is still running, failed or was cancelled → wait for / fix CI, then run Deploy again |
| `origin/main is def5678, not abc1234` | someone pushed after you pressed the button → run Deploy again (it deploys the newest commit) |
| `is not on main` / `has local changes` | someone changed the VM checkout by hand (e.g. a manual rollback) → put it back on `main` with no changes (section 8), then deploy |
| `another deploy is running` | wait for the other run to finish |
| `failed its checks; rolled back to …, which is live again` | the new version didn't come up healthy → the old one is live; read the log lines above, fix, push, deploy again |
| `ALSO unhealthy — check the VM now` | rare: both versions failed (often the VM itself: disk full, out of memory) → SSH in (section 9). Seen once on the first run (DO10), caused by `compose --wait`, fixed |
| `<service> is not running` | a rebuilt container crashed or keeps restarting → `docker compose logs <service>` on the VM |
| `Connection timed out` | the VM is stopped or its IP changed → start it / update the `VM_HOST` secret |
| `Host key verification failed` | the VM was rebuilt → update `VM_KNOWN_HOSTS` (only after checking the new key is really the VM's) |
| `Permission denied (publickey)` | the secret or the key line on the VM is wrong or was removed |

**Changing `deploy.sh`:** edit `docker/deploy.sh`, then copy it to the VM by
hand: `gcloud compute scp docker/deploy.sh helpdesk_desapunggul@bantu-desa:/tmp/`
and on the VM `install -m 755 /tmp/deploy.sh /opt/bantu-desa/deploy.sh`.

**Revoking the key:** delete its line from `~/.ssh/authorized_keys2` on the
VM (and the `VM_SSH_KEY` secrets). Health check without deploying: send
`check` with the key, or look at `/opt/bantu-desa/deploy.log`.

**Report evidence:** a green Deploy run (CI guard → deploy → health checks)
as a figure, plus `deploy.log`. Report wording: "CI with GitHub Actions
and continuous delivery: a one-click, CI-gated deployment to the GCP VM with
automatic health checks and rollback". Since 2026-11-22 add: "with an
optional switch for continuous deployment (automatic deploy after every
green CI on main), turned off during user testing because development and
production share one database". The GCP diagram shows it (GitHub →
VM "Deploy (CD): SSH :22, restricted deploy key").

## Deliberately simple (future improvements)

Choices that fit a single-team FYP; a larger production team would usually:

- deploy automatically after every green CI run with a separate staging
  database (here automatic deploys are a switch, `AUTO_DEPLOY`, turned off
  on test days, because dev and live share one database)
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
