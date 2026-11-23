# Use case descriptions (appendix draft)

Bantu Desa AI Help Desk, **iteration 3 use case diagram**
(`use-case-diagram.drawio`, Figure 4.15): all **32** use cases, with the
same names and numbers as the diagram. Each one was checked against the code
on **2026-11-11** (Laravel `40cedfa`, rag `71ba88c`).

- **Body or appendix:** keep the use cases your chapter already describes
  in full in the body, and use the others here as the appendix. Every entry
  uses the same compact template.
- **Implemented in:** each entry ends with this line (controller /
  service), so a marker can trace the description to the code. Delete it if
  the report doesn't need it.
- **Shared assumptions:** "Signed in" means UC-01 has succeeded.
  Deactivated accounts can't sign in. Staff pages are Indonesian only.
- **Actors:** Guest, Villager (inherits Guest), Village Staff (abstract:
  Admin, PIC), Kepala Desa (inherits PIC). «system» actors: Google Gemini
  API, Google Drive, Email Service (Gmail SMTP), Laravel Scheduler.

---

## Shared use cases (all signed-in users)

### UC-01 Login / Authenticate User
- **Actors:** Villager, Village Staff (Admin, PIC, Kepala Desa)
- **Relations:** extended by UC-01a Reset Password [forgot password]
- **Description:** A user signs in, and the system sends them to the home
  page for their role.
- **Preconditions:** The user has an active account.
- **Main flow:**
  1. A villager opens `/login` and enters a phone number **or** email plus a
     password. Staff use `/admin/login` with their email.
  2. The user completes the Cloudflare Turnstile check and submits.
  3. The system validates the credentials, checks the role belongs to this
     portal, and checks the account is active.
  4. The system starts a session ("remember me" optional) and attaches any
     guest chats from this browser to the account.
  5. The system redirects by role: villager → `/chat` (or the page they were
     trying to open), admin → `/admin/tickets`, PIC / Kepala Desa →
     `/pic/tickets`.
- **Alternative / exception flows:**
  - Wrong credentials → "invalid" message, no session.
  - The account belongs to the other portal (e.g. staff on `/login`) →
    refused, no session.
  - Account deactivated → "Akun ini telah dinonaktifkan…".
  - Turnstile not passed → bot-check message.
  - More than 5 attempts a minute → throttled (HTTP 429).
- **Postconditions:** An authenticated session exists for the user's role.
- **Implemented in:** `Auth\AuthController@login`, `Admin\AuthController@login`.

### UC-01a Reset Password
- **Actors:** Villager, Village Staff; Email Service (Gmail SMTP)
- **Relations:** «extend» UC-01 [forgot password]
- **Description:** A user who has forgotten their password sets a new one
  through an emailed link.
- **Preconditions:** The user is not signed in.
- **Main flow:**
  1. The user chooses "Lupa kata sandi?", enters an email or phone number,
     passes Turnstile and submits.
  2. The system creates a single-use token valid for 30 minutes and emails
     a reset link to the account's email address. For a phone number, the
     link goes to the email linked to that phone.
  3. The system shows the same generic message whether or not an account
     exists.
  4. The user opens the link, enters a new password (min. 8, confirmed) and
     submits.
  5. The system saves the password, ends the user's other sessions, rotates
     the remember token and records `password.reset` in the audit log.
- **Alternative / exception flows:**
  - Phone-only account (no email) → the user is told to reset in person at
    the village office.
  - Expired or used token → refused.
  - More than 5 requests a minute → throttled.
- **Postconditions:** The password is changed and old sessions are ended.
- **Implemented in:** `Auth\PasswordResetController`.

### UC-04 Switch Theme
- **Actors:** Villager, Village Staff
- **Description:** The user switches the interface between light, dark and
  system theme.
- **Preconditions:** Signed in, on a page that supports dark mode.
- **Main flow:**
  1. A villager opens *Pengaturan → Tampilan*; staff open the account menu
     → *Tampilan*.
  2. The user chooses Terang (light), Gelap (dark) or Sistem (system).
  3. The page changes at once. The choice is saved in this browser and
     applied before the next page is drawn (no flash).
- **Postconditions:** Later pages in this browser use the chosen theme.
- **Notes:** Stored per browser (`localStorage 'bd-theme'`), not per account.
  The landing page and login pages always stay light.
- **Implemented in:** `partials/theme-init`, `window.bdSetTheme()`.

### UC-12 Receive Notifications
- **Actors:** Villager, Village Staff; Laravel Scheduler (SLA warnings)
- **Description:** Users are told about events on the reports that concern
  them, inside the app.
- **Preconditions:** Signed in.
- **Main flow:**
  1. An event creates notifications for the right people:

     | Event | Who is notified |
     |---|---|
     | Report created | admins only (the PIC hears about it at approval — UAT DEF-6) |
     | Approved / overridden | PIC department + the escalation contact (darurat → Kepala Desa, tinggi → Sekretaris Desa) + the villager |
     | Resolved | the villager (asked to rate) |
     | SLA at risk / overdue | PIC + admins (+ Kepala Desa when overdue); the PIC only once the report is approved |
     | Retrain started | admins |

  2. The bell icon checks the unread count every 60 s and shows a badge.
  3. The user opens *Notifikasi*, sees the list and follows a link to the
     report.
  4. The system marks the notification read, or all of them with "read
     all".
- **Alternative / exception flows:**
  - The user who caused the event is never notified.
  - Deactivated accounts are skipped.
  - A notification failure never stops the action that caused it.
- **Postconditions:** Notifications are stored in `app_notifications` and
  marked read when opened.
- **Notes:** The Laravel Scheduler runs `sla:notify` every 15 minutes and
  sends each SLA warning at most once per ticket per status. In-app only:
  no email or SMS.
- **Implemented in:** `NotificationService`, `NotificationController`,
  `NotifySlaWarnings`.

---

## Guest and villager use cases

### UC-02 Register Account
- **Actors:** Guest
- **Description:** A resident creates a villager account so they can submit
  and track reports.
- **Preconditions:** Not signed in.
- **Main flow:**
  1. The guest opens `/register` and enters a phone number, name, optional
     email and password (with confirmation).
  2. The guest passes Turnstile and submits.
  3. The system validates the input; phone and email must be unique.
  4. The system creates the account (role villager).
  5. The system links any walk-in reports with the same phone number
     (`Ticket::claimByPhone`).
  6. The system signs the user in and returns them to the page they came
     from (e.g. the report form), else `/chat`.
- **Alternative / exception flows:**
  - Phone or email already registered (including on a deactivated
    account) → validation error.
  - Turnstile not passed → bot-check message.
  - More than 5 attempts a minute → throttled (since O6, 2026-11-11).
- **Postconditions:** A villager account exists and is signed in. The
  browser's guest chats belong to it.
- **Notes:** Phone ownership is not verified (OTP is future work).
- **Implemented in:** `Auth\AuthController@register`.

### UC-23 Switch Language (EN/ID)
- **Actors:** Guest (inherited by Villager)
- **Description:** The user switches the villager-facing pages between
  Indonesian and English.
- **Preconditions:** None.
- **Main flow:**
  1. The user taps the EN/ID switch.
  2. The page text changes at once.
  3. The choice is saved in the browser and sent to the server, so pages
     the server renders (messages, report language) follow it.
- **Postconditions:** Later villager pages use the chosen language. New
  reports record it in `tickets.language`.
- **Notes:** Staff (admin/PIC) pages are Indonesian only.
- **Implemented in:** `public/js/lang.js`, `lang-sync.js`,
  `LanguageController@switch`.

### UC-05 Interact with Chatbot (Sari)
- **Actors:** Guest, Villager
- **Relations:** «include» UC-06; extended by UC-07 [Sari suggests a report
  after 3 unclear answers]
- **Description:** The user asks Sari questions about village services in
  Indonesian or English.
- **Preconditions:** None. Guests can chat without an account.
- **Main flow:**
  1. The user opens `/chat` and types a question, or taps a suggested one.
  2. The system saves the message.
  3. The system works out how many unclear replies came in a row, adds the
     previous question to very short replies such as "ya", and sends the
     last 6 messages to the AI service.
  4. The system gets Sari's reply (UC-06): an answer with sources, or a
     clarifying question.
  5. The system shows the reply and adds the chat to the sidebar history.
- **Alternative / exception flows:**
  - Fourth unclear turn in a row → Sari suggests a report. The chat is
    frozen and a *Kirim Laporan* banner leads to UC-07. A guest is asked to
    sign in first, and the chat moves with them.
  - AI service busy → "Sari sedang sibuk…", which doesn't count as an
    unclear turn.
  - AI service down → "Layanan AI tidak dapat dihubungi".
  - More than 30 messages a minute → throttled.
- **Postconditions:** The conversation and its messages are stored, with
  confidence and sources.
- **Implemented in:** `ChatController@send`, `RagService::query`.

### UC-07 Submit Service Ticket
- **Actors:** Villager
- **Relations:** «extend» UC-05 [Sari suggests a report]; «include» UC-08,
  UC-09, UC-10; extended by UC-24 [opened from a chat]
- **Description:** The villager submits a report (complaint or service
  request) to the village office.
- **Preconditions:** Signed in as a villager.
- **Main flow:**
  1. The villager opens the report form from Sari's banner or from *Laporan
     Saya → Laporan baru*.
  2. When opened from a chat, the subject and description come prefilled
     (UC-24).
  3. The villager checks or edits the subject and description and submits.
  4. The system copies name, phone and email from the account and saves the
     report as `open`, owned by the villager.
  5. The system runs ML triage (UC-08/09/10) and saves the prediction for
     the admin to review.
  6. The system sets the SLA deadline from the predicted priority.
  7. The system notifies the admins (UC-12) and redirects to a confirmation page with the report number,
     a link to the report and a way back (to Sari for a chat report, to
     *Laporan Saya* otherwise). Refreshing that page sends nothing again.
- **Alternative / exception flows:**
  - The chat was already sent as a report → the form and the submit lead
    to that report instead (one chat = one report, since DEF-1,
    2026-11-14); the chat's banner shows "Laporan #… sudah dikirim".
  - ML service unavailable → the report is still saved. Its prediction row
    stays empty, the SLA defaults to *sedang*, and the admin routes it by
    hand (UC-13b).
  - Validation error → the form returns with the input kept.
  - More than 10 reports a minute → throttled.
- **Postconditions:** A ticket exists with status `open`, an
  `ml_predictions` row (`pending`) and an SLA deadline.
- **Implemented in:** `TicketController@create` / `@store`.

### UC-11 Track and Rate Ticket
- **Actors:** Villager
- **Description:** The villager follows their reports and rates the service
  once a report is resolved.
- **Preconditions:** Signed in as a villager. The report is theirs
  (`tickets.user_id`).
- **Main flow:**
  1. The villager opens *Laporan Saya* and sees their reports with status
     pills (*Menunggu verifikasi*, *Sedang diproses*, *Ditangguhkan*,
     *Selesai*).
  2. The villager opens a report: a 4-step progress tracker, the details
     and, once resolved, *Tindakan penyelesaian* (who resolved it and the
     resolution notes).
  3. For a resolved, unrated report, the villager gives 1–5 stars and an
     optional comment (max. 500 characters) and submits.
  4. The system saves the rating and shows the stars.
- **Alternative / exception flows:**
  - Not the owner → 404.
  - Report not resolved, or already rated → refused with a bilingual
    message.
- **Postconditions:** `tickets.rating`, `rating_comment` and `rated_at` are
  stored, and appear in the dashboard and the PIC's rating.
- **Implemented in:** `MyReportsController`, `RatingController@store`.

### UC-03 Manage Profile and Password
- **Actors:** Villager
- **Description:** The villager updates their contact details or changes
  their password.
- **Preconditions:** Signed in as a villager.
- **Main flow:**
  1. The villager opens *Profil* from the account menu and edits name,
     phone and email (at least one of phone or email is required).
  2. When the phone or email changes, the system asks for the current
     password.
  3. The system saves the profile and records `profile.updated`.
  4. Alternatively, in *Pengaturan* the villager enters the current
     password and a new one (min. 8, confirmed).
  5. The system saves the new password, ends the villager's other sessions
     and records `password.changed`.
- **Alternative / exception flows:**
  - Wrong current password → error.
  - Phone or email already used by another account → error.
- **Postconditions:** The profile or password is updated. Reports and chats
  stay with the account (owned by user id).
- **Notes:** Villagers only; staff accounts are managed by the Admin (UC-21,
  UC-22).
- **Implemented in:** `ProfileController`, `SettingsController`.

---

## AI use cases (system side)

### UC-06 Query Knowledge Base via RAG
- **Actors:** Google Gemini API
- **Relations:** «include» of UC-05
- **Description:** The system finds the most relevant passages in the
  village documents and has Gemini answer from them, or ask for more
  detail.
- **Preconditions:** The knowledge base has been indexed (UC-17).
- **Main flow:**
  1. The AI service rewrites a follow-up question into a full question
     using the chat history (Gemini). This is skipped for the first message.
     An English question is also translated into an Indonesian search
     query (one short Gemini call), because the documents are Indonesian;
     the answer still uses the original question and stays in English.
  2. It embeds the question (Gemini embedding) and finds the 10 nearest
     chunks, and the 10 best keyword (BM25) matches.
  3. It merges the two lists with Reciprocal Rank Fusion and keeps the top 3
     chunks.
  4. Confidence = cosine similarity of the best vector match. At **0.65 or
     more**, Gemini answers only from the 3 chunks, in the question's
     language, and lists the sources.
  5. The reply goes back to Laravel.
- **Alternative / exception flows:**
  - Confidence below 0.65, or Gemini says the chunks don't hold the answer
    (NOT_FOUND):
    - attempts 1–3 → a clarifying question (Gemini);
    - attempt 4 → `suggest_ticket = true`.
  - Gemini rate-limited or overloaded → retried. If the 22 s budget runs out,
    a busy reply comes back (confidence null).
- **Postconditions:** A reply with confidence, sources and the
  `suggest_ticket` flag.
- **Implemented in:** `rag_service.query_knowledge_base`, `hybrid_retrieve`,
  `generate_answer`.

### UC-24 Generate AI Report Summary
- **Actors:** Google Gemini API
- **Relations:** «extend» UC-07 [opened from a chat]
- **Description:** The system turns the chat into a report subject and a
  structured description so the villager doesn't retype it.
- **Preconditions:** The report form was opened from one of the user's own
  chats (`?chat=`).
- **Main flow:**
  1. The system sends the chat messages to the AI service (`/summarise`).
  2. Gemini returns an Indonesian subject and summary.
  3. The form shows them prefilled, with an "Ringkasan AI" badge.
- **Alternative / exception flows:**
  - No answer within 15 s, or an error → the subject falls back to the last
    villager message (80 characters) and the description to the raw chat
    transcript.
  - The chat is not the user's → 404.
- **Postconditions:** The form is prefilled. Nothing is saved until the
  villager submits (UC-07).
- **Implemented in:** `TicketController@create`,
  `rag_service.summarise_conversation`.

### UC-08 Auto-Categorise Ticket
- **Relations:** «include» of UC-07 and UC-15
- **Description:** The system predicts the report's category.
- **Main flow:**
  1. When a report is saved, Laravel sends its text to `/predict`.
  2. A fine-tuned IndoBERT model predicts one of 9 categories (e.g.
     *Infrastruktur dan Pemukiman Desa*, *Air Bersih dan Sanitasi*) with a
     confidence.
  3. The prediction is stored in `ml_predictions` as `pending` for the
     admin to approve or override (UC-13).
- **Alternative / exception flows:** Service unavailable → the prediction row
  stays empty; the admin categorises by hand.
- **Quality:** Test set weighted F1 0.7832, macro F1 0.7831 (rag
  `docs/testing/per-class-f1-2026-11-11.txt`).
- **Implemented in:** `ml_service.predict`,
  `TicketController@store` / `AdminCreateTicketController@store`.

### UC-09 Auto-Prioritise Ticket
- **Relations:** «include» of UC-07 and UC-15
- **Description:** The system predicts the report's priority, which sets
  its SLA deadline.
- **Main flow:**
  1. The same `/predict` call runs a second fine-tuned IndoBERT model.
  2. It predicts *darurat*, *tinggi*, *sedang* or *rendah* with a confidence.
  3. The system sets the SLA deadline from it: 24 h, 72 h, 7 days or 14 days
     from creation.
- **Alternative / exception flows:** No prediction → SLA uses *sedang*.
  Admin approval or override recalculates the deadline.
- **Quality:** Weighted F1 0.6819, macro F1 0.6934. *Sedang* and *tinggi* are
  the hardest classes.
- **Implemented in:** `ml_service.predict`, `SlaService::calculateDeadline`.

### UC-10 Recommend PIC Department
- **Relations:** «include» of UC-07 and UC-15
- **Description:** The system recommends which department should handle
  the report.
- **Main flow:**
  1. The same `/predict` call embeds the text with frozen IndoBERT.
  2. A calibrated LinearSVC predicts Kasi Pelayanan, Kasi Pemerintahan,
     Kasi Kesejahteraan or Sekretaris Desa.
  3. The admin approves or overrides the suggestion (UC-13). Only then is
     the chosen department's PIC staff notified (UC-12) and able to see and
     work on the report, together with the escalation contact.
- **Alternative / exception flows:** No prediction → no department; the
  admin assigns one by override.
- **Quality:** Weighted F1 0.8024, macro F1 0.7360. Kasi Pemerintahan
  recall 0.345, so the admin's check matters.
- **Implemented in:** `ml_service.predict` (`triage_model.joblib`).

### UC-27 Add Resolution to Knowledge Base
- **Actors:** Google Drive (also Gemini)
- **Relations:** «include» of UC-16
- **Description:** When a report is resolved, the system writes an
  anonymised summary of the solution into Sari's knowledge base, so similar
  questions can be answered next time.
- **Preconditions:** A report has just been resolved (UC-16).
- **Main flow:**
  1. In the background (the PIC doesn't wait), Laravel sends the report,
     the resolution notes and the department to the AI service
     (`/resolve-sync`).
  2. Gemini writes an anonymised Markdown document: problem, steps taken,
     unit, time to resolve, tips for villagers.
  3. The system uploads it to Drive `Resolutions/YYYY-MM/`, or saves it
     locally when there is no Drive token.
  4. The system chunks and embeds it, and adds it to the knowledge base,
     replacing any earlier version for that ticket. Because it is in Drive,
     staff can correct or delete it there; the next sync (UC-17) follows
     (checked in UAT run 3, OBS-6).
- **Alternative / exception flows:** Any failure is only logged; the report
  stays resolved.
- **Postconditions:** Sari can retrieve the resolution in later chats.
- **Implemented in:** `PicTicketController::syncResolution`,
  `resolution_service.process_resolution`.

---

## PIC and Kepala Desa use cases

### UC-16 Resolve Ticket with AI Reply
- **Actors:** PIC, Kepala Desa (inherited); Google Gemini API
- **Relations:** «include» UC-27
- **Description:** The PIC closes a report with resolution notes. Gemini can
  draft the reply to the villager.
- **Preconditions:**
  - Signed in as a PIC of the report's department, or Kepala Desa for
    reports escalated to them.
  - The report has been approved: status `in_progress` or `Ditangguhkan`.
- **Main flow:**
  1. The PIC opens the report and optionally types a short note on what was
     done, then presses *Buat Balasan AI*.
  2. The system sends the report to the AI service (`/ai-reply`).
  3. Gemini returns the villager's tone (*sangat marah*, *kecewa*, *netral*,
     *sopan*) and a matching reply draft.
  4. The PIC edits the draft if needed and presses *Pakai Balasan Ini*,
     which copies it into *Catatan Penyelesaian*.
  5. The PIC presses *Tandai Selesai*.
  6. The system saves status `resolved`, `resolved_by`, `resolved_at` and the
     notes (min. 10 characters), records `ticket.resolved` and notifies the
     villager (UC-12).
  7. The system adds the resolution to the knowledge base (UC-27).
- **Alternative / exception flows:**
  - The PIC may skip the AI and write the notes themselves.
  - AI unavailable → "Layanan AI sedang tidak tersedia".
  - Report still `open` (not approved) → not in the PIC's list, and
    opening it is refused (403) — UAT DEF-7.
  - Report already resolved → can't be resolved again.
- **Postconditions:** The report is resolved. The villager can read the
  notes on the report page and rate it (UC-11).
- **Notes:** The draft is not saved or sent by itself; only the submitted
  notes reach the villager. There is no email.
- **Implemented in:** `Pic\PicTicketController@generateReply`, `@resolve`.

### UC-25 Update Ticket Status
- **Actors:** PIC, Kepala Desa
- **Description:** The PIC marks an approved report as in progress or on
  hold while working on it.
- **Preconditions:** As UC-16. The report is `in_progress` or `Ditangguhkan`.
- **Main flow:**
  1. On the report page the PIC chooses *Sedang ditangani* or
     *Ditangguhkan* and presses *Simpan Status*.
  2. The system saves the new status and records `ticket.status_updated`.
  3. The villager's tracker shows the change.
- **Alternative / exception flows:**
  - Same status chosen → "Status tidak berubah", nothing logged.
  - Choosing *resolved* here requires resolution notes and behaves like
    UC-16.
  - Report not approved yet → refused.
- **Postconditions:** The status has changed. The SLA clock keeps running
  while on hold.
- **Implemented in:** `Pic\PicTicketController@updateStatus`.

### UC-26 View My Resolved Tickets and Rating
- **Actors:** PIC, Kepala Desa
- **Description:** The PIC sees the reports they personally resolved and the
  villagers' ratings for them.
- **Preconditions:** Signed in as PIC or Kepala Desa.
- **Main flow:**
  1. The PIC opens *Tiket Diselesaikan*.
  2. The system shows the PIC's average rating, number of ratings, a 1–5
     star breakdown, and their resolved reports (10 per page, newest
     first).
  3. The PIC opens a report to see its details.
- **Postconditions:** None (read only).
- **Notes:** The rating is personal (`tickets.resolved_by`). The same
  average shows on *Laporan Saya*.
- **Implemented in:** `Pic\PicTicketController@resolved`.

### UC-14 Search and Filter Tickets
- **Actors:** Admin, PIC
- **Description:** Staff narrow the report list to what they need to act
  on.
- **Preconditions:** Signed in as staff.
- **Main flow (Admin, *Laporan Masuk*):**
  1. The admin sets any combination of:
     - text search (subject, description, name, phone, email, or `#id`);
     - status, priority, category;
     - SLA state (on track, at risk, overdue);
     - created-date range.
  2. The system lists the matching reports. Priority and category use the
     admin's choice if set, else the AI prediction.
- **Main flow (PIC, *Laporan Saya*):**
  1. The PIC filters by status and by SLA (at risk, overdue).
  2. The system lists only the reports the PIC may see, and only once the
     admin has approved them (status past `open`):
     - a regular PIC: their department's reports;
     - the Sekretaris Desa: their own department's reports plus *tinggi*
       escalations;
     - Kepala Desa: *darurat* escalations.
- **Alternative / exception flows:** Unknown filter values are ignored. An
  empty result shows an empty-state message.
- **Postconditions:** None (read only).
- **Notes:** PICs have no text search and can't export (UC-14a).
- **Implemented in:** `Admin\AdminTicketController@index`,
  `Pic\PicTicketController@index`.

---

## Admin use cases

### UC-13 Review and Manage Ticket
- **Actors:** Admin
- **Relations:** extended by UC-13a, UC-13b, UC-13c
- **Description:** The admin reviews a new report and the AI's suggestion
  before it reaches a department.
- **Preconditions:** Signed in as admin.
- **Main flow:**
  1. The admin opens *Laporan Masuk*. It shows 4 KPI cards (waiting for
     review, overdue, in progress, this month vs last month) and the queue.
  2. The admin opens a report. It shows the subject, description, contact,
     the villager's chat (when it came from one), the AI's category,
     priority and department with confidences, and the SLA badge.
  3. The admin decides: approve (UC-13a), override (UC-13b) and/or adjust
     the deadline (UC-13c).
- **Alternative / exception flows:** Report without a prediction → only the
  manual routing form is shown.
- **Postconditions:** Depends on the extension used.
- **Implemented in:** `Admin\AdminTicketController@index` / `@show`.

### UC-13a Approve AI Recommendation
- **Actors:** Admin
- **Relations:** «extend» UC-13
- **Description:** The admin accepts the AI's category, priority and
  department.
- **Preconditions:** The report is `open` and has a prediction.
- **Main flow:**
  1. The admin presses *Setujui Saran AI*.
  2. The system:
     - marks the prediction `approved` and the report `in_progress`;
     - sets the escalation (darurat → Kepala Desa, tinggi → Sekretaris
       Desa);
     - recalculates the SLA deadline;
     - records `ticket.approved`.
  3. The system notifies the PIC department, the escalation contact and the
     villager (UC-12).
  4. The system checks whether a labelled-ticket threshold (50, 100, 200,
     500, 1000) has been reached, and if so starts a retrain (UC-18).
- **Alternative / exception flows:** The report is no longer `open` (e.g.
  approved in another tab, or already resolved) → refused, nothing changes
  (since O7, 2026-11-12).
- **Postconditions:** The PIC can now work on the report. The approved
  labels count as human-validated training data.
- **Implemented in:** `Admin\AdminTicketController@approve`.

### UC-13b Override AI Recommendation
- **Actors:** Admin
- **Relations:** «extend» UC-13
- **Description:** The admin corrects the AI's suggestion, or routes a report
  that has none.
- **Preconditions:** The report is `open`.
- **Main flow:**
  1. The admin chooses the category (9 options), priority (darurat /
     tinggi / sedang / rendah) and department, and saves.
  2. The system stores the admin values and marks the prediction
     `overridden` (creating the row if there was no prediction).
  3. The rest is as UC-13a steps 2–4: status `in_progress`, escalation, SLA
     recalculated, notifications, retrain check. The audit entry is
     `ticket.overridden`.
- **Alternative / exception flows:**
  - A missing or invalid field → validation error.
  - The report is no longer `open` → refused, nothing changes (since O7).
- **Postconditions:** The report is routed with the admin's labels, which
  become training data.
- **Implemented in:** `Admin\AdminTicketController@override`.

### UC-13c Adjust SLA Deadline
- **Actors:** Admin
- **Relations:** «extend» UC-13
- **Description:** The admin moves a report's deadline, for example while
  waiting for equipment.
- **Preconditions:** The report is not yet resolved.
- **Main flow:**
  1. The admin enters a new deadline in WITA (Bali time) and a reason, and
     saves.
  2. The system stores the deadline (in UTC) and records
     `ticket.sla_updated` with the reason.
- **Alternative / exception flows:**
  - No reason → error.
  - Report resolved → the deadline is locked.
  - A later approve or override recalculates the deadline from the
    priority.
- **Postconditions:** The SLA badge and warnings use the new deadline.
- **Implemented in:** `Admin\AdminTicketController@updateSla`.

### UC-14a Export Tickets to CSV
- **Actors:** Admin
- **Relations:** «extend» UC-14 (Admin only)
- **Description:** The admin downloads the filtered report list as a
  spreadsheet.
- **Preconditions:** Signed in as admin.
- **Main flow:**
  1. On *Laporan Masuk*, with any filters set (UC-14), the admin presses
     *Unduh CSV*.
  2. The system streams a CSV of exactly the filtered list. It holds:
     - ID, subject, description;
     - contact (name, phone, email);
     - status, effective priority, category, department, AI status,
       source (online / walk-in);
     - SLA deadline and state, breached, rating;
     - created and resolved dates.
  3. The system records `tickets.exported`.
- **Alternative / exception flows:** More than 10 exports a minute →
  throttled.
- **Postconditions:** A CSV file is downloaded.
- **Notes:** Cells starting with `= + - @` are prefixed with `'` so they
  can't run as spreadsheet formulas (CSV injection).
- **Implemented in:** `Admin\AdminTicketController@export`.

### UC-15 Create Walk-in Ticket
- **Actors:** Admin
- **Relations:** «include» UC-08, UC-09, UC-10
- **Description:** The admin records a report for a resident who came to the
  village office in person.
- **Preconditions:** Signed in as admin.
- **Main flow:**
  1. The admin opens *Buat Laporan Langsung* and enters:
     - the resident's name;
     - their phone (optional);
     - subject and description (min. 10 characters);
     - optionally, a priority chosen by the admin.
  2. On entering the phone number, the system looks it up and shows the
     name of any matching villager account.
  3. The admin may tick "Link to X's account".
  4. The admin submits.
  5. The system saves the report as `open` (source walk-in, language
     Indonesian, created by the admin). It is linked to the account only if
     ticked and still matching.
  6. ML triage runs (UC-08/09/10). The SLA is set from the admin's priority
     if given, else the predicted one, else *sedang*.
  7. The system records `ticket.walkin_created` and notifies (UC-12).
- **Alternative / exception flows:** No matching account → saved unlinked.
  The resident's later registration with that phone claims it (UC-02).
- **Postconditions:** A ticket exists, with no chat attached.
- **Implemented in:** `Admin\AdminCreateTicketController`.

### UC-17 Manage Knowledge Base
- **Actors:** Admin; Google Drive
- **Description:** The admin updates the documents Sari answers from.
- **Preconditions:**
  - Signed in as admin.
  - The village documents (PDF) are in the shared Google Drive folder,
    managed in Drive itself.
- **Main flow:**
  1. The admin presses *Perbarui Referensi Sari* on *Laporan Masuk*.
  2. The system asks the AI service to sync (`/sync-drive`, background job)
     and records `knowledge.synced`.
  3. The AI service makes the knowledge base mirror the Drive folder: new
     files are downloaded, edited files are read again, and files deleted
     from Drive (or moved to `_Arsip`) are removed from the knowledge base.
  4. It extracts the text of new and edited files (pdfplumber, or Tesseract
     OCR for scanned PDFs), chunks them and embeds them (Gemini).
  5. The page polls the job and shows the result in one box at the top,
     e.g. "Referensi Sari sudah sama dengan Google Drive (18 dokumen).
     Perubahan: 1 dokumen dihapus".
  6. The BM25 index is rebuilt on the next question.
- **Alternative / exception flows:**
  - AI service unavailable → error message.
  - Files already indexed and unchanged are skipped.
  - An empty or failed Drive listing removes nothing (safety rule).
  - More than 3 syncs an hour → throttled.
- **Postconditions:** Sari answers from exactly the documents in the Drive
  folder (UC-06).
- **Notes (current limits):**
  - Word files are downloaded but not indexed (rag observation P2).
- **Implemented in:** `Admin\AdminTicketController@syncDrive`,
  `drive_service`, `ingest_service`.

### UC-18 Retrain Models (HITL)
- **Actors:** Admin
- **Description:** The category and priority models are retrained on
  reports the admin has validated (human in the loop). A new model replaces
  the old one only if it scores better.
- **Preconditions:** Signed in as admin. At least **50** labelled
  (approved or overridden) reports exist.
- **Main flow:**
  1. The admin opens *Pengaturan AI*. It shows the current champion models,
     the number of labelled reports, where retraining runs (CPU or GPU) and
     the retrain history.
  2. The admin presses *Latih Ulang* and confirms.
  3. The system starts a background job (`/retrain`), records
     `ml.retrain_started` and notifies the other admins.
  4. The page polls the job's progress.
  5. The AI service fine-tunes IndoBERT on the synthetic data plus the real
     labelled reports, for category and then priority.
  6. It scores the current champion and the challenger on the same test
     set.
  7. The challenger replaces the champion only if its weighted F1 is
     **strictly higher**; the old champion file is kept as a backup.
- **Alternative / exception flows:**
  - Fewer than 50 labelled reports → the button is locked, or the job is
    skipped.
  - A retrain already running → "sedang berjalan".
  - Service unavailable → error.
  - Automatic start: after an approve or override reaches 50 / 100 / 200 /
    500 / 1000 labelled reports (`ml.retrain_auto`, once per threshold).
- **Postconditions:** The champion files point to the better model, and
  `/predict` uses it from the next request.
- **Notes:** The PIC model is not retrained. A tie keeps the current
  champion (P4).
- **Implemented in:** `Admin\AdminMlController`, `retrain_service`.

### UC-19 View Analytics Dashboard
- **Actors:** Admin
- **Description:** The admin sees how the service performs over a chosen
  period.
- **Preconditions:** Signed in as admin.
- **Main flow:**
  1. The admin opens *Dasbor* and chooses 7, 30 or 90 days (default 30).
  2. The system shows four headline tiles, each compared with the previous
     period: reports, on-time %, average resolution time, satisfaction.
  3. Below them: the reports-per-day trend, status breakdown, category and
     priority bars, AI suggestions approved, the 1–5 rating breakdown, and
     villager figures (accounts, new, active, % of chats solved by Sari
     without a report, new registrations).
  4. *Lihat tabel* shows each chart's numbers as a table.
- **Postconditions:** None (read only).
- **Notes:** The figures are cached for 5 minutes per period.
- **Implemented in:** `Admin\AdminDashboardController`, `DashboardService`.

### UC-20 View Audit Log
- **Actors:** Admin
- **Description:** The admin reviews who did what in the system.
- **Preconditions:** Signed in as admin.
- **Main flow:**
  1. The admin opens *Log Aktivitas*.
  2. The system lists the audit entries, newest first, 50 per page: time,
     user, action (in Indonesian), target, old and new values, IP address.
- **Postconditions:** None (read only).
- **Notes:**
  - Logged actions include ticket approve, override, resolve, status, SLA,
    walk-in and export, account changes, password changes and resets,
    knowledge sync and retrains.
  - Passwords are never logged.
  - The page has no filters (pagination only).
- **Implemented in:** `Admin\AuditLogController@index`, `AuditLog::log`.

### UC-21 Manage Villager Accounts
- **Actors:** Admin
- **Description:** The admin maintains villager accounts.
- **Preconditions:** Signed in as admin.
- **Main flow:**
  1. The admin opens *Kelola Warga*. Active accounts are listed first.
  2. The admin chooses an account and either:
     - edits name, phone or email (at least one of phone or email) →
       `user.updated`;
     - resets the password, which ends the user's sessions →
       `user.password_reset`;
     - deactivates or reactivates it → `user.deactivated` /
       `user.reactivated`.
- **Alternative / exception flows:**
  - The account is staff → redirected to *Kelola Staf*; writes → 403.
  - Duplicate phone or email → validation error.
- **Postconditions:** The account is updated. A deactivated villager can't
  sign in, but their reports and chats stay.
- **Notes:** There is no delete.
- **Implemented in:** `Admin\AdminUserController`.

### UC-22 Manage Staff Accounts
- **Actors:** Admin
- **Description:** The admin creates and maintains PIC and Kepala Desa
  accounts.
- **Preconditions:** Signed in as admin.
- **Main flow:**
  1. The admin opens *Kelola Staf* and creates an account: name, email
     (required, used to sign in), phone, role (*Peran*: Staf PIC or Kepala
     Desa), department (*Bagian*) and password → `staff.created`. For a
     Kepala Desa the department is filled in automatically ("Kepala Desa
     (otomatis)"); a Staf PIC chooses one of the four other departments.
  2. Or the admin edits an account (role, department, contact) →
     `staff.updated`, logging only the changed fields.
  3. Or resets the password → `staff.password_reset`.
  4. Or deactivates or reactivates the account.
- **Alternative / exception flows:**
  - Role Kepala Desa ⇔ department "Kepala Desa" (enforced; the form sets
    it — UAT OBS-8).
  - Only one active Kepala Desa (UAT OBS-3): creating or promoting a second
    one is refused unless the admin ticks *Gantikan …*, which deactivates
    the old one in the same step. Reactivating an old Kepala Desa beside
    the current one is refused.
  - The last active Kepala Desa can't be demoted or deactivated.
  - Admin and villager accounts can't be managed here (403).
  - A password or role change signs the user out.
- **Postconditions:** The staff account is created or updated.
- **Notes:** There is no delete; the admin account itself is not managed in
  the app.
- **Implemented in:** `Admin\StaffController`.
