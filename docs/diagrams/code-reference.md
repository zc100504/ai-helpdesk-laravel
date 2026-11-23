# Code reference for the UML diagrams (class diagram, structure chart, sequence)

Extracted from the code on **2026-11-11** (Laravel `40cedfa` + uncommitted
records, rag `71ba88c`). Routes from `php artisan route:list --except-vendor`;
models, services and Python functions parsed from the source files. Regenerate
if the code changes.

**Changes in the code since this snapshot** (checked 2026-11-23, Laravel
`9beedbc`) — use these when drawing the diagrams:
- Routes: + `admin.sync.drive.status` (2026-11-22) and `privacy` (`/privasi`,
  2026-11-22) — 71 routes now; both are in the table in section 1.
- `NotificationService::onTicketCreated` notifies the **admins only** (UAT
  DEF-6, 2026-11-22); the PIC department first hears at
  `onTicketApproved`. SLA warnings skip the PIC while the ticket is `open`.
- A PIC or Kepala Desa can't list or open an `open` (unapproved) ticket at
  all — 403 (UAT DEF-7, 2026-11-22). The "view only" note under O3 below
  is out of date.
- `StaffController`: only one active Kepala Desa (`replace_kepala`
  handover, OBS-3); the form fills in the Kepala Desa department
  (`validateStaff` + partial `admin/staff/partials/role-department`,
  OBS-8, 2026-11-23).
- rag: `drive_service.sync_drive_documents` mirrors Drive (adds, re-reads
  and removes); ingest no longer writes English summaries;
  `rag_service.translate_for_retrieval` turns English questions into an
  Indonesian search query (2026-11-22).

## 0. Answers to the diagram questions

### Ticket statuses: there is no reject or cancel
- The DB check allows exactly **`open`, `in_progress`, `Ditangguhkan`,
  `resolved`, `closed`** (migration `2026_08_27_120100`). There is **no
  Ditolak and no Dibatalkan** anywhere in the code, and no reject, cancel,
  close or delete route for tickets.
- **Admin:** there is no reject action. On an `open` ticket the admin either
  **approves** the AI suggestion or **overrides** it with their own
  category, priority and department. Both set the ticket to `in_progress`.
- **Villager:** cannot cancel. They can view the ticket and rate it once it is
  resolved.
- **`closed`** is a leftover from the first tickets migration. **No code path
  sets it**; it is only read (SLA, dashboard and badges treat it like
  `resolved`). Leave it out of the state diagram or mark it as unused.
- Who changes which status:

  | From → to | Who | Where |
  |---|---|---|
  | (new) → `open` | villager (online) or admin (walk-in) | `TicketController@store`, `Admin\AdminCreateTicketController@store` |
  | `open` → `in_progress` | admin, approve or override — only from `open` (since O7, 2026-11-12: any other status is refused) | `Admin\AdminTicketController@approve` / `@override` |
  | `in_progress` ↔ `Ditangguhkan` | PIC / Kepala Desa | `Pic\PicTicketController@updateStatus` |
  | `in_progress` / `Ditangguhkan` → `resolved` | PIC / Kepala Desa | `Pic\PicTicketController@resolve` (or `@updateStatus` with `resolved`) |

- Other status fields: `ml_predictions.status` = `pending` / `approved` /
  `overridden`; `conversations.status` becomes `escalated` when Sari
  suggests a report (the chat freezes).

### PIC acting before approval: O3
- Recorded as **O3** in `docs/testing/test-results.txt`: *"A PIC could
  resolve / change the status of a ticket that was still "open" (not yet
  approved by the admin) when the AI predicted their department."*
- Found by the automated test round on **2026-11-09** (run 1) and fixed the
  same day (run 2). PIC actions now need `in_progress` or `Ditangguhkan`
  (`Ticket::canBeWorkedOnByPic()`, constant
  `Ticket::PIC_WORKABLE_STATUSES`). An open ticket can only be viewed, with
  the note "menunggu persetujuan admin".
- Tests: `test_pic_cannot_act_before_the_admin_approves`,
  `test_finished_tickets_cannot_be_resolved_again`.
- Before the fix the diagrams' "PIC works only after approval" was not true
  in the code. Treating it as a known issue in 4.3.10 is correct. Check the
  date against your iteration boundaries.

### Sequence diagram details
- **NotificationService names (verified).** The event methods are
  `onTicketCreated(Ticket)`, `onTicketApproved(Ticket)`,
  `onTicketResolved(Ticket)`, `onSlaWarning(Ticket, string $status)` and
  `onRetrainTriggered(int $ticketCount, string $trigger = 'auto')`.
  **`onTicketApproved` is called for both approve AND override**
  (`AdminTicketController` lines 283 and 344 since O7); there is no
  `onTicketOverridden`. All are static. The full list is in section 3.
- **Callers:** `onTicketCreated` comes from `TicketController` and
  `AdminCreateTicketController`; `onTicketResolved` from
  `PicTicketController` (`resolve` and `updateStatus`); `onSlaWarning` from
  the `sla:notify` command every 15 min; `onRetrainTriggered` from
  `AdminMlController` and the auto-retrain in `AdminTicketController`.
- **What `/resolve-sync` calls Gemini for**, all from
  `resolution_service.process_resolution`:
  1. `generate_resolution_document`: one Gemini generate call that writes
     the anonymised document.
  2. Upload to Drive. This step only happens when the OAuth token exists,
     which it does not on the live VM.
  3. `ingest_resolution` → `ingest_single_markdown`:
     - one Gemini **embedding** call per chunk;
     - one more generate call for the **English summary**, plus an
       embedding per English chunk.

  Leaving the embeddings out is a fair simplification. Add a note such as
  "embed + store chunks (Gemini)" if the diagram should be complete.
- **Activation bars** are optional in UML 2 and add nothing here, so leave
  them out.

### Deployment in Iteration 2
- Password reset by email is in the code from about **4 October 2026**
  (migration `2026_10_04_100000_create_password_reset_tokens_custom_table`).
  Iteration 2 dates before that had no email at all.
- Whether **Gmail SMTP** was already set up then **can't be read from the
  code**: the mail settings live in `.env`, which is not in git. The code
  only shows that SMTP was configured on the PC and the VM when checked on
  2026-11-10. Two ways to find the real date:
  1. The *Sent* folder of `helpdesk.desapunggul@gmail.com`: the first
     "reset password" email.
  2. Google Account → Security → App passwords: when the app password was
     created.
- Browser on the same laptop for Iteration 2: consistent with the code.
  Before the GCP deployment (2026-11-10) everything ran locally:
  `php artisan serve` on port 8080 and the Python service on port 8001.
  The database was always the remote Supabase, so draw it outside the
  laptop.

### Follow-up questions (also checked in the code, 2026-11-11)
- **UC-16: how the PIC's AI reply reaches the villager.** *Pakai Balasan
  Ini* only copies the Indonesian draft into the **Catatan Penyelesaian**
  field of the resolve form (JavaScript `sendReply()`). **Nothing is
  saved or sent at that point**: `PicTicketController@generateReply` just
  returns the draft as JSON. The text reaches the villager only when the
  PIC (optionally edits it and) presses *Tandai Selesai*:
  - `@resolve` saves it as `tickets.resolution_notes`;
  - `NotificationService::onTicketResolved` creates an **in-app
    notification** ("Pengaduan Diselesaikan … berikan penilaian") linking
    to the report;
  - the villager reads the text on the **report detail page**
    (`/my-reports/{ticket}`, section *Tindakan penyelesaian*), not in the
    My Reports list.

  **No email** is sent: the app's only email is the password reset. The
  English draft (`reply-en`) is never copied; only the Indonesian one is.
- **DOCX: listed but not indexed.** `drive_service` downloads `.docx` /
  `.doc` (they are in `SUPPORTED_MIME_TYPES`), but
  `ingest_service.ingest_documents()` processes only `.pdf` and `.md`, so
  Word files are skipped silently. The Drive folder holds no Word files
  today (16 PDF + 2 Markdown), so there is no current impact. Recorded as
  rag observation **P2**. Say "PDF and Markdown" in the report.
- **English summary chunks.** In the knowledge base the first ones date
  from **6 September 2026**, and only **3 of 21 sources** have one. The
  17 PDFs indexed on 22–25 Aug never got one, because an already-indexed
  file is skipped before the summary step (rag observation **P3**).
  When the code itself was added needs git, in the rag repo:
  `git log -S "generate_english_summary" --date=short --format="%h %ad %s" -- services/ingest_service.py`
  If Iteration 2 ended before 6 September, there were no English summaries
  in use then.
- **Retrain tie rule.** `champion_challenger()` uses
  `challenger['test_f1'] > champion['test_f1']`: **strictly greater**,
  weighted F1, both scored on the challenger's test set. **A tie keeps
  the current champion.** Retraining covers category and priority only;
  the PIC model is never retrained (rag observation **P4**).

## 1. Laravel routes (`php artisan route:list --except-vendor`)

71 routes (68 on 2026-11-11, + `ticket.sent` on 2026-11-14, + `admin.sync.drive.status` and `privacy` on 2026-11-22). Middleware shortened: `auth`, `role:x`, `throttle:x`, `guest`; the `web` group (session, CSRF, SetLocale, SecurityHeaders) is on every route.

| Method | URI | Name | Controller@method | Middleware |
|---|---|---|---|---|
| GET | `/` | home | HomeController@index |  |
| GET | `/privasi` | privacy | view `privacy` (privacy policy, ID + EN — added 2026-11-22) |  |
| GET | `/admin/audit-logs` | admin.audit.index | Admin\AuditLogController@index | auth, role:admin |
| GET | `/admin/dashboard` | admin.dashboard | Admin\AdminDashboardController@index | auth, role:admin |
| GET | `/admin/login` | admin.login | Admin\AuthController@showLogin | guest |
| POST | `/admin/login` | admin.login.attempt | Admin\AuthController@login | guest, throttle:5,1 |
| POST | `/admin/logout` | admin.logout | Admin\AuthController@logout | auth |
| GET | `/admin/ml-settings` | admin.ml.index | Admin\AdminMlController@index | auth, role:admin |
| POST | `/admin/ml-settings/retrain` | admin.ml.retrain | Admin\AdminMlController@retrain | auth, role:admin, throttle:3,60 |
| GET | `/admin/ml-settings/status` | admin.ml.status | Admin\AdminMlController@status | auth, role:admin |
| GET | `/admin/staff` | admin.staff.index | Admin\StaffController@index | auth, role:admin |
| POST | `/admin/staff` | admin.staff.store | Admin\StaffController@store | auth, role:admin |
| GET | `/admin/staff/create` | admin.staff.create | Admin\StaffController@create | auth, role:admin |
| PUT | `/admin/staff/{user}` | admin.staff.update | Admin\StaffController@update | auth, role:admin |
| POST | `/admin/staff/{user}/deactivate` | admin.staff.deactivate | Admin\StaffController@deactivate | auth, role:admin |
| GET | `/admin/staff/{user}/edit` | admin.staff.edit | Admin\StaffController@edit | auth, role:admin |
| POST | `/admin/staff/{user}/reactivate` | admin.staff.reactivate | Admin\StaffController@reactivate | auth, role:admin |
| POST | `/admin/staff/{user}/reset-password` | admin.staff.reset-password | Admin\StaffController@resetPassword | auth, role:admin |
| POST | `/admin/sync-drive` | admin.sync.drive | Admin\AdminTicketController@syncDrive | auth, role:admin, throttle:3,60 |
| GET | `/admin/sync-drive/status` | admin.sync.drive.status | Admin\AdminTicketController@syncDriveStatus (polled for the sync result — added 2026-11-22, DEF-8) | auth, role:admin |
| GET | `/admin/tickets` | admin.tickets.index | Admin\AdminTicketController@index | auth, role:admin |
| GET | `/admin/tickets/create-walkin` | admin.tickets.create-walkin | Admin\AdminCreateTicketController@create | auth, role:admin |
| POST | `/admin/tickets/create-walkin` | admin.tickets.store-walkin | Admin\AdminCreateTicketController@store | auth, role:admin, throttle:10,1 |
| GET | `/admin/tickets/export` | admin.tickets.export | Admin\AdminTicketController@export | auth, role:admin, throttle:10,1 |
| GET | `/admin/tickets/{ticket}` | admin.tickets.show | Admin\AdminTicketController@show | auth, role:admin |
| POST | `/admin/tickets/{ticket}/account` | admin.tickets.account.link | Admin\TicketAccountController@link | auth, role:admin, throttle:10,1 |
| DELETE | `/admin/tickets/{ticket}/account` | admin.tickets.account.unlink | Admin\TicketAccountController@unlink | auth, role:admin, throttle:10,1 |
| POST | `/admin/tickets/{ticket}/approve` | admin.tickets.approve | Admin\AdminTicketController@approve | auth, role:admin |
| POST | `/admin/tickets/{ticket}/override` | admin.tickets.override | Admin\AdminTicketController@override | auth, role:admin |
| PUT | `/admin/tickets/{ticket}/sla` | admin.tickets.update-sla | Admin\AdminTicketController@updateSla | auth, role:admin, throttle:10,1 |
| GET | `/admin/users` | admin.users.index | Admin\AdminUserController@index | auth, role:admin |
| PUT | `/admin/users/{user}` | admin.users.update | Admin\AdminUserController@update | auth, role:admin |
| POST | `/admin/users/{user}/deactivate` | admin.users.deactivate | Admin\AdminUserController@deactivate | auth, role:admin |
| GET | `/admin/users/{user}/edit` | admin.users.edit | Admin\AdminUserController@edit | auth, role:admin |
| POST | `/admin/users/{user}/reactivate` | admin.users.reactivate | Admin\AdminUserController@reactivate | auth, role:admin |
| POST | `/admin/users/{user}/reset-password` | admin.users.reset-password | Admin\AdminUserController@resetPassword | auth, role:admin |
| GET | `/admin/villagers/lookup` | admin.villagers.lookup | Admin\AdminCreateTicketController@lookupVillager | auth, role:admin, throttle:60,1 |
| GET | `/chat` | chat.index | ChatController@index |  |
| GET | `/chat/c/{conversation}` | chat.open | ChatController@open |  |
| GET | `/chat/reset` | chat.reset | ChatController@reset |  |
| POST | `/chat/send` | chat.send | ChatController@send | throttle:30,1 |
| GET | `/forgot-password` | password.forgot | Auth\PasswordResetController@showForgotForm | guest |
| POST | `/forgot-password` | password.forgot.send | Auth\PasswordResetController@sendResetToken | guest, throttle:5,1 |
| POST | `/language/{lang}` | language.switch | LanguageController@switch | throttle:30,1 |
| GET | `/login` | login | Auth\AuthController@showLogin | guest |
| POST | `/login` |  | Auth\AuthController@login | guest, throttle:5,1 |
| POST | `/logout` | logout | Auth\AuthController@logout | auth |
| GET | `/my-reports` | my.reports | MyReportsController@index | auth, role:villager |
| GET | `/my-reports/{ticket}` | my.reports.show | MyReportsController@show | auth, role:villager |
| GET | `/notifications` | notifications.index | NotificationController@index | auth |
| POST | `/notifications/read-all` | notifications.read-all | NotificationController@markAllRead | auth |
| GET | `/notifications/unread-count` | notifications.count | NotificationController@getUnreadCount | auth, throttle:60,1 |
| POST | `/notifications/{notification}/read` | notifications.read | NotificationController@markRead | auth |
| GET | `/pic/resolved` | pic.resolved | Pic\PicTicketController@resolved | auth, role:pic,kepala_desa |
| GET | `/pic/tickets` | pic.tickets.index | Pic\PicTicketController@index | auth, role:pic,kepala_desa |
| GET | `/pic/tickets/{ticket}` | pic.tickets.show | Pic\PicTicketController@show | auth, role:pic,kepala_desa |
| POST | `/pic/tickets/{ticket}/ai-reply` | pic.tickets.ai-reply | Pic\PicTicketController@generateReply | auth, role:pic,kepala_desa, throttle:10,1 |
| POST | `/pic/tickets/{ticket}/resolve` | pic.tickets.resolve | Pic\PicTicketController@resolve | auth, role:pic,kepala_desa |
| POST | `/pic/tickets/{ticket}/status` | pic.tickets.status | Pic\PicTicketController@updateStatus | auth, role:pic,kepala_desa |
| GET | `/profile` | profile.edit | ProfileController@edit | auth, role:villager |
| PUT | `/profile` | profile.update | ProfileController@update | auth, role:villager, throttle:10,1 |
| GET | `/register` | register | Auth\AuthController@showRegister | guest |
| POST | `/register` |  | Auth\AuthController@register | guest, throttle:5,1 (since O6, 2026-11-12 `a48251c`) |
| GET | `/reset-password` | password.reset.form | Auth\PasswordResetController@showResetForm | guest |
| POST | `/reset-password` | password.reset.submit | Auth\PasswordResetController@resetPassword | guest, throttle:5,1 |
| GET | `/settings` | settings.edit | SettingsController@edit | auth, role:villager |
| PUT | `/settings/password` | settings.password | SettingsController@updatePassword | auth, role:villager, throttle:5,1 |
| GET | `/ticket/create` | ticket.create | TicketController@create | auth, role:villager |
| POST | `/ticket/store` | ticket.store | TicketController@store | auth, role:villager, throttle:10,1 |
| GET | `/ticket/{ticket}/sent` | ticket.sent | TicketController@sent (confirmation after submit, owner only — added 2026-11-14, DEF-1) | auth, role:villager |
| POST | `/tickets/{ticket}/rate` | tickets.rate | RatingController@store | auth, role:villager, throttle:10,1 |

## 2. Eloquent models (`app/Models`)

### User
- **fillable:** name, phone, email, password, role, department, email_verified_at
- **public methods:**
  - `isActive()`: bool
  - `scopeActive($query)`
  - `setActive(bool $active)`: void
  - `isAdmin()`: bool
  - `isPic()`: bool
  - `isKepalaDesa()`: bool
  - `getEffectiveDepartment()`: ?string

### Conversation
- **fillable:** session_id, user_id, status
- **relationships:** `messages()` → hasMany(Message); `user()` → belongsTo(User)
- **public methods:**
  - `static sessionIds()`: array
  - `isAccessible()`: bool
  - `static claimSessionChats(User $user)`: void

### Message
- **fillable:** conversation_id, role, content, confidence, suggest_ticket, attempt, sources

### Ticket
- **fillable:** conversation_id, user_id, user_name, user_phone, user_email, subject, description, status, language, chat_history, resolved_by, resolved_at, resolution_notes, escalated_to, sla_deadline, sla_breached, rating, rating_comment, rated_at, drive_resolution_link, drive_resolution_file_id, kb_synced_at, source, created_by_admin
- **constants:** `PIC_WORKABLE_STATUSES` = ['in_progress', 'Ditangguhkan']
- **relationships:** `user()` → belongsTo(User); `conversation()` → belongsTo(Conversation); `mlPrediction()` → hasOne(MlPrediction); `resolvedBy()` → belongsTo(User, 'resolved_by')
- **public methods:**
  - `canBeRated()`: bool
  - `canBeWorkedOnByPic()`: bool
  - `getSlaStatusAttribute()`: string
  - `getSlaLabelAttribute()`: string
  - `scopeSlaOverdue(Builder $query)`: Builder
  - `scopeSlaAtRisk(Builder $query)`: Builder
  - `isOwnedBy(?User $user)`: bool
  - `static claimByPhone(User $user)`: int
  - `getEscalationLevel()`: ?string

### MlPrediction
- **fillable:** ticket_id, predicted_category, predicted_priority, predicted_pic, confidence_category, confidence_priority, admin_category, admin_priority, admin_pic, status
- **relationships:** `ticket()` → belongsTo(Ticket)

### Notification (table `app_notifications`)
- **fillable:** user_id, type, title, message, link, priority, is_read, ticket_id
- **constants:** `ICONS` = [ 'ticket.new' => '📋', 'ticket.escalated' => '🚨', 'ticket.assigned' => '✅', 'ticket.resolv
- **relationships:** `user()` → belongsTo(User); `ticket()` → belongsTo(Ticket)
- **public methods:**
  - `getIconAttribute()`: string
  - `getDisplayTitleAttribute()`: string
  - `scopeUnread($query)`
  - `scopeForUser($query, $userId)`

### AuditLog
- **fillable:** user_id, action, target_type, target_id, old_values, new_values, ip_address, user_agent
- **relationships:** `user()` → belongsTo(User)
- **public methods:**
  - `static log(string $action, $target = null, array $oldValues = [], array $newValues = [])`: void

## 3. Services (`app/Services`) — public methods

### SlaService
- **constants:** `SLA_HOURS` = [ 'darurat' => 24, 'tinggi' => 72, 'sedang' => 168, 'rendah' => 336, ]; `DEFAULT_PRIORITY` = 'sedang'; `AT_RISK_FRACTION` = 0.2; `CLOSED_STATUSES` = ['resolved', 'closed']
- `static priorityOf(Ticket $ticket)`: ?string
- `static calculateDeadline(?string $priority, Carbon $createdAt)`: Carbon
- `static deadlineFor(Ticket $ticket)`: Carbon
- `static getStatus(Ticket $ticket)`: string
- `static getTimeLabel(Ticket $ticket)`: string
- `static getMetrics()`: array

### NotificationService
- `static send(int $userId, string $type, string $title, string $message, ?string $link = null, string $priority = 'normal', ?int $ticketId = null)`: void
- `static sendToRole(string $role, string $type, string $title, string $message, ?string $link = null, string $priority = 'normal', ?int $ticketId = null, ?string $department = null)`: void
- `static sendToAdmins(string $type, string $title, string $message, ?string $link = null, string $priority = 'normal', ?int $ticketId = null)`: void
- `static sendToKepalaDesa(string $type, string $title, string $message, ?string $link = null, string $priority = 'urgent', ?int $ticketId = null)`: void
- `static notifyPicDepartment(string $department, string $type, string $title, string $message, ?string $link = null, string $priority = 'normal', ?int $ticketId = null)`: void
- `static onTicketCreated(Ticket $ticket)`: void
- `static onTicketApproved(Ticket $ticket)`: void
- `static onTicketResolved(Ticket $ticket)`: void
- `static onSlaWarning(Ticket $ticket, string $status)`: void
- `static onRetrainTriggered(int $ticketCount, string $trigger = 'auto')`: void
- `static labelledTicketCount()`: int
- `static markRead(int $notificationId, int $userId)`: void
- `static markAllRead(int $userId)`: void
- `static unreadCount(int $userId)`: int

### DashboardService
- **constants:** `PERIODS` = [7, 30, 90]; `DEFAULT_PERIOD` = 30
- `static normalisePeriod(mixed $days)`: int
- `static for(int $days)`: array

### RagService
- `__construct()`
- `query(string $message, string $sessionId, int $attempt = 1, array $conversationHistory = [])`: array

## 4. Python service (`ai-helpdesk-rag`)

### FastAPI endpoints (`main.py`)

| Method | Path | Function | Calls |
|---|---|---|---|
| GET | `/` | `root` |  |
| POST | `/query` | `query` | post, query_knowledge_base |
| POST | `/ingest` | `ingest` | ingest_documents, invalidate_bm25_index, post |
| POST | `/predict` | `predict_ticket` | ml_predict, post |
| POST | `/summarise` | `summarise` | post, summarise_conversation |
| POST | `/ai-reply` | `ai_reply` | JSONResponse, generate_ai_reply, post |
| POST | `/resolve-sync` | `resolve_sync` | JSONResponse, format_exc, model_dump, post, process_resolution |
| GET | `/predict/health` | `predict_health` | all, exists, get_model_info, values |
| POST | `/retrain` | `retrain_models` | getenv, is_running, post |
| GET | `/retrain/job/{job_id}` | `retrain_job_status` |  |
| GET | `/retrain/status` | `retrain_status` | count_labelled_tickets, get_history, getenv, is_running, read_champion, values |
| POST | `/sync-drive` | `sync_drive` | post |
| GET | `/sync-drive/job/{job_id}` | `sync_job_status` |  |
| GET | `/sync-drive/status` | `sync_status` | count_chunks, get_local_document_paths, getenv, values |

### `services/rag_service.py` — Sari: retrieval + answer generation
- `_with_thinking(payload)` — The payload with GEMINI_THINKING added (a copy), or unchanged when off.
- `class GeminiBusy()` — Gemini is rate-limited or overloaded and there is no try or time left.
- `_time_budget(seconds)` — Retries inside this block stop once `seconds` have passed.
- `_post_gemini(url, payload, timeout)` — POST to Gemini with the key header and a timeout that fits the time
- `_gemini_text(body)` — All text of Gemini's first candidate. A reply can come in several
- `_retry_later(r, attempt, rate_limit_wait, attempts)` — For a retryable Gemini response: wait and return True (try again), or
- `get_bm25_index()` — Build (or return cached) BM25 index from all documents stored in pgvector.
- `invalidate_bm25_index()` — Drop the cached BM25 index so the next query rebuilds it.
- `get_embedding(text)`
- `_needs_rewrite(message)` — Heuristic gate — returns False when the message is clearly self-contained
- `_earlier_turns(message, conversation_history)` — History without the current message. Laravel saves the villager's
- `_looks_cut_off(original, rewritten)` — A rewrite should make a question MORE complete. One that kept less than
- `resolve_coreference(message, conversation_history)` — Rewrite `message` into a self-contained question using the last 3
- `_detect_language(text)` — Cheap heuristic language check, good enough to pick the answer language
- `_rrf_score(rank)`
- `hybrid_retrieve(message)` — Fetch top-RETRIEVE_N results from both vector search and BM25,
- `_is_not_found(answer)`
- `generate_answer(question, context)` — Sari's answer from the context, or NOT_FOUND when the context lacks it.
- `get_clarification_question(original_question, context)`
- `summarise_conversation(messages, language)` — Turn a chat conversation into a ticket subject + structured description.
- `generate_ai_reply(ticket_description, category, priority, resolution_note, language)` — One Gemini call → sentiment of the villager's complaint + a reply draft
- `query_knowledge_base(message, session_id, attempt, conversation_history)` — Sari's reply to one chat message, always within CHAT_BUDGET_S. If
- `_answer_query(message, attempt, conversation_history)`

### `services/ml_service.py` — ML triage inference (/predict)
- `read_champion(json_path)` — Read a champion JSON written by the fine-tuning / retrain scripts.
- `get_tokenizer()`
- `load_category_model()` — Load the current champion category classifier.
- `load_priority_model()` — Load the current champion priority classifier.
- `reset_models()` — Drop the fine-tuned singletons so the next request reloads them
- `load_pic_model()` — Load frozen IndoBERT + LinearSVC bundle (only pic_clf is used).
- `get_frozen_bert()` — Load frozen IndoBERT encoder for PIC embeddings.
- `get_text_embedding(text)` — Mean-pooled IndoBERT embedding for a single text, shape (1, 768).
- `predict_with_finetuned(text, model, label_encoder)` — Run inference with a fine-tuned IndoBERT model.
- `predict(text)` — Predict category, priority, and PIC for a ticket text.
- `get_model_info()` — Current model versions for the health check / admin dashboard,

### `services/ingest_service.py` — Knowledge-base indexing
- `get_embedding(text)`
- `extract_text_from_pdf(pdf_path)`
- `extract_text_via_ocr(pdf_path)` — Try to OCR a scanned PDF using Tesseract.
- `smart_chunk_size(text)` — Return the target max word count per chunk based on document length.
- `chunk_text_semantic(text, max_words)` — Split digital-PDF text at Indonesian heading boundaries first,
- `chunk_text_plain(text, max_words)` — Word-count split for OCR output (no headings to detect).
- `generate_english_summary(text, filename, max_chars)` — Use Gemini to generate an English summary
- `ingest_single_pdf(pdf_path)` — Ingest one PDF.  Returns (chunks_stored, method) where method is one of:
- `ingest_single_markdown(md_path)` — Ingest one Markdown document (e.g. a ticket resolution summary).
- `ingest_documents()`

### `services/drive_service.py` — Google Drive sync / upload
- `get_drive_service()` — Get authenticated Google Drive service (singleton).
- `list_folder_contents(folder_id, folder_name)` — Recursively list all supported documents
- `download_file(file_id, file_name, mime_type)` — Download a file from Drive to local cache.
- `sync_drive_documents()` — List all documents in Drive folder,
- `get_local_document_paths()` — Get paths of all downloaded documents
- `drive_write_enabled()` — True once scripts/authorize_drive.py has created the OAuth token.
- `get_drive_write_service()` — Drive service authenticated as the folder owner (singleton).
- `find_or_create_folder(name, parent_id)` — Return the id of folder `name` under `parent_id`, creating it if needed.
- `upload_markdown(content, file_name, folder_id, existing_file_id)` — Upload `content` as a .md file into `folder_id`. If `existing_file_id`

### `services/resolution_service.py` — Resolved ticket → knowledge base
- `generate_resolution_document(ticket_data)` — Generate a structured, anonymised resolution document from a resolved
- `upload_resolution_to_drive(document_content, ticket_id, category, resolved_at, existing_file_id)` — Upload the document to Resolutions/{YYYY-MM}/ in the knowledge-base
- `ingest_resolution(document_content, ticket_id, drive_file_id)` — Ingest the document into pgvector now, replacing any earlier version
- `process_resolution(ticket_data, auto_sync, existing_file_id)` — Generate → upload → ingest. Upload/ingest failures are non-fatal.

### `services/db_service.py` — pgvector table access
- `get_connection()`
- `setup_pgvector_table()`
- `add_chunk(id, document, embedding, metadata)`
- `query_chunks(query_embedding, n_results)`
- `get_chunks_by_ids(ids)` — Fetch document + metadata for a specific list of ids — used by
- `get_all_chunks()`
- `count_chunks()`
- `chunk_exists(file_name)`
- `delete_chunks_by_source(source_file)` — Remove every chunk (incl. its English summary) of one source document.

### `services/retrain_service.py` — Retrain pipeline (champion vs challenger)
- `class TicketDataset()` — Same pre-tokenised dataset as the fine-tuning scripts.
- `to_consolidated(category)` — Map a stored category to one of the 9 consolidated names.
- `count_labelled_tickets(db_url)` — Cheap count for /retrain/status — no training data pulled.
- `export_real_tickets(db_url)` — Export human-validated tickets, labels mapped to the 9 categories.
- `synthetic_splits(target_col)` — Rebuild the synthetic train/val/test split exactly as the
- `real_splits(real_df, target_col)` — Split real tickets 70/10/20 before any weighting. Stratify when
- `build_datasets(real_df, target_col)` — Combine synthetic + real splits; weight real rows in train only.
- `predict_labels(model, label_encoder, texts, tokenizer, device, batch_size)` — Batch inference returning string labels.
- `weighted_f1(y_true, y_pred)`
- `finetune_model(data, target_col, run_name)` — Fine-tune IndoBERT with the champion config (same model setup,
- `evaluate_champion(target_col, data)` — Score the current champion on the challenger's test set.
- `champion_challenger(target_col, challenger, champion)` — Promote the challenger if it beats the champion on the same test
- `get_history(limit)` — Most recent completed retrains, newest first.
- `is_running()`
- `run_retraining(db_url, progress)` — Full retraining pipeline. Blocking and long-running (tens of

### `services/train_model.py` — Frozen IndoBERT + LinearSVC training (PIC model)
- `load_indobert()` — Load IndoBERT tokenizer and model (frozen).
- `get_indobert_embedding(texts, tokenizer, model, batch_size)` — Generate mean-pooled CLS embeddings
- `plot_confusion_matrix(y_true, y_pred, labels, title, filename)` — Save confusion matrix plot.
- `train_classifier(X_train, y_train, X_val, y_val, X_test, y_test, target_name, run)` — Train one LinearSVC with:
- `train()` — Main training pipeline.

### `services/finetune_indobert.py` — Category fine-tuning
- `class TicketDataset()` — PyTorch dataset for ticket text.
- `plot_training_curves(train_losses, val_losses, val_f1s, run_name)` — Save training curve plots.
- `train_one_config(config, X_train_texts, y_train, X_val_texts, y_val, X_test_texts, y_test, tokenizer, num_labels, label_encoder)` — Train one hyperparameter configuration.
- `run_all_configs(configs_to_run)` — Train each config in `configs_to_run` (default: every config in

### `services/finetune_priority.py` — Priority fine-tuning
- `class TicketDataset()` — PyTorch dataset for ticket text.
- `plot_training_curves(train_losses, val_losses, val_f1s, run_name)` — Save training curve plots.
- `train_one_config(config, X_train_texts, y_train, X_val_texts, y_val, X_test_texts, y_test, tokenizer, num_labels, label_encoder)` — Train one hyperparameter configuration.
- `run_all_configs(configs_to_run)` — Train each config in `configs_to_run` (default: every config in

