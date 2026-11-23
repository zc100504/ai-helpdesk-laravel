# Demo data — what to type during the video

> **OUT OF DATE since 2026-11-22 — re-test before any new recording.**
> The knowledge base is now exactly the Drive folder (18 documents, no
> English summaries, no old resolution documents), and English questions
> are translated to Indonesian before the search. Known changes: E1
> (domicile, English) and Indonesian questions 3 and 4 were answered from
> resolution documents that are gone (E1 scored 0.58–0.62 on 2026-11-22 =
> clarifying question). The drain story was re-checked on 2026-11-22
> (UAT B04): clarify ×3, report suggestion at message 4 — as long as no
> drain resolution is added again (a resolved drain report now also lands
> in Drive → delete it there and press "Perbarui Referensi Sari").
>
> Used for the recording on 2026-11-12.

Every chat line below was **tested on the live service on 2026-11-10, and
again with the DO3/DO4 fixes (real Gemini + knowledge base) on 2026-11-11**
(same knowledge base, same models, same rules as the chat page). Scores
are Sari's "confidence": the match between the message and the best
passage in the village documents. Sari **answers at 0.65 or more**; below
that she asks a clarifying question, and after **3 low-scoring replies in a
row the 4th one gets the report suggestion**. Sari's exact wording changes
each time (Gemini writes it), the scores barely do.

Used by [demo-video-script.md](demo-video-script.md). Knowledge base at the
time of testing: 24 documents, 272 chunks.

---

## Scene 3A — questions Sari answers from the knowledge base

Pick 1–2 for the video (the first is the best: short, clear steps). All
scored above 0.65 and came from the right document. Since the DO6 fix the
first question of a chat is used exactly as typed, so these scores are the
same every time (re-checked 2026-11-11: 12/12 answered, identical scores).
**Ask your chosen question as the FIRST message of a new chat.**

| # | Type this | Score | Answer comes from |
|---|---|---|---|
| 1 | **Bagaimana cara membuat surat keterangan domisili?** | 0.689 | Domicile letter procedure — 4 numbered steps (KTP + KK, apply to the officer, verification, collect) |
| 2 | **Apakah sampah rumah tangga harus dipilah sebelum dibuang?** | 0.700 | Village waste rules (Perdes 7/2025 + Pararem adat) — "Ya…", at least 2 bins, put out on collection days |
| 3 | Apa saja syarat surat keterangan domisili untuk buka rekening bank? | 0.772 | Domicile letter resolution document |
| 4 | Saya mau perpanjang KTP, apa yang harus saya lakukan? | 0.677 | KTP renewal resolution — *good to show that solved reports become knowledge* |
| 5 | Bagaimana aturan pengelolaan sampah di Desa Punggul? | 0.795 | Pararem on waste management |
| 6 | Apa itu Koperasi Merah Putih Punggul? | 0.737 | Perdes 3/2025, cooperative |
| 7 | ~~Berapa modal desa untuk BUMDes tahun 2025?~~ | 0.723 | **Don't use:** the amount isn't in the documents, so since the DO3 fix Sari asks a clarifying question instead of answering |
| 8 | Bagaimana cara melapor jika ada pejabat desa yang menyalahgunakan wewenang? | 0.753 | Complaint procedure document |
| 9 | Apa standar pelayanan minimal di kantor desa? | 0.759 | Perdes 19/2019, minimum service standards |
| 10 | Apa isi keputusan tentang kesenian adat antikorupsi? | 0.765 | Bendesa Adat decree on anti-corruption arts |

**English (shows language detection)** — Sari answers in English:

| # | Type this | Score |
|---|---|---|
| E1 | **How do I get a certificate of domicile?** | 0.700 |
| E2 | What should tourists know about Desa Punggul? | 0.792 |
| E3 | How is waste managed in the village? | 0.714 |

Tip for the narration: question 4 (KTP) is answered from a document the
system wrote itself when an earlier report was resolved — a nice way to
show "the system learns from resolved cases" before scene 8.

---

## Scene 3B — the problem Sari can't solve → report suggestion

Start a **new chat** (Chat Baru) so no earlier answer resets the count.
Send these **four messages exactly, one at a time**, waiting for Sari's
reply each time:

| # | Type this | Score (3 runs, new code) | What Sari does |
|---|---|---|---|
| 1 | **Got di depan rumah saya tersumbat dan air meluap saat hujan.** | 0.514 / 0.514 / 0.514 | asks where it is |
| 2 | **Di Banjar Tengah, gang samping warung.** | 0.613 / 0.593 / 0.640 | asks for more detail |
| 3 | **Airnya sudah masuk ke halaman dan banyak nyamuk.** | 0.640 / 0.640 / 0.640 | asks if it reached the house / help needed |
| 4 | **Iya, tolong** | 0.628 / 0.640 / 0.606 | **suggests a report** — banner appears, chat freezes |

Re-tested 2026-11-11 with the DO3 fix (Sari no longer "answers" with "that's
not in my information"): this exact story reached the report suggestion
**3/3**, and **2/3** in a second set of runs with the DO6 fix — **5 of 6
overall**. When it fails, a follow-up was rewritten into something a
village document partly covers and Sari gave a real answer (the count
restarts). So: **record the chat in its own take**, and redo it if Sari
answers instead of asking. A score of exactly 0.640 means the documents looked related but
didn't hold the answer — the fix turned that into a clarifying question.
The old 4th message *"Iya, mohon segera dicek petugas."* only worked 2/3
(once it scored 0.676 and Sari answered from a complaint-handling document).
**Re-run this check on the live site after the fixes are deployed.**

Sari's last reply: *"Maaf, saya tidak dapat menemukan jawaban yang tepat.
Silakan ajukan tiket untuk bantuan lebih lanjut."* Then the report banner.

**Why this story:** a blocked drain isn't covered by any village document,
so it stays below 0.65. Don't add words that ARE in the documents —
*sampah* (waste rules), *lapor / kelian / perbaiki* — they push the score
over 0.65 and Sari "answers" instead (tested: *"Sudah saya laporkan ke
kelian banjar tapi belum diperbaiki"* scored 0.699).

**If Sari answers instead of asking** (seen 2 times in 9 trial runs, always
at message 3, when the follow-up landed just over 0.65): the count
restarts — keep sending short replies such as *"Iya, tolong"* until three
in a row are clarifications, or click **Chat Baru** and start again. For a
clean video, record the chat part in one take and redo it if this happens.

**If you see "Layanan AI tidak dapat dihubungi"**: Google's Gemini was
briefly overloaded (seen once during testing). Wait 10–20 seconds and send
the message again — or cut that bit out of the video.

---

## Scene 5 — what the AI produces from that chat (for reference)

Tested twice with the exact chat above:

- **Subject:** *Got tersumbat dan air meluap di Banjar Tengah*
- **Description:** *Warga melaporkan got tersumbat di Banjar Tengah, gang
  samping warung, yang menyebabkan air meluap hingga masuk ke halaman
  rumah. Kondisi ini juga memicu banyaknya nyamuk … Warga meminta agar
  petugas segera melakukan pengecekan ke lokasi.*
- **ML triage:** category **Infrastruktur dan Pemukiman Desa** (0.89–0.96),
  priority **tinggi** (0.76), department **Kasi Pelayanan** (0.55–0.81)

So in scene 7 you can simply **Setujui Saran AI** — it already routes to
Kasi Pelayanan, the PIC you log in as in scene 8. Priority *tinggi* also
notifies the **Sekretaris Desa** (escalation) and gives a **72-hour**
deadline — mention both.

---

## Other data to have ready

**Scene 4 — registering the villager** (make it up, but use a phone number
and email you control; the account is real on the live site):

| Field | Example |
|---|---|
| Nama | Made Wirawan |
| No. HP | *your spare number*, 10–15 digits |
| Email | *an inbox you can open* (needed only for the optional forgot-password scene) |
| Kata sandi | something you'll remember, min. 8 characters |

**Scene 7 — admin (optional SLA edit):** reason *"Menunggu alat penyedot
lumpur dari kecamatan."*

**Scene 8 — PIC**
- Status first: **Ditangguhkan** → *Simpan Status*, then **Sedang
  ditangani** (optional).
- **Buat Balasan AI** → it detects the villager's tone (worried/urgent) and
  drafts a reply → **Pakai Balasan Ini**.
- Resolution note: *"Petugas kebersihan desa sudah membersihkan got di gang
  samping warung, Banjar Tengah. Saluran kembali lancar dan sudah dicek saat
  hujan sore ini."* → **Tandai Selesai**.

**Scene 9 — rating:** 5 stars, comment *"Cepat ditangani, terima kasih!"*

**Scene 13 (optional) — walk-in report** (Buat Laporan Langsung):
- Phone: the demo villager's number → the lookup shows "Made Wirawan" →
  tick *link to account*
- Subject: *Pohon tumbang menutup jalan di Banjar Kaja*
- Description: *Warga datang ke kantor desa melaporkan pohon besar tumbang
  setelah hujan deras dan menutup separuh jalan di Banjar Kaja.*

---

## After the video — clean-up (live data)

The PC and the live site share one database, and resolving a report also
writes an anonymised resolution into Google Drive and Sari's knowledge
base. After recording:
1. *Kelola Warga* → deactivate **Made Wirawan** (accounts can't be deleted).
2. Decide whether to keep the drain resolution in the knowledge base (it's
   realistic and harmless). **But while it is there, the drain story above
   no longer ends in a report suggestion** — Sari answers from it (tested
   2026-11-11: 0.66–0.84). So before any retake of the chat scenes, it must
   be removed. On the live site it is written only to the VM
   (`data/resolutions/resolution_TICKET-0NN.md`) and Supabase — not to Drive
   (no Drive token on the VM), so **Perbarui Referensi Sari does not remove
   it**. Ask Claude to remove it (delete its chunks + the file, restart rag).
   Done once on 2026-11-11 for a run-through's TICKET-020; afterwards the
   story reached the report suggestion again at message 4.
3. The demo report and its audit-log entries stay — that's expected.

*Optional extra for the video:* after scene 8, ask Sari *"Got di depan rumah
saya tersumbat dan air meluap saat hujan."* again in a new chat. If the
resolution was added to the knowledge base, Sari may now answer from it —
a live proof that the system learns. Untested, so try it before recording.
