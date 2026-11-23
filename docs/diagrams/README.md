# Diagrams (UML / architecture, Week 7)

| File | What it shows | Status |
|---|---|---|
| `system-architecture.drawio` | Logical architecture: users → Cloudflare → VM (cloudflared, web/Laravel layers, scheduler, rag/FastAPI services, volumes) → Supabase, Gemini, Drive, Gmail | Done 2026-11-10 |
| `gcp-architecture.drawio` | Deployment on Google Cloud with the official Google Cloud icons: project, region asia-northeast3, VPC + firewall, zone, Compute Engine VM, containers, Persistent Disk; Cloudflare, external services, developer PC + GitHub | Done 2026-11-10 |
| `use-case-diagram.drawio` | Figure 4.15, iteration 3: the student's iteration-2 diagram redrawn with all 14 review points below applied | Done 2026-11-10 |
| `rag-architecture.drawio` | How Sari works, in three lanes: ① indexing (Drive sync and resolved reports → extract / OCR → chunk → embed → English summary), ② knowledge store (Supabase `knowledge_base` pgvector table + in-memory BM25 index), ③ answering (`/query`: rewrite follow-ups → hybrid retrieval with RRF → confidence ≥ 0.65? → answer / clarifying question / suggest a report → reply to Laravel). Gemini calls marked ◆ | Done 2026-11-11 — **NEEDS UPDATE** (2026-11-22): no English summary at indexing any more; English questions get a translate-to-Indonesian step ◆ before retrieval; Drive sync now also removes / re-reads documents. Edit `tools/gen_rag.py` and regenerate |
| `code-reference.md` | Facts for the class diagram / structure chart / sequence diagrams, taken from the code on 2026-11-11: all 68 routes (69 since `ticket.sent`, 2026-11-14), each model's fields, relationships and methods, the public methods of the services, the FastAPI endpoints and the main functions of each Python module, plus answers on ticket statuses (no reject / cancel; `closed` unused), O3, NotificationService names and the Iteration 2 deployment | Done 2026-11-11 (regenerate if the code changes) |
| `use-case-descriptions.md` | All 32 use cases of the iteration 3 diagram (same names/numbers), one compact template each: actors, relations, description, pre-conditions, main flow, alternative flows, post-conditions, "implemented in". Checked against the code 2026-11-11. Keep the ones described in the body there, the rest go in the appendix | Draft done 2026-11-11 |
| Class diagram / ERD | Models and tables (users, conversations, messages, tickets, ml_predictions, audit_logs, app_notifications, …) | To do |
| Sequence diagrams | e.g. report → ML triage → admin approve → PIC resolve; chat → RAG answer / report suggestion | To do |
| Activity diagrams | e.g. chat-to-report flow; SLA + escalation | To do |

Open them in draw.io (desktop app or app.diagrams.net → File → Open). For the
report: File → Export as → PNG (zoom 200 %, border 10) or PDF.

The two architecture diagrams match the deployment as of 2026-11-11
(docs/deployment.md "Current deployment"): Cloudflare with WAF managed rules,
Bot Fight Mode, the rate-limit rule and Turnstile on the sign-in forms
(regenerated 2026-11-11 — Turnstile was "planned" before). Regenerated
2026-11-12: the GCP diagram's GitHub box now says "Actions: CI + Deploy
button (CD)" and has a GitHub → VM arrow "Deploy (CD): SSH :22, restricted
deploy key" (the PNG exported for the report needs re-exporting). Still marked
*planned*: Cloud Monitoring uptime check and disk snapshots (not set up);
update the diagrams when they are.

## How they were made

`tools/gen_diagrams.py` (+ `tools/gcp_icons.json`, the Google Cloud icons
copied from draw.io's own "GCP Icons" library) writes both files from exact
coordinates and refuses to save if any connector crosses another connector,
runs through a box or label, or two boxes overlap. Re-run after changing it:

```bash
python docs/diagrams/tools/gen_diagrams.py docs/diagrams
python docs/diagrams/tools/gen_usecase.py docs/diagrams
python docs/diagrams/tools/gen_rag.py docs/diagrams
```

`gen_rag.py` reuses the Diagram class and checks from `gen_diagrams.py`. Its
facts come from the rag code (rag_service, ingest_service, drive_service,
resolution_service, db_service) and Laravel's ChatController — numbers shown:
threshold 0.65, 4-turn rule, top 10 + top 10 → RRF (k = 60) → top 3, BM25
weight 1.0 / 0.3, chunks 100–500 words with 12 % overlap, 3072-dimension
vectors, 22 s budget. Update the script when any of these change.

`gen_usecase.py` does the same for the use case diagram (crossing lines,
lines through a use case / actor name / label, overlapping shapes).

This overwrites the `.drawio` files — edits made by hand in draw.io are
lost, so either change the script or edit by hand from then on, not both.
Non-Google services (Cloudflare, Supabase, Gemini API, Drive, Gmail, GitHub)
are grey/orange cards without logos, as in Google's own reference diagrams.

## Use case diagram (iteration 3)

What changed from iteration 2 (all applied in `use-case-diagram.drawio`):
UC numbers kept; new use cases UC-23 to UC-27; extensions numbered UC-01a,
UC-13a–c; UC-14a Export is a separate Admin-only use case. Village Staff
(abstract) now sits bottom-left with Admin and PIC generalising to it through
one shared arrowhead; Kepala Desa generalises to PIC. Use case
descriptions in the report must follow the new names and numbers:

| ID | Name | Change |
|---|---|---|
| UC-03 | Manage Profile and Password | renamed; villager only |
| UC-13a / 13b / 13c | Approve AI Recommendation / Override AI Recommendation / Adjust SLA Deadline | 13a + 13c new, all «extend» UC-13 |
| UC-14a | Export Tickets to CSV | Admin only (was «extend» of UC-14) |
| UC-21 / UC-22 | Manage Villager Accounts / Manage Staff Accounts | renamed (no admin accounts, no delete) |
| UC-01a | Reset Password | numbered; Email Service actor added |
| UC-23 | Switch Language (EN/ID) | new, Guest (inherited by Villager) |
| UC-24 | Generate AI Report Summary | new, «extend» UC-07 [opened from a chat], Gemini |
| UC-25 | Update Ticket Status | new, PIC |
| UC-26 | View My Resolved Tickets and Rating | new, PIC |
| UC-27 | Add Resolution to Knowledge Base | new, «include» of UC-16, Google Drive |

Simplification on the diagram: Gemini is linked to UC-06, UC-24 and UC-16
(which includes UC-27's resolution document); the embeddings made while
syncing documents (UC-17) and indexing resolutions are part of those use
cases' descriptions, not separate lines.

### Review of iteration 2 (checked against the code, 2026-11-10)

Must change (the diagram says something the system doesn't do):

1. **Kepala Desa has no use cases.** In the code Kepala Desa uses the same
   pages as a PIC (`/pic/*` routes allow `pic,kepala_desa`): works on and
   resolves reports escalated to them (darurat). Fix: generalisation arrow
   Kepala Desa → PIC (inherits PIC's use cases), or associate Kepala Desa
   with UC-16 and the new PIC use cases below.
2. **UC-03 Manage Profile is villager-only.** `/profile` and `/settings` are
   `role:villager`; staff have no profile page (admins edit staff accounts).
   Remove Village Staff → UC-03 and fix note 1 ("inherit UC-01, UC-04,
   UC-12"). Rename to "Manage Profile and Password" (name, phone, email;
   change password).
3. **UC-22 "Manage Admin Accounts and Roles" doesn't exist.** StaffController
   manages PIC and Kepala Desa accounts only (admin accounts → 403). Rename
   "Manage Staff Accounts" (create, edit role/department, reset password,
   deactivate/reactivate). Rename UC-21 "Manage Villager Accounts" (edit,
   reset password, deactivate/reactivate — no delete anywhere).
4. **Export Tickets to CSV is admin-only** (`admin/tickets/export`), but it
   extends UC-14, which PIC also uses — so the diagram lets a PIC export.
   Associate Export with Admin only, or add "[admin only]" to the extend.
   (PIC's list has status + SLA filters but no text search.)
5. **Gemini is used by more use cases than shown:** report summary when a
   ticket is opened from a chat (`/summarise`), the PIC reply draft
   (`/ai-reply`, UC-16), the anonymised resolution document
   (`/resolve-sync`), and embeddings for UC-17. Add e.g. "Generate AI
   Report Summary" («extend» UC-07, [opened from a chat]) → Gemini.
6. **UC-16 Resolve also teaches Sari:** on resolve, `/resolve-sync` writes an
   anonymised resolution to Google Drive and adds it to the knowledge base.
   Add «include» "Add Resolution to Knowledge Base" → Google Drive (+ Gemini).

Missing (the system does it, the diagram doesn't show it):

7. PIC: **Update Ticket Status** (in progress / on hold — separate from
   resolve) and **View My Resolved Tickets and Rating** (`/pic/resolved`).
8. Admin: **Approve AI Recommendation** (the main path of UC-13 — Override
   is the alternative) and **Adjust SLA Deadline** («extend» UC-13, reason
   required).
9. **Email service** «system» actor (Gmail SMTP) for Reset Password.
10. **Switch Language (EN/ID)** for Guest (inherited by Villager); staff
    pages are Indonesian only.

Smaller fixes:

11. Extend condition on UC-07: the code suggests a report after 3 unclear
    (low-confidence) attempts — e.g. "[Sari suggests a report after 3
    unclear answers]". Note that UC-07 can also start directly ("New
    report" in My Reports).
12. Give the extension use cases numbers (Override, Reset Password, Export)
    so the use case descriptions can refer to them.
13. Villager → Guest generalisation also inherits UC-02 Register (a villager
    doesn't register again). Common simplification; mention it in the note
    or link UC-02 to Guest only via a note.
14. Layout: Village Staff sits bottom-left and its lines cross the
    Villager's lines and the long generalisation line wraps the whole
    diagram. Put Village Staff on the right next to Admin / PIC / Kepala Desa.
