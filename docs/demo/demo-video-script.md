# Bantu Desa — Demo Video Script

One story from start to finish: a villager asks Sari a question, reports a
problem, the admin checks the AI's triage, a PIC resolves it, the villager
rates it — then the management, AI and deployment side. Every main feature
appears once, in the order it is used in real life.

> **Status: recorded by the student on 2026-11-12.** Kept for retakes. Before
> a retake of the chat scenes: the recording resolved ticket #21, so its
> resolution (`resolution_TICKET-021.md`) is now in Sari's knowledge base and
> the drain story will be *answered* instead of ending in a report
> suggestion — remove it first (CLAUDE.md, DO9 steps). A retake of scene 12
> (security and deployment) could also show the new Deploy button
> (GitHub → Actions → Deploy) once it is pushed.

- **Length:** about 15–17 minutes (times per scene below; cut the parts
  marked *optional* to get to ~12 minutes)
- **Site:** https://bantudesa.dpdns.org (the live site, not localhost)
- **Narration:** English (the report language). The admin and PIC pages are
  in Indonesian on purpose — say so once (scene 7)
- **Format of each scene:** what to **SHOW** (clicks, in order) and what to
  **SAY** (a script to read or paraphrase — your own words sound better)

---

## Before you record (checklist)

**Gemini quota:** the free tier allows 500 AI requests per day (each chat
message uses 1–3). Record on a day when no automated tests ran, and don't
rehearse the whole video many times on the same day. If Sari only answers
"Maaf, Sari sedang sibuk…", the day's quota is used up — it resets at
about 16:00 Malaysia time.

**The day before**
- [ ] Start the VM (GCP Console → Compute Engine → Start) and open
      https://bantudesa.dpdns.org/up — it should say OK
- [ ] Open the Supabase dashboard once (free projects pause after a week
      without activity)
- [ ] Print or open **[demo-data.md](demo-data.md)** — every question and
      reply to type, tested on the live service (scores, expected AI
      summary and routing)
- [ ] The tested drain story is routed by the AI to **Kasi Pelayanan** — the
      PIC you log in as in scene 8 — so scene 7 is a plain *Setujui Saran
      AI*. If the AI picks another department on the day, override it to
      Kasi Pelayanan (that shows the override feature instead)

**Accounts** (staff passwords: CLAUDE.md "Login Credentials")
- Villager: a **new** account made during the video (scene 4) — use a
  phone number you control, e.g. a spare number, and a real email you can
  open (the password-reset email is optional in scene 13)
- Admin: `admin@desapunggul.id`
- PIC: `kasi.pelayanan@desapunggul.id`

**Browser setup** — each role needs its own session, so use 3 windows:
1. Chrome normal window → villager (and guest before registering)
2. Chrome **Incognito** → admin
3. Edge (or a second Chrome profile) → PIC

- [ ] Zoom 110–125 % so text is readable in the video; hide bookmarks bar
- [ ] Turn off Windows notifications (Focus assist) and close other tabs
- [ ] 1920×1080 recording (OBS Studio or Xbox Game Bar `Win + Alt + R`);
      test your microphone level first
- [ ] Have `docs/diagrams/gcp-architecture.drawio` exported as PNG and open
      in a tab for scene 12

**After recording**: the live site and your PC share one database — close
the demo report and deactivate the demo villager in *Kelola Warga* (or tell
Claude to help clean up).

---

## Scene list

| # | Scene | Role | Time |
|---|---|---|---|
| 1 | Introduction | — | 0:45 |
| 2 | Landing page | Guest | 1:30 |
| 3 | Chat with Sari (answer + report suggestion) | Guest | 2:30 |
| 4 | Register — the chat comes along | Guest → Villager | 1:00 |
| 5 | Submit the report (AI summary) | Villager | 1:15 |
| 6 | My Reports + status tracking | Villager | 0:45 |
| 7 | Admin: triage the report (AI + human-in-the-loop) | Admin | 2:30 |
| 8 | PIC: work on and resolve the report (AI reply) | PIC | 2:00 |
| 9 | Villager: notification + rating | Villager | 1:00 |
| 10 | Admin: dashboard, accounts, audit log | Admin | 2:00 |
| 11 | Admin: AI settings + knowledge base | Admin | 1:00 |
| 12 | Security and deployment | — | 1:30 |
| 13 | Extras (*optional*) | mixed | 1:00 |
| 14 | Closing | — | 0:30 |

---

## 1. Introduction (0:45)

**SHOW**
- The landing page, not scrolled. Or a title slide: project name, your name,
  student ID, HELP University, supervisor.

**SAY**
> Hello, I'm Lim Zhen Cong, and this is Bantu Desa — an AI-driven helpdesk
> for Desa Punggul, a digital village in Badung, Bali. Villagers can ask an
> AI assistant called Sari about village services at any time, and when Sari
> can't help, the problem becomes a report that is sorted by machine learning
> and handled by the right village officer. In this video I'll follow one
> report from start to finish, and then show the management, AI and
> deployment side of the system.

---

## 2. Landing page (1:30) — Guest, window 1

**SHOW**
1. Hero: the headline and the two buttons.
2. Scroll a little to the **3D device demo** — let it play for a few seconds.
3. Click the **Laptop / HP** switch to show the phone version, then back.
4. Click one **chapter segment** to jump in the story; point at **pause**.
5. Click **EN / ID** in the navbar — the whole page switches language.
6. Scroll through **Tentang** and **Fitur** (cards animate in).
7. *(optional)* Narrow the window or press `F12 → device toolbar` to show
   the mobile layout and hamburger menu.

**SAY**
> This is the public landing page. The device here is a live demo of the
> whole process — chat, report, AI summary, status and rating — built with
> Three.js and GSAP. It works as a laptop or a phone, and you can jump between
> chapters or pause it. On slow phones or with reduced motion turned on, it
> falls back to a simple flat version automatically.
>
> Every villager page is bilingual. One click switches between Indonesian and
> English, and the choice is remembered.
>
> Below, the page explains the service and its features. Villagers don't need
> an account to start — they can talk to Sari straight away.

---

## 3. Chat with Sari (2:30) — Guest, window 1

**SHOW — A. A question Sari can answer**
1. Click **Tanya Sari** / **Coba Sari Sekarang** → the chat page.
2. Point at the empty state and the **4 prompt chips**.
3. Type: *Bagaimana cara membuat surat keterangan domisili?* → send
   (more tested questions in [demo-data.md](demo-data.md)).
4. Point at the **thinking animation** (the Bantu mark), then the answer
   with numbered steps.
5. *(optional)* Ask in English: *How do I get a certificate of domicile?* —
   Sari answers in English.

**SAY**
> This is Sari. Answers come from the village's own documents — kept in
> Google Drive and indexed into a vector database — using
> retrieval-augmented generation: the system finds the most relevant
> passages with a hybrid of vector and keyword search, and Google Gemini
> writes the answer only from those passages. So Sari answers from village
> rules, not from general internet knowledge. It also detects the language,
> so English questions get English answers.

**SHOW — B. A problem Sari can't solve → report suggestion**
6. Click **Chat Baru**, then send the 4 tested messages from
   [demo-data.md](demo-data.md) one at a time — the blocked-drain story
   (*"Got di depan rumah saya tersumbat dan air meluap saat hujan."* … last
   one *"Iya, tolong"*).
7. Sari asks a clarifying question after each of the first 3.
8. After the 4th, Sari suggests a report: point at the **banner** and that
   the **chat is now closed** (input disabled).
9. Point at the button **Masuk untuk Kirim Laporan** and the note that the
   chat comes along after signing up.

**SAY**
> When the documents don't cover a question — like this blocked drain —
> Sari doesn't guess. It asks up to three clarifying questions, and if it's
> still not confident, it
> suggests turning the conversation into a report. The chat then closes, so
> the report always matches what was said. Guests can chat freely, but
> sending a report needs an account — that's a design decision to prevent
> spam and let villagers track their reports.

---

## 4. Register — the chat comes along (1:00) — window 1

**SHOW**
1. Click **Masuk untuk Kirim Laporan** → login page → **Daftar**.
2. Fill in phone, name, (email), password, confirm. Point at the small
   **Cloudflare check** above the button (it usually ticks itself) → submit.
3. You land straight back on the report form, with the chat attached.
4. *(optional)* Open the chat sidebar: the guest chat is now in this
   account's **history**.

**SAY**
> Registration needs only a phone number or email, plus an invisible bot
> check from Cloudflare, so automated scripts can't create fake accounts
> and flood the village with fake reports. After signing up, the
> villager is sent straight back to where they were, and the guest chat now
> belongs to their account — nothing has to be typed again.

---

## 5. Submit the report — AI summary (1:15) — Villager, window 1

**SHOW**
1. The form is **prefilled**: point at the **Ringkasan AI** badge, the AI
   **subject** and the structured **description**.
2. Optionally edit one word to show it's editable.
3. Click **Kirim laporan** — point at the spinner ("Mengirim…") — success.

**SAY**
> Instead of writing the report from scratch, Gemini summarises the
> conversation into a subject and a clear description for the village
> staff. The villager can edit it before sending. Contact details are taken
> from the account, so the form stays short.
>
> When the report is submitted, three machine-learning models run
> immediately: a fine-tuned IndoBERT model predicts the category and the
> priority, and a second model recommends which department should handle
> it. A service-level deadline is set from the predicted priority.

---

## 6. My Reports + status (0:45) — Villager, window 1

**SHOW**
1. **Laporan Saya / My Reports** — the new report with status **Menunggu
   verifikasi** (awaiting review).
2. Open it → the **status stepper** (it animates to the current step).
3. Point at the **notification bell**.

**SAY**
> The villager can follow every report here. The tracker shows where it is —
> awaiting review, in progress, resolved — and notifications arrive at each
> step.

---

## 7. Admin — triage with AI + human in the loop (2:30) — Admin, window 2

**SHOW**
1. Go to `/admin/login` (or the small **Admin** link in the landing page
   footer) → log in as admin.
2. **Laporan Masuk**: point at the greeting, the **4 KPI cards**, the
   **open-count badge** in the sidebar and the bell (new-report
   notification).
3. Find the demo report in the queue — point at the **AI suggestion**,
   **priority** and the **SLA badge**.
4. Open it: the **AI suggestion** — category, priority, department with
   **confidence** scores — and the chat transcript.
5. Either **Setujui Saran AI** (if it picked *Kasi Pelayanan*) or change the
   department / priority → **Simpan Perubahan Saran** (override).
6. Point at the **batas waktu** (SLA deadline) and *(optional)* **Ubah Batas
   Waktu** (needs a reason).

**SAY**
> Staff use a separate portal. The admin panel is in Indonesian because the
> village office staff work in Indonesian — I kept the language plain on
> purpose.
>
> The queue shows each report with the AI's suggestion and its deadline. The
> AI never acts alone: the admin approves the suggestion or corrects it.
> Every approval or correction is stored as a labelled example, so real
> village reports become training data — this is the human-in-the-loop
> design. Approving routes the report to the department, sets the deadline
> from the final priority, and notifies the officers. Emergencies are also
> escalated to the Kepala Desa, high priority to the village secretary.

---

## 8. PIC — work on and resolve (2:00) — PIC, window 3

**SHOW**
1. `/admin/login` → log in as **Kasi Pelayanan**.
2. **Laporan Saya**: the report is there; point at the bell and the
   **personal rating** pill in the header.
3. Open it → **Tindakan**: set status **Ditangguhkan** (on hold) → **Simpan
   Status**, then back to **Sedang ditangani** (*optional*, shows the status
   flow).
4. Click **Buat Balasan AI** → point at the detected **sentiment** (face
   icon) and the drafted reply → **Pakai Balasan Ini**.
5. Add a resolution note → **Tandai Selesai**.

**SAY**
> The officer sees only their department's reports. They can only act after
> the admin has approved, and every status change is logged.
>
> To help with replies, the AI reads the villager's tone and drafts a reply
> in a matching tone — the officer can use it, edit it, or generate another.
>
> When the report is resolved, the system writes an anonymised summary of
> the problem and its solution into Google Drive and adds it to Sari's
> knowledge base. So the next villager with the same problem may get an
> answer from Sari directly — the system learns from every resolved case.

---

## 9. Villager — notification + rating (1:00) — Villager, window 1

**SHOW**
1. Refresh: the **bell** shows a new notification → open it.
2. The report shows **Selesai** — the stepper completes.
3. Give **5 stars** + a short comment → submit.
4. *(optional)* Back in the PIC window: **Tiket Diselesaikan** shows the
   rating.

**SAY**
> The villager is notified, sees the resolution, and rates the service.
> Ratings feed the officer's personal score and the admin dashboard, so the
> village can see how satisfied residents are.

---

## 10. Admin — dashboard, accounts, audit (2:00) — Admin, window 2

**SHOW**
1. **Dasbor**: switch **7 / 30 / 90 days**; hover the **trend line**; status
   bar, category and priority bars, **on-time %**, **satisfaction**, villager
   usage, "solved by Sari without a report".
2. **Kelola Staf**: the staff list → open one → point at **Nonaktifkan**
   (deactivate, not delete) — don't actually deactivate.
3. **Kelola Warga**: find the demo villager.
4. **Log Aktivitas**: the audit entries from this video — the approval, the
   status change, the resolution.
5. *(optional)* Account menu → **Tampilan: Gelap** (dark mode) → back.

**SAY**
> The dashboard gives the village head and admin the numbers that matter:
> how many reports, how many were solved on time, how long they take, how
> satisfied villagers are, and how many questions Sari answered without
> needing a report at all.
>
> Staff and villager accounts are managed here. Accounts are deactivated
> rather than deleted, so their reports and history stay intact.
>
> Every important action is written to the audit log — here you can see the
> approval and resolution I just did, with who did it and when.

---

## 11. Admin — AI settings + knowledge base (1:00) — Admin, window 2

**SHOW**
1. **Pengaturan AI**: the three models with their **F1 scores**, "Berjalan
   di CPU", labelled reports **x / 50**, the locked **Latih Ulang AI** button.
2. **Laporan Masuk → Perbarui Referensi Sari** — point at it (no need to
   run it).

**SAY**
> This page shows the models in use and their F1 scores. Once 50 reports
> have been approved or corrected by the admin, the models can be retrained
> on real village data; a new model only replaces the current one if it
> scores higher on the same test set.
>
> When the village updates its documents in Google Drive, the admin
> refreshes Sari's knowledge with one click.

---

## 12. Security and deployment (1:30)

**SHOW**
1. The **padlock** in the address bar on https://bantudesa.dpdns.org.
2. The **GCP architecture diagram** (exported PNG).
3. *(optional)* GitHub → **Actions**: green CI runs.

**SAY**
> The system runs on a Google Cloud virtual machine in Seoul, next to the
> Supabase database, with Docker containers for the Laravel website, the
> Python AI service and the scheduler for deadline alerts.
>
> The server has no open web ports. Visitors reach it only through a
> Cloudflare Tunnel, which provides HTTPS, a web application firewall and
> rate limiting in front of the site. The sign-in, registration and
> password-reset forms carry Cloudflare's Turnstile bot check. In the
> application itself, logins, chat and reports are rate-limited, passwords
> are hashed, security headers are set, and staff and villager areas are
> separated by role.
>
> The project has over 450 automated tests across both services, run on
> every push by GitHub Actions — and testing found real bugs, which I fixed
> and describe in the report.

---

## 13. Extras (*optional*, 1:00)

Pick any:
- **Walk-in report** — Admin → **Buat Laporan Langsung**: phone lookup links
  it to the villager's account (for villagers who come to the office).
- **Forgot password** — `/forgot-password` → the email arrives (show the
  inbox).
- **Villager profile and settings** — change theme, language, password.
- **Escalation** — a *darurat* report notifies the Kepala Desa.

---

## 14. Closing (0:30)

**SHOW**
- Landing page, or the dashboard.

**SAY**
> To summarise: Bantu Desa answers villagers' questions around the clock,
> turns unsolved questions into well-written reports, routes them with
> machine learning under human supervision, tracks deadlines, and learns
> from every resolved case. Thank you for watching.

---

## Feature checklist (all covered above)

| Feature | Scene |
|---|---|
| Landing page, 3D demo, EN/ID | 2 |
| RAG chatbot (Gemini + pgvector + BM25), language detection | 3 |
| Clarification → report suggestion, frozen chat | 3 |
| Guest chat, account required to report, chat claimed on sign-up | 3, 4 |
| AI report summary + subject | 5 |
| ML triage (category, priority, PIC) + SLA deadline | 5, 7 |
| My Reports, status stepper, notifications | 6, 9 |
| Staff portal, Indonesian admin UI | 7 |
| Approve / override (human in the loop), SLA edit, escalation | 7 |
| PIC workflow, status, AI reply with sentiment, resolve | 8 |
| Resolution added to knowledge base (Drive) | 8 |
| Rating + PIC personal rating | 9 |
| Analytics dashboard | 10 |
| Staff / villager management, deactivation | 10 |
| Audit log | 10 |
| Dark mode | 10 (optional) |
| AI settings, F1, retraining, Drive sync | 11 |
| Turnstile bot check on sign-in forms | 4, 12 |
| HTTPS, Cloudflare Tunnel, WAF, rate limits, GCP, CI, tests | 12 |
| Walk-in reports, forgot password, profile | 13 (optional) |
