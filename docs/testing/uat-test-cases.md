# System and user acceptance testing (UAT) — Bantu Desa

Test cases to run **by hand on the live site** (https://bantudesa.dpdns.org),
one per expected behaviour, traced to the 32 use cases in
[../diagrams/use-case-descriptions.md](../diagrams/use-case-descriptions.md).
Written 2026-11-12 from the use case descriptions and the code. Run 1
2026-11-14, run 2 2026-11-22, run 3 2026-11-23 — **finished**: every case
has a final result (section 6b).

| Kind of testing | Where | Status |
|---|---|---|
| Automated unit/feature tests (352 Laravel + 225 Python) | [test-results.txt](test-results.txt) sections 1–5 | Pass |
| Deployment checks on the live server (D1–D30, incl. the Deploy button and automatic deploy) | [test-results.txt](test-results.txt) section 4c | Pass |
| **System / acceptance testing: this file** — real browser, real AI, real accounts | live site | **Done** (3 runs, 2026-11-14 – 11-23) |
| Usability with villagers and staff (SUS questionnaire) | [usability-evaluation.md](usability-evaluation.md) | To run |

The automated tests fake the AI service and never use a real browser. These
cases cover what they can't: the real Gemini answers and IndoBERT
predictions, the browser (JavaScript, phone layout, dark mode, language
switch), Turnstile, email delivery, the scheduler, and the whole flow across
the three roles.

## 1. Before testing

- [ ] **Staff passwords changed** in *Kelola Staf* (the dev passwords are the
      live ones). Use the new ones below; never write them in this file
- [ ] **Drain resolution removed** from Sari's knowledge base
      (`resolution_TICKET-021.md`, CLAUDE.md DO9 steps — ask Claude),
      otherwise UAT-B04 can't reach the report suggestion
- [ ] Latest code deployed (Deploy button or deployment.md section 8) and
      `https://bantudesa.dpdns.org/up` answers
- [ ] **Gemini quota:** this plan uses about 60–70 Gemini requests (chat,
      summaries, AI reply, resolution documents) of the 500/day. Run no
      other real-Gemini tests that day; check the quota from the VM first
      (CLAUDE.md "GEMINI QUOTA")
- [ ] Two browsers or windows at once: **window 1** villager (a phone if
      possible), **window 2** admin, **window 3** PIC (a private window
      each, so the sessions don't mix)
- [ ] Write down the start time (for the audit log and SLA checks)

## 2. Test data and conventions

| Item | Value |
|---|---|
| Report subjects | always start with **[UAT]** so the reports are easy to find and clean up |
| Villager A | name "UAT Warga A", a spare phone number (10–15 digits), **an email inbox you can open** (UAT-A05) |
| Villager B | name "UAT Warga B", another spare number, no email |
| Staff | the seeded accounts with their **new** passwords: admin, Kasi Pelayanan (PIC), Sekretaris Desa, Kepala Desa |
| Devices | PC Chrome (all cases) + an Android phone (the cases marked 📱) |

**Result:** Pass · Fail (→ defect log) · Blocked (couldn't run; say why) ·
N/A. **Severity of a defect:** Critical (blocks the main flow or exposes
data) · Major (a feature doesn't work, there is a workaround) · Minor
(works, but wrong text or awkward) · Cosmetic.

Suggested order (one realistic story first, then the rest):
**A01–A04 → B01–B05 → C01–C04 → D01–D04 → E01–E07 → F01–F04 → C05 (DO1)
→ D05–D10 → G01–G10 → H01–H12 → A05–A10.**
Time: about 2½–3 hours including the SLA wait (H09–H10).

## 3. Test cases

### A. Access and accounts

| ID | UC | Steps | Expected result | Result |
|---|---|---|---|---|
| UAT-A01 | UC-02 | Window 1: open `/register`, enter Villager A's details, pass Turnstile, submit | Account created, signed in, lands on `/chat` | |
| UAT-A02 | UC-02 | Register again with Villager A's phone number | Error "already registered"; no second account | |
| UAT-A03 | UC-01 | Sign out. `/login` with Villager A's **phone** + password. Sign out, sign in again with the **email** | Both work; lands on `/chat` | |
| UAT-A04 | UC-01 | On `/login`, enter the **admin** email + password | Refused; no session (staff must use `/admin/login`) | |
| UAT-A05 | UC-01a | Sign out. *Lupa kata sandi?* → Villager A's email → submit. Open the email, follow the link, set a new password | Same generic message on screen; email arrives (Indonesian, expiry in WITA); new password works, old one doesn't; using the link a second time is refused | |
| UAT-A06 | UC-01a | *Lupa kata sandi?* with Villager B's **phone** (no email) | Told to reset in person at the village office; no email sent | |
| UAT-A07 | UC-03 | Villager A → *Profil*: change the name only, save. Then change the email without the current password | Name saved; the email change asks for the current password | |
| UAT-A08 | UC-03 | *Pengaturan* → change the password (current + new, min. 8, confirmed) | Saved; sign in with the new one works | |
| UAT-A09 | UC-23 📱 | On `/`, `/chat` and *Laporan Saya*, switch EN ↔ ID; reload the page | Text switches at once, no flash of the other language after reload; the choice is kept | |
| UAT-A10 | UC-04 📱 | Villager: *Pengaturan → Tampilan* → Gelap; staff: account menu → *Tampilan* → Gelap. Open a few pages, then back to Terang | Dark theme on villager + staff pages, readable everywhere; no white flash between pages; landing/login stay light | |

### B. Chat with Sari

| ID | UC | Steps | Expected result | Result |
|---|---|---|---|---|
| UAT-B01 | UC-05, UC-06 | As a **guest** (private window) on `/chat`: ask *Bagaimana cara membuat surat keterangan domisili?* | Answer in Indonesian with the steps, sources shown; reply within ~10 s | |
| UAT-B02 | UC-05, UC-06 | Same chat: *How do I get a certificate of domicile?* | Answer in **English** | |
| UAT-B03 | UC-05 | Tap one of the 4 suggested questions; then open the history sidebar and reopen the first chat | Chip sends its question; the chat is in the history and reopens with its messages | |
| UAT-B04 | UC-05, UC-06 | **New chat**, type the drain story from [demo-data.md](../demo/demo-data.md): *Got di depan rumah saya tersumbat dan air meluap saat hujan.* → *Di Banjar Tengah, gang samping warung.* → *Airnya sudah masuk ke halaman dan banyak nyamuk.* → *Iya, tolong* | Messages 1–3: clarifying questions; message 4: report suggestion banner, the input is disabled ("Chat ditutup…"); as a guest the banner says sign in first | |
| UAT-B05 | UC-05, UC-02 | Click the banner as the guest → register Villager B (or sign in) | Returns to the report form; the guest chat now belongs to the account (in its history) | |

### C. Reporting and AI triage

| ID | UC | Steps | Expected result | Result |
|---|---|---|---|---|
| UAT-C01 | UC-24 | (Continues B05) Look at the report form | Subject and description prefilled in Indonesian from the chat, "Ringkasan AI" badge; came within 15 s | |
| UAT-C02 | UC-07 | Add **[UAT]** to the subject, submit | Confirmation with a report number; the button shows a spinner while saving (no double submit) | |
| UAT-C03 | UC-08–10, UC-12 | Window 2 (admin): open the report | AI category, priority and department with confidences; SLA badge; the chat transcript; admin got a notification | |
| UAT-C04 | UC-07 | Villager A → *Laporan Saya* → *Laporan baru*: blank form, subject "[UAT] Lampu jalan mati di Banjar Kaja", short description, submit | Saved with no AI summary step; appears in *Laporan Saya* as *Menunggu verifikasi* | |
| UAT-C05 | UC-08 (**DO1**) | Submit 5 infrastructure reports (villager form or walk-in, subject "[UAT] DO1-n"): 1 *Jalan di banjar rusak berlubang besar dan berbahaya bagi pengendara*; 2 *Jembatan kecil di dekat sawah retak dan hampir roboh*; 3 *Lampu penerangan jalan di gang utama mati sejak seminggu*; 4 *Atap balai banjar bocor saat hujan*; 5 *Saluran irigasi tersumbat dan jalan tergenang*. Record each predicted category | Category *Infrastruktur dan Pemukiman Desa* for each. Record x of 5; a wrong one is a model-quality finding (the admin override is the safeguard), not a system defect | |

### D. Admin review and routing

| ID | UC | Steps | Expected result | Result |
|---|---|---|---|---|
| UAT-D01 | UC-13, UC-14 | *Laporan Masuk*: check the 4 KPI cards and the greeting; search "[UAT]"; filter by status *open* | KPIs show numbers; the search lists only the [UAT] reports; the filter works | |
| UAT-D02 | UC-13a | Open the drain report (C02) → *Setujui Saran AI* | Status *in_progress*; audit `ticket.approved`; the predicted department's PIC and the villager get notifications | |
| UAT-D03 | UC-13b | Open the street-light report (C04) → override: category *Infrastruktur dan Pemukiman Desa*, priority **tinggi**, department Kasi Pelayanan → save | Saved as *overridden*; status *in_progress*; **Sekretaris Desa** also notified (tinggi escalation) | |
| UAT-D04 | UC-13c | On the drain report set a new deadline (WITA) **with no reason**; then with a reason | First refused; second saved, badge changes, audit `ticket.sla_updated` with the reason | |
| UAT-D05 | UC-14a | With the "[UAT]" search active → *Unduh CSV*; open it in Excel / Sheets | Only the filtered reports; columns as in UC-14a; Indonesian text displays correctly | |
| UAT-D06 | UC-15 | *Buat Laporan Langsung*: name "UAT Walk-in", **Villager B's phone** → the account name appears → tick "Link to …" → subject "[UAT] Walk-in …" → submit | Saved as walk-in, linked to Villager B (shows in B's *Laporan Saya*); AI triage present; audit `ticket.walkin_created` | |
| UAT-D07 | UC-15, UC-02 | Walk-in with a **new** phone number not registered (don't link). Then register a villager with that number | After registering, the walk-in report appears in the new account's *Laporan Saya* | |
| UAT-D08 | UC-13b | Override one DO1 report with priority **darurat** | Kepala Desa notified; it appears in Kepala Desa's *Laporan Saya* | |
| UAT-D09 | UC-13 (**O7**) | Open a new **open** [UAT] report in **two admin tabs**. Tab 1: *Setujui Saran AI*. Tab 2 (not reloaded): press *Setujui Saran AI* again | Refused with "Laporan ini sudah diputuskan sebelumnya…"; nothing changes (no second notification or audit entry). Checks the **O7** fix (run 8) on the live site — live since 2026-11-14 | |
| UAT-D10 | UC-12 | Admin bell: badge count, open *Notifikasi*, follow a link, *tandai semua dibaca* | Badge matches; link opens the right report; all marked read | |

### E. PIC work

| ID | UC | Steps | Expected result | Result |
|---|---|---|---|---|
| UAT-E01 | UC-14 | Window 3: sign in at `/admin/login` as **Kasi Pelayanan** | Lands on `/pic/tickets`; sees only its department's reports (+ none of the others') | |
| UAT-E02 | UC-16 | Open a [UAT] report of this department that is still **open** (not approved) | View only, "menunggu persetujuan admin"; no status / resolve buttons | |
| UAT-E03 | UC-25 | Open the approved drain report → *Ditangguhkan* → *Simpan Status*; choose the same status again | Saved + audit `ticket.status_updated`; the second time "Status tidak berubah"; the villager's tracker shows *Ditangguhkan* | |
| UAT-E04 | UC-16 | Type a short note, press *Buat Balasan AI* | Within ~20 s: tone (e.g. *netral*) with a face icon and a polite Indonesian reply draft | |
| UAT-E05 | UC-16 | *Pakai Balasan Ini* → edit → *Tandai Selesai*. Then try notes shorter than 10 characters on another report | Resolved; audit `ticket.resolved`; villager notified. Short notes refused | |
| UAT-E06 | UC-26 | *Tiket Diselesaikan* (after F02's rating) | The resolved report listed; average + count + star breakdown include the new rating | |
| UAT-E07 | UC-14 | Sign in as **Sekretaris Desa**, then **Kepala Desa** | Sekdes sees its own department + the *tinggi* escalation (D03); Kepala Desa sees the *darurat* one (D08) and not the others | |

### F. Villager follow-up

| ID | UC | Steps | Expected result | Result |
|---|---|---|---|---|
| UAT-F01 | UC-11, UC-12 📱 | Window 1 (Villager B, phone): bell → notification "selesai" → open the report | Tracker at step 4 (animates once); *Tindakan penyelesaian* shows who resolved it and the notes | |
| UAT-F02 | UC-11 | Rate 4 stars + a comment → submit; try to rate again | Saved, stars shown; second rating refused (bilingual message) | |
| UAT-F03 | UC-11 | Villager A opens Villager B's report URL (change the number in the address bar) | 404, nothing shown | |
| UAT-F04 | UC-27 | (After E05, wait 1–2 minutes) **New chat** as any user: *Got di depan rumah saya tersumbat dan air meluap saat hujan.* | Sari now answers from the resolution (the system learned from the solved report). **Then remove that resolution again** (DO9 steps) if the drain story is needed later | |

### G. Admin management

| ID | UC | Steps | Expected result | Result |
|---|---|---|---|---|
| UAT-G01 | UC-19 | *Dasbor*: switch 7 / 30 / 90 days; hover a chart; *Lihat tabel* | Numbers change with the period; tooltips; tables match the charts; the [UAT] reports and the rating counted | |
| UAT-G02 | UC-20 | *Log Aktivitas* | Today's actions listed with user, action in Indonesian, target, IP (a real visitor IP, not one shared address); no passwords anywhere | |
| UAT-G03 | UC-21 | *Kelola Warga*: edit Villager B's name; reset its password | Saved (`user.updated`, `user.password_reset`); B's open session is signed out | |
| UAT-G04 | UC-21, UC-01 | Deactivate Villager B → try to sign in as B → reactivate | Sign-in refused "dinonaktifkan"; after reactivating, works; B's reports kept | |
| UAT-G05 | UC-22 | *Kelola Staf* → create a PIC "UAT PIC" (Kasi Kesejahteraan) → sign in with it | Works at `/admin/login`; sees only that department | |
| UAT-G06 | UC-22 | Try to set "UAT PIC"'s role to Kepala Desa while keeping department Kasi Kesejahteraan; try to deactivate the only Kepala Desa | Both refused with a clear message | |
| UAT-G07 | UC-22 | Deactivate "UAT PIC" at the end | Inactive (grey "Tidak aktif"), can't sign in | |
| UAT-G08 | UC-18 (**DO2**) | *Pengaturan AI* | Champions with F1, labelled count (< 50 → *Latih Ulang* locked); the note says retraining runs on **CPU** on this server (DO2 re-check) | |
| UAT-G09 | UC-17 | *Perbarui Referensi Sari* once | Started message; audit `knowledge.synced`; no error. Record what it reports (new files indexed or "nothing new") | |
| UAT-G10 | UC-12 | Check that the actor is never notified of their own action (admin approving in D02 got no "approved" notification) | Correct | |

### H. Security and non-functional

| ID | Area | Steps | Expected result | Result |
|---|---|---|---|---|
| UAT-H01 | Access control | Signed in as Villager A, open `/admin/tickets` and `/pic/tickets`; as the PIC open `/admin/staff` | Refused (redirect to sign-in or 403); no data shown | |
| UAT-H02 | Access control | Signed out, open `/my-reports` and `/ticket/create` | Redirected to `/login` | |
| UAT-H03 | Turnstile | On `/login` the check box appears; sign-in works only after it passes | As expected | |
| UAT-H04 | Rate limit | 6 wrong villager logins within a minute | 6th answered "too many attempts" (429) | |
| UAT-H05 | HTTPS | Open `http://bantudesa.dpdns.org` | Redirected to `https://`; padlock; no mixed-content warning | |
| UAT-H06 | Input safety | Send Sari `<script>alert(1)</script> halo`; use it as a report subject too | Shown as plain text everywhere (chat, admin, CSV); no pop-up | |
| UAT-H07 | Phone 📱 | On the phone: landing page demo (plays, pause works), chat, report form, *Laporan Saya*, admin page | Usable at phone width: no sideways scrolling, buttons tappable, sidebar opens/closes | |
| UAT-H08 | Performance | Time 5 Sari replies and 2 report submissions (stopwatch) | Sari ≤ ~10 s each; report saved ≤ ~15 s; record the times | |
| UAT-H09 | SLA (UC-13c, UC-12) | On an approved [UAT] report created ≥ 30 min ago, set the deadline to **5 minutes from now**. Wait up to 15 minutes | "at risk" notification to the PIC + admins (scheduler runs every 15 min) | |
| UAT-H10 | SLA | Wait until the deadline has passed (+ up to 15 min) | "overdue" notification, also to Kepala Desa; red badge | |
| UAT-H11 | Busy AI | (Only if it happens naturally — don't force it) any "Sari sedang sibuk" reply | The chat doesn't hang; the next message works; it doesn't count toward the report suggestion | |
| UAT-H12 | Deploy (CD) | Run the Deploy button once (already proven green 2026-11-14, D28 — repeat it during UAT as a regression check) | Green run; site stays up; `/opt/bantu-desa/deploy.log` shows OK | |

## Results — run 1 (2026-11-14, student on the live site; H09–H10 by Claude on the VM)

The student reported the run as 58 numbered answers; they are matched to
the case IDs below by their content. **Unclear** = the answer couldn't be
matched for sure — confirm before the report. Evidence checked on the VM
(logs + database) is noted where it settled a question.

| ID | Result | Notes |
|---|---|---|
| A01 | Pass | |
| A02 | Pass | Message is Laravel's English "The phone has already been taken." on an Indonesian page → DEF-4 |
| A03 | Pass | Phone and email sign-in; after sign-out /chat is a guest again |
| A04 | Pass | "Ini akun staf. Silakan masuk melalui portal admin." Observation OBS-1 (staff session reused on /chat in the same browser) |
| A05 | Pass | "Kata sandi berhasil diatur ulang…" |
| A06 | Pass | Phone-only account told to go to the village office / contact admin |
| A07 | Pass | Phone/email change needs the password; duplicate email refused; name without password |
| A08 | Pass | |
| A09 | Pass | Observation OBS-2: on a phone the way back from /chat to the landing page is only the logo |
| A10 | Pass | |
| B01 | Pass | |
| B02 | Pass | |
| B03 | Pass | |
| B04 | Blocked | Sari *answered* the drain story — `resolution_TICKET-021.md` (from the demo recording) is still in the knowledge base; the pre-UAT clean-up wasn't done. Consistent with F04 (the system learns from resolved reports) |
| B05 | Pass | Guest chats move to the account on register / sign-in |
| C01 | Pass | Today's reports #22/#23 got AI summaries (`/summarise` 200 in ~2 s). The raw transcript seen earlier = the designed fallback when Gemini doesn't answer in 15 s (most likely the quota day, DO8) |
| C02 | Pass with defect | Report number shown, but going back to the chat and pressing the banner again submitted the same chat twice (#22 and #23, both conversation 107) → DEF-1 |
| C03 | Pass | AI suggestion with confidences, SLA badge, admin "Tiket Baru" |
| C04 | Pass with defect | Manual report confirmation says "Kembali ke Sari" instead of back to *Laporan Saya* → DEF-2 |
| C05 | Finding (DO1) | **2 of 5** → *Infrastruktur*: road #25 → Tata Kelola; bridge #26 → Infrastruktur; street light #27 → Infrastruktur; balai banjar roof #28 → Kelembagaan; irrigation #29 → Tata Kelola. Model-quality finding; the admin override is the safeguard (D03/D08 used it) |
| D01 | Pass | Older non-UAT reports also listed (the test subjects had no "[UAT]" prefix) |
| D02 | Pass | |
| D03 | Pass | Sekretaris Desa notified for *tinggi* |
| D04 | Pass | |
| D05 | Pass with defect | Filter respected, but values such as `approved`, `in_progress` are English in the CSV → DEF-3 |
| D06 | Pass | |
| D07 | Pass | |
| D08 | Pass | |
| D09 | Pass | O7 guard live |
| D10 | Pass | |
| E01 | Pass (explained) | Kasi Pelayanan saw Tata Kelola / Infrastruktur reports — correct: lists go by **department** (PIC), not category. All 5 in its list (#22, #23, #24, #29, #30) are routed to Kasi Pelayanan. Opening another department's report returns 403 (PicTicketController::authorizeTicket). "Tiket Baru" to the PIC of the predicted department is by design (UC-12) |
| E02 | Not reported | |
| E03 | Pass | Ditangguhkan; villager sees the on-hold badge + note while the tracker stays at the "processed" step (by design) |
| E04 | Pass | Malay note "sila cuba contact nombor ini" → polite Indonesian draft; no phone number invented |
| E05 | Pass | |
| E06 | Pass | Average shown as "4,0" — Indonesian decimal comma, used on every staff page → OBS-4 |
| E07 | Pass | Older records in the Sekretaris Desa list |
| F01 | Pass | |
| F02 | Pass | Rated once, no second rating |
| F03 | Pass | |
| F04 | Pass | Sari answered from the resolution |
| G01 | Pass | |
| G02 | Pass | |
| G03 | Pass | |
| G04 | Pass | Deactivated account can't sign in |
| G05 | **Unclear** | Answer "no" — confirm what failed (creating "UAT PIC", or signing in with it?) |
| G06 | Pass + question | Database has **two active Kepala Desa** (#8 Ni Ketut Ayu Lestari, #9 I Gusti Ngurah Oka Pratama) — allowed by the current rules → OBS-3 |
| G07 | Pass | |
| G08 | Pass | |
| G09 | Not reported | (A Drive sync ran 2026-11-14 09:20 UTC: one 503 from the embedding API, chunk skipped, rest "already indexed") |
| G10 | **Unclear** | "Admin only receives Tiket Baru and SLA; PIC notification got problem" — the PIC notifications in the database follow the design (see E01); confirm what looked wrong |
| H01 | Pass | Redirects instead of an error page |
| H02 | Pass | |
| H03 | Pass | |
| H04 | Pass | |
| H05 | Pass | |
| H06 | Pass with defect | Script refused, but with Laravel's English "The message field format is invalid." → DEF-4 |
| H07 | Pass (villager) | Admin pages on a phone are usable but cramped → OBS-5 |
| H08 | Pass | Sari 2–3 s (not timed with a stopwatch) |
| H09 | Pass | By Claude 2026-11-14 09:31 UTC on test report #27: deadline set 3 min ahead (audit `ticket.sla_updated`, reason "UAT-H09 …"), `sla:notify` → `sla.at_risk` to the department PIC (Ni Made Kartini, Kasi Pemerintahan) + admin. The scheduler runs `sla:notify` by itself every 15 min (09:15, 09:30 in its log) |
| H10 | Pass | By Claude 09:35 UTC: deadline passed → `sla.overdue` to the PIC, the admin and **both** Kepala Desa accounts (OBS-3); a second run sent nothing (once per ticket per status). #27 stays overdue as test data |
| H11 | Not observed | No busy reply during the run |
| H12 | Pass | Deploy button green 3× (D28) |

`deploy.log`, ticket ids, notifications and timings above are from the VM
on 2026-11-14.

## Re-test and answers — run 2 (2026-11-22)

Re-tests of the fixed defects by the student on the live site (Laravel
`69e5f97`, which contains the run-9 fixes from `6f9e0f5`); answers to the open cases; B04 by Claude
after the knowledge-base clean-up.

| ID | Result | Notes |
|---|---|---|
| A02 | **Pass** (DEF-4 fixed) | "Nomor HP sudah terdaftar." |
| C02 | **Pass** (DEF-1, DEF-5 fixed) | "Laporan sudah dikirim" + "Lihat Laporan" instead of a second report |
| C04 | **Pass** (DEF-2 fixed) | Back to *Laporan Saya* |
| D05 | **Pass** (DEF-3 fixed) | CSV all Indonesian |
| H06 | **Pass** (DEF-4 fixed) | "Pesan berisi kode yang tidak diizinkan (misalnya <script>). Hapus bagian itu lalu kirim lagi." |
| B04 | **Pass** | By Claude 2026-11-22 after removing `resolution_TICKET-021.md` (5 chunks; backup `/tmp/resolution_TICKET-021.md.removed` on the VM): the 4 messages sent to the live rag `/query` with the same streak/history rules as the chat → clarify (0.51), clarify (0.64), clarify (0.62), **report suggestion** at message 4; 2–6 s each |
| H11 | **Pass** | Seen in an earlier session when the Gemini quota ran out: "Sari sedang sibuk" reply, chat didn't hang |
| E02 | **Fail → DEF-7** | A PIC saw reports the admin hadn't approved yet (listed by the AI's *predicted* department) |
| G09 | **Fail → DEF-8** | Pressing "Perbarui Referensi Sari" showed only "dimulai, ID proses …" — the result never appeared |
| G10 | **Fail → DEF-6** (+ one explained) | (a) PIC staff got "Tiket Baru" as soon as a villager submitted, before the admin approved → DEF-6. (b) "Another department also got the assigned notification": checked in the live `app_notifications` for #20–#31 — every `ticket.assigned` went only to the assigned department. The extra recipient was **#8 `sekretaris@…`**, which *was* Sekretaris Desa when it got the *tinggi* escalations (#20, #29, #30) and was changed to Kepala Desa during G06 on 2026-11-14 09:18 UTC — correct at the time; it is what created OBS-3 |
| G05 | **Still unclear** | No answer yet — what failed: creating "UAT PIC", or signing in with it? |

## Re-test — run 3 (2026-11-23)

By the student on the live site (Laravel `f3edea6` for G05 and the report flow G10 / E01 / E02 / OBS-6 / G09; `97d2ba7` for OBS-8, G06, G07).

| ID | Result | Notes |
|---|---|---|
| G05 | **Pass** | "Akun UAT PIC berhasil dibuat." (Staf PIC, Kasi Kesejahteraan); signed in at `/admin/login` in a private window → *Laporan Saya* + *Tiket Diselesaikan* only, both empty (no approved Kasi Kesejahteraan reports — correct since DEF-7); another department's report → 403; the same email on the villager `/login` → "Ini akun staf. Silakan masuk melalui portal admin." Observation **OBS-8** |
| G10 | **Pass** (DEF-6 fixed) | One new test report from a villager, start to finish: "Tiket Baru" went to the admin only — the PIC got nothing before approval |
| E01 | **Pass** (DEF-7 fixed) | After the admin routed it to Kasi Kesejahteraan, the report appeared in "UAT PIC"'s *Laporan Saya* and notifications; before that it wasn't listed |
| E02 | **Pass** | UAT PIC resolved it; the villager got the "resolved" notification |
| OBS-6 | **Pass** | The resolution summary (`TICKET-…md`) appeared in Drive `Resolutions/2026-11/` |
| G09 | **Pass** (DEF-8 fixed) | After deleting that file in Drive, *Perbarui Referensi Sari* showed one box at the top: "Sedang memperbarui Referensi Sari dari Google Drive… hasilnya muncul di sini (biasanya kurang dari 1 menit)." → about a minute later "Referensi Sari sudah sama dengan Google Drive (18 dokumen). Perubahan: 1 dokumen dihapus (tidak ada lagi di Drive)." |
| OBS-8 | **Pass** (after the deploy) | Edit "UAT PIC" → Peran Kepala Desa: Bagian shows "Kepala Desa (otomatis)" and the "Gantikan I Gusti Ngurah Oka Pratama" box appears. Cosmetic: the "Kepala Desa (otomatis)" text sat at the top of its box, not vertically centred → fixed the same day (flex + items-center in `partials/role-department`), live 2026-11-23 09:25 UTC as `9beedbc` |
| G06 | **Pass** | Staff #8 set back to Staf PIC first (one active Kepala Desa). (a) UAT PIC → Kepala Desa without *Gantikan*: "Sudah ada Kepala Desa aktif (I Gusti Ngurah Oka Pratama). Hanya boleh satu — centang "Gantikan" untuk menonaktifkan akun lama." (b) Deactivate the only Kepala Desa: "Kepala Desa satu-satunya yang aktif tidak bisa dinonaktifkan — laporan Darurat tidak akan punya penerima." (The old half "Kepala Desa role + Kasi Kesejahteraan department" can no longer be entered — OBS-8) |
| G07 | **Pass** | UAT PIC deactivated (grey "Tidak aktif"); signing in with it: "Akun ini telah dinonaktifkan. Hubungi admin desa." |

**After run 3 every one of the 63 cases has a final result:** all Pass
except C05, which stays a finding (= DO1, infrastructure category texts;
open). DEF-1–DEF-8 are fixed and re-tested on the live site; OBS-1–OBS-8
all have a decision. Test data left in the live database: the run-3
report, "UAT PIC" (inactive) — see OBS-7.

- **OBS-8** *Kelola Staf* form: "Kepala Desa" appears both as a role
  (*Peran*) and as a department (*Bagian*), and choosing role Kepala Desa
  still needs the department Kepala Desa picked by hand. The rule itself is
  intended (role Kepala Desa ⇔ department "Kepala Desa": the PIC pages
  route Kepala Desa by role and everyone else by department), but the form
  makes the admin enter the same thing twice. **Decision (student,
  2026-11-23): fix. Done** (Laravel run 13, live 2026-11-23 09:02 UTC as `d79c920` / `97d2ba7`): *Peran* comes
  first; Kepala Desa shows the department as "Kepala Desa (otomatis)" and
  the server fills it in; Staf PIC isn't offered the Kepala Desa
  department. **Effect on G06:** the first half ("role Kepala Desa while
  keeping Kasi Kesejahteraan") can no longer be entered — after this
  deploy, choosing Kepala Desa for "UAT PIC" must instead be refused by the
  one-Kepala-Desa rule (OBS-3) unless *Gantikan* is ticked. Don't tick it.

**Decisions on the observations (student, 2026-11-22)**

| OBS | Decision | Done |
|---|---|---|
| OBS-1 staff session on /chat | Accept (harmless; staff may want to try Sari) | — |
| OBS-2 no way home from /chat on a phone | Add "Beranda" to the chat sidebar | **Done** (Laravel run 10): sidebar link under Laporan Saya (+ the landing-page demo copy); `ChatTest` |
| OBS-3 two active Kepala Desa | Allow only one | **Done** (run 10): creating / promoting a second one is refused unless the admin ticks **"Gantikan …"**, which deactivates the old account in the same step (handover; the last Kepala Desa still can't simply be deactivated); reactivating an old one beside the current one is refused. **Live data still has two (#8, #9)** — the student changes #8 back to Staf PIC / Sekretaris Desa in Kelola Staf (allowed: not the last one) |
| OBS-4 "4,0" | Keep (correct Indonesian decimal comma) | — |
| OBS-5 admin pages cramped on a phone | Accept; report as a limitation / future work ("admin panel optimised for desktop" — staff work at the office PC, villager pages are mobile-friendly) | — |
| OBS-6 resolutions not on Drive | Upload them to Drive **and** make "Perbarui Referensi Sari" mirror Drive (a document removed from Drive leaves Sari's knowledge) | **Code done** (rag run 11 + Laravel run 10, DEF-8). **Upload fixed on the VM 2026-11-22:** the old token there had expired; new token installed after the student re-authorised (test-results DO12). Re-test: resolve a report → its summary appears in Drive `Resolutions/2026-11/`; delete it there → "Perbarui Referensi Sari" removes it from Sari |

**Other observations (not test failures)**

- **OBS-1** Staff signed in at `/admin/login` who open the landing page →
  *Tanya Sari* in the same browser use Sari as that staff account (one
  browser = one session; not a security hole — no villager data is shown).
  Decision: accept, or show a note / send staff back to their dashboard.
- **OBS-2** Phone users on `/chat` have only the logo to get back to the
  landing page. Proposal: a "Beranda" item in the chat sidebar.
- **OBS-3** Two active Kepala Desa accounts exist; the rules allow more
  than one (only the last active one is protected). Decision: keep, or
  allow only one.
- **OBS-4** "4,0" is the Indonesian decimal comma, used consistently on the
  staff pages. Proposal: keep.
- **OBS-5** Admin pages on a phone work but are cramped (designed for the
  office PC). Report as a limitation / future work.
- **OBS-6** Resolution documents now go only to the knowledge base, not to
  Google Drive: the VM has no Drive OAuth token (`drive-token.json`), so
  `resolution_service` saves them locally (known since DO9). Option: copy
  the token to the VM's `secrets/` to restore the Drive upload.
- **OBS-7** Test data: reports #22–#30 and the test villager accounts stay
  in the live database (no "[UAT]" prefix); note them in the report.

## 4. Defect log

| # | Test | What happened (steps, screenshot) | Severity | Fixed in (commit) / decision | Re-test |
|---|---|---|---|---|---|
| DEF-1 | C02 | One chat can be submitted as a report more than once: back to the chat → banner → submit again created #22 and #23 (same conversation 107). Also: the confirmation page is rendered straight from the form POST, so a refresh re-sends the report | Major | **Fixed** (Laravel run 9, 2026-11-14): form and submit lead to the existing report; redirect after submit (`/ticket/{id}/sent`); chat banner shows "Laporan #… sudah dikirim — Lihat Laporan". Deployed 2026-11-14 (6f9e0f5) | re-test C02 after deploy |
| DEF-2 | C04 | Confirmation page always says "Kembali ke Sari"; a report started from *Laporan Saya* should lead back there (and to the report itself) | Minor | **Fixed** (run 9): "Lihat Laporan" + back to Sari (chat reports) or to *Laporan Saya* (manual reports). Deployed 2026-11-14 (6f9e0f5) | re-test C04 |
| DEF-3 | D05 | CSV export shows raw English values (`approved`, `in_progress`, …) on an Indonesian staff page | Minor | **Fixed** (run 9): Indonesian headers + values as on screen, times in WITA. Deployed 2026-11-14 (6f9e0f5) | re-test D05 |
| DEF-4 | A02, H06 | Laravel's built-in validation messages are English on Indonesian pages ("The phone has already been taken.", "The message field format is invalid.") | Minor | **Fixed** (run 9): `lang/id/validation.php` (+ English additions); chat: "Pesan berisi kode yang tidak diizinkan…". Checked in the browser on the dev PC. Deployed 2026-11-14 (6f9e0f5) | re-test A02, H06 |
| DEF-5 | C02 (found while fixing DEF-2) | The confirmation page after sending a report was in **Malay** ("Aduan anda telah direkodkan… kakitangan… emel") and didn't follow the EN/ID switch | Minor | **Fixed** (run 9): Indonesian + English via `<x-t>`. Deployed 2026-11-14 (6f9e0f5) | re-test C02 |
| DEF-6 | G10 (run 2) | PIC staff of the AI-*predicted* department got "Tiket Baru" when a villager submitted — before the admin approved, and also when the admin then moved it to another department | Minor | **Fixed** (Laravel run 10, 2026-11-22): `NotificationService::onTicketCreated` → admins only; the PIC hears about it at approve/override (`ticket.assigned`); SLA warnings skip the PIC while the ticket is still unapproved. `NotificationServiceTest`. Deployed 2026-11-22 (Laravel 6a75ef8, sync message refined in f3edea6; rag 8c0d2c8 → de5b25d) | **Passed** run 3 (2026-11-23): G10 |
| DEF-7 | E02 (run 2) | A PIC's *Laporan Saya* listed (and could open) reports the admin hadn't approved yet | Minor | **Fixed** (run 10): `PicTicketController` lists/opens only tickets past "open"; the "Belum ditangani" filter became "Ditangguhkan". `PicWorkflowTest` (+1). Deployed 2026-11-22 (Laravel 6a75ef8, sync message refined in f3edea6; rag 8c0d2c8 → de5b25d) | **Passed** run 3 (2026-11-23): E01, E02 |
| DEF-8 | G09 (run 2) | "Perbarui Referensi Sari" never showed its result; and (rag P5) a document deleted from Drive stayed in Sari's knowledge, an edited one was never re-read | Minor | **Fixed**: rag run 11 — `drive_service.sync_drive_documents` mirrors Drive (new → downloaded, edited → re-indexed, removed / moved to `_Arsip` → chunks + cache deleted; an empty or failed Drive listing removes nothing), `tests/test_drive_sync.py` (6); Laravel run 10 — the page polls `admin.sync.drive.status` and shows "Referensi Sari sudah sama dengan Google Drive (21 dokumen). Perubahan: …", `KnowledgeSyncTest` (5). Deployed 2026-11-22 (Laravel 6a75ef8, sync message refined in f3edea6; rag 8c0d2c8 → de5b25d) | **Passed** run 3 (2026-11-23): G09 + a file removed from Drive left Sari |

## 5. Traceability (use case → test)

| Use case | Tests | Use case | Tests |
|---|---|---|---|
| UC-01 Login | A03, A04, G04, H03, H04 | UC-13 Review ticket | C03, D01, D09 (O7) |
| UC-01a Reset password | A05, A06 | UC-13a Approve | D02 |
| UC-02 Register | A01, A02, B05, D07 | UC-13b Override | D03, D08 |
| UC-03 Profile + password | A07, A08 | UC-13c Adjust SLA | D04, H09 |
| UC-04 Theme | A10 | UC-14 Search / filter | D01, E01, E07 |
| UC-05 Chat with Sari | B01–B05, H11 | UC-14a Export CSV | D05 |
| UC-06 RAG | B01, B02, B04 | UC-15 Walk-in | D06, D07 |
| UC-07 Submit report | C02, C04 | UC-16 Resolve + AI reply | E02, E04, E05 |
| UC-08 Category | C03, C05 (DO1) | UC-17 Knowledge base | G09 |
| UC-09 Priority | C03 | UC-18 Retrain | G08 (DO2) |
| UC-10 PIC | C03, E01 | UC-19 Dashboard | G01 |
| UC-11 Track + rate | F01–F03 | UC-20 Audit log | G02 |
| UC-12 Notifications | C03, D02, D03, D10, F01, G10, H09, H10 | UC-21 Villager accounts | G03, G04 |
| UC-23 Language | A09 | UC-22 Staff accounts | G05–G07 |
| UC-24 AI summary | C01 | UC-25 Update status | E03 |
| UC-27 Resolution → KB | F04 | UC-26 My resolved + rating | E06 |

All 32 use cases have at least one test.

## 6. Summary — run 1

| | Count |
|---|---|
| Test cases | 63 (A 10 · B 5 · C 5 · D 10 · E 7 · F 4 · G 10 · H 12) |
| Pass | 56 (4 of them with a defect logged: C02, C04, D05, H06) |
| Fail | 0 |
| Blocked | 1 (B04 — knowledge-base clean-up not done before the run) |
| Finding | 1 (C05 = DO1) |
| Not reported / not observed | 3 (E02, G09, H11) |
| Unclear — student to confirm | 2 (G05, G10) |
| Defects: critical / major / minor / cosmetic | 0 / 1 (DEF-1) / 4 (DEF-2–DEF-5) / 0 — all fixed in Laravel run 9 (2026-11-14), deployed as `6f9e0f5` the same day — to re-test on the live site |
| DO1: infrastructure texts correct | **2 of 5** |
| Date, tester, devices | 2026-11-14, the student (PC Chrome + Android phone); H09–H10 by Claude on the VM |

## 6b. Summary — final (after runs 2 and 3)

| | Count |
|---|---|
| Test cases | 63 |
| Pass | 62 |
| Fail (open) | 0 — the 3 run-2 failures (E02, G09, G10) became DEF-6–DEF-8, fixed and passed in run 3 |
| Finding | 1 (C05 = DO1, infrastructure category texts — open, an ML data limitation) |
| Defects | 8 found: critical 0 / major 1 (DEF-1) / minor 7 (DEF-2–DEF-8) / cosmetic 0 — **all fixed and re-tested on the live site** |
| Observations | 8 (OBS-1–OBS-8), each with the student's decision; changed in the app: OBS-2, OBS-3, OBS-6, OBS-8 |
| Dates, tester | 2026-11-14 (run 1), 2026-11-22 (run 2), 2026-11-23 (run 3) — the student on the live site; B04, H09, H10 by Claude on the VM |

Acceptance rule below: met (the only Major defect, DEF-1, is fixed and
re-tested; every Minor one too). Village representative sign-off: not done.

**Acceptance:** the system is accepted when every Critical and Major
defect is fixed and re-tested, and the remaining Minor/Cosmetic ones are
listed with a decision. Optional sign-off by a village representative
(name, role, date) makes this a true *user* acceptance test.

## 7. After testing

- [ ] Remove the resolutions created by the test (DO9 steps), so they don't
      change Sari's answers
- [ ] Deactivate the test villagers ("UAT PIC" — done 2026-11-23, G07); note the [UAT] report
      numbers (reports can't be deleted in the app — they stay as test data
      in the dashboard numbers; say so in the report)
- [x] Copy the results into `test-results.txt` (section 4d, 2026-11-23)
- [ ] Copy the defects into the report's testing chapter
