"""Generate rag-architecture.drawio: how Sari's retrieval-augmented
generation works (indexing → knowledge store → answering), checked like the
other diagrams (no crossings, no edge through a box or label, no overlaps).

    python docs/diagrams/tools/gen_rag.py docs/diagrams

Facts come from ai-helpdesk-rag/services (rag_service, ingest_service,
drive_service, resolution_service, db_service) and Laravel's ChatController.
Change this script when they change, then re-run it."""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent))
from gen_diagrams import Diagram, EDGE  # noqa: E402

OUT = Path(sys.argv[1])
G = '<font color="#1A73E8"><b>&#9670; Gemini</b></font>'

LANE = "rounded=1;arcSize=1;fillColor=#FFFFFF;strokeColor=#DADCE0;fontColor=#202124;"
STEP = ("rounded=1;arcSize=5;fillColor=#E8F0FE;strokeColor=#AECBFA;align=left;verticalAlign=top;"
        "spacingLeft=8;spacingRight=6;spacingTop=4;")
SIDE = ("rounded=1;arcSize=6;fillColor=#FFFFFF;strokeColor=#9AA0A6;align=left;verticalAlign=top;"
        "spacingLeft=8;spacingRight=6;spacingTop=4;")
EXT = "rounded=1;arcSize=6;fillColor=#F1F3F4;strokeColor=#9AA0A6;"
NOTE = ("rounded=1;arcSize=4;fillColor=#F8F9FA;strokeColor=#DADCE0;dashed=1;align=left;"
        "verticalAlign=top;spacingLeft=8;spacingRight=6;spacingTop=4;fontColor=#3C4043;")
DB = ("shape=cylinder3;boundedLbl=1;backgroundOutline=1;size=12;fillColor=#F1F3F4;"
      "strokeColor=#9AA0A6;")
MEM = ("rounded=1;arcSize=6;fillColor=#FFFFFF;strokeColor=#9AA0A6;dashed=1;align=left;"
       "verticalAlign=top;spacingLeft=8;spacingRight=6;spacingTop=4;")
DIAMOND = "rhombus;fillColor=#FEF7E0;strokeColor=#F9AB00;"


def rag():
    d = Diagram("RAG architecture", 1760, 1180)
    lbl = lambda cid, x, y, w, h, t: d.text(cid, x, y, w, h, t, 9, "left", "#5F6368")

    d.text("title", 20, 12, 760, 34, "<b>Bantu Desa — RAG architecture (Sari chatbot)</b>",
           18, "left", "#202124")
    d.text("subtitle", 800, 14, 940, 30,
           "rag container (Python FastAPI :8001) · arrows point from the caller to what it calls "
           f"or writes · {G} = a call to the Google Gemini API", 10, "right", "#5F6368")

    # ------------------------------------------------------------ ① Indexing
    d.group("lane1", 20, 60, 1720, 420,
            "<b>&#9312; Indexing</b> — builds Sari's knowledge base "
            "(ingest_service, drive_service, resolution_service)", LANE)

    d.box("trA", 40, 105, 200, 100,
          "<b>Admin</b>: Laporan Masuk →<br><i>Perbarui Referensi Sari</i><br>"
          "Laravel → POST /sync-drive<br>(background job, polled<br>for the result)", SIDE, 10)
    d.box("a1", 280, 105, 240, 125,
          "<b>Drive sync = mirror</b><br>list the folder (service account, read-only; "
          "_Arsip skipped) → data/drive_cache/<br>new → download · edited on Drive → "
          "download again · gone → its chunks + cache deleted<br>empty / failed listing → "
          "nothing removed", STEP, 10)
    d.box("a2", 570, 105, 260, 100,
          "<b>Extract text</b><br>PDF → pdfplumber<br>scanned PDF (under 100 characters) → "
          "Tesseract OCR, text cached<br>Markdown → used as it is<br>DOCX: downloaded, not indexed yet (P2)", STEP, 10)
    d.box("drive", 280, 255, 240, 70,
          "<b>Google Drive</b><br>village documents folder<br>+ Resolutions/YYYY-MM/", EXT, 10)
    d.box("trB", 40, 340, 200, 100,
          "<b>PIC</b> marks a report<br><i>Selesai</i> (resolved)<br>"
          "Laravel → POST /resolve-sync", SIDE, 10)
    d.box("b1", 280, 340, 240, 100,
          f"<b>Resolution document</b> {G}<br>anonymised Markdown: problem, steps taken, "
          "unit, time to resolve, tips for villagers", STEP, 10)
    d.box("b2", 570, 340, 260, 100,
          "<b>Save the document</b><br>upload to Drive Resolutions/YYYY-MM/ (OAuth "
          "token); data/resolutions/ only if the upload fails; old chunks of the same "
          "ticket deleted", STEP, 10)
    d.text("note1", 900, 105, 820, 90,
           "Both entries end in the same pipeline. An unchanged file is skipped, an edited one "
           "re-indexed. A resolution in Drive is then a Drive document like the others: deleting "
           "it there removes it at the next sync. After a sync or a new resolution the BM25 index "
           "is rebuilt on the next question. The embedding model must never change: stored "
           "vectors only match questions embedded with the same model.", 10, "left")
    d.box("c1", 900, 215, 250, 110,
          "<b>Chunk</b><br>size by document length: 100 / 200 / 300 / 500 words; split at "
          "BAB / Pasal headings (digital PDF), else by word count; 12 % overlap", STEP, 10)
    d.box("c2", 1190, 215, 240, 110,
          f"<b>Embed + store</b> {G}<br>gemini-embedding-2-preview, one 3072-dimension "
          "vector per chunk", STEP, 10)
    d.box("c3", 1470, 215, 250, 110,
          "<b>Sync result → Laravel</b><br>GET /sync-drive/status, shown in one box on "
          "Laporan Masuk: “Referensi Sari sudah sama dengan Google Drive (18 dokumen). "
          "Perubahan: …”", SIDE, 10)

    d.edge("e_trA", "trA", "a1", [(240, 155), (280, 155)], EDGE)
    d.edge("e_a1a2", "a1", "a2", [(520, 155), (570, 155)], EDGE)
    d.edge("e_a1dr", "a1", "drive", [(400, 230), (400, 255)], EDGE)
    lbl("l_a1dr", 408, 232, 150, 20, "list + download")
    d.edge("e_trB", "trB", "b1", [(240, 390), (280, 390)], EDGE)
    d.edge("e_b1b2", "b1", "b2", [(520, 390), (570, 390)], EDGE)
    d.edge("e_b2dr", "b2", "drive", [(610, 340), (610, 290), (520, 290)], EDGE)
    lbl("l_b2dr", 618, 296, 170, 30, "upload")
    d.edge("e_a2c1", "a2", "c1", [(830, 155), (865, 155), (865, 255), (900, 255)], EDGE)
    d.edge("e_b2c1", "b2", "c1", [(830, 390), (865, 390), (865, 285), (900, 285)], EDGE)
    d.edge("e_c1c2", "c1", "c2", [(1150, 270), (1190, 270)], EDGE)
    d.edge("e_c2c3", "c2", "c3", [(1430, 270), (1470, 270)], EDGE)
    lbl("l_c2c3", 1434, 244, 36, 20, "done")

    # ------------------------------------------------------- ② Knowledge store
    d.group("lane2", 20, 495, 1720, 150, "<b>&#9313; Knowledge store</b>", LANE)
    d.text("note2", 40, 530, 380, 95,
           "Supabase PostgreSQL (Seoul), the same database as Laravel's data. Exact cosine "
           "search: pgvector can't index more than 2,000 dimensions, and at this size a full "
           "scan is fast.", 10, "left")
    d.box("bm25", 450, 530, 360, 95,
          "<b>BM25 keyword index</b> (rank_bm25)<br>in the rag container's memory; built on the "
          "first question from every chunk, dropped after a sync or resolution", MEM, 10)
    d.box("kb", 900, 525, 820, 105,
          "<b>knowledge_base</b> table (pgvector)<br>id · document (chunk text) · embedding "
          "vector(3072) · file_name · source_file · chunk_index · total_chunks<br>"
          "exactly the documents in the Drive folder: village PDFs / MD and resolution "
          "documents (18 documents, 251 chunks on 2026-11-22)", DB, 10)
    d.edge("e_c2kb", "c2", "kb", [(1310, 325), (1310, 525)], EDGE)
    lbl("l_c2kb", 1318, 400, 110, 20, "insert chunks")
    d.edge("e_kbbm", "kb", "bm25", [(900, 578), (810, 578)], EDGE)
    lbl("l_kbbm", 815, 546, 82, 28, "read all<br>chunks")

    # ------------------------------------------------------------ ③ Answering
    d.group("lane3", 20, 660, 1720, 500,
            "<b>&#9314; Answering</b> — POST /query, every chat message (22 s budget)", LANE)

    d.box("trV", 40, 705, 200, 150,
          "<b>Villager / guest</b> chats in /chat<br>Laravel ChatController:<br>"
          "· attempt = low-confidence streak + 1 (max 4)<br>"
          "· short reply (“ya”) + previous question<br>· last 6 messages as history<br>"
          "→ POST /query", SIDE, 10)
    d.box("q1", 280, 705, 240, 150,
          f"<b>1. Search query</b> {G}<br>follow-up (“bagaimana dengan itu?”) → full "
          "question from the history (not on the first message)<br>English → translated "
          "to an Indonesian search query; the answer still uses the original", STEP, 10)
    d.box("q2", 570, 705, 380, 150,
          f"<b>2. Hybrid retrieval</b> {G}<br>vector search: embed the question → 10 nearest "
          "chunks (cosine)<br>BM25 keyword search → top 10 (weight 1.0; 0.3 only if an "
          "English query had to be searched)<br>Reciprocal Rank Fusion (k = 60) → <b>top 3 chunks</b> as context<br>"
          "confidence = similarity of the best vector match", STEP, 10)
    d.box("q3", 990, 735, 190, 90, "confidence<br>≥ 0.65 ?", DIAMOND, 11)
    d.box("q3b", 1010, 880, 150, 80, "attempt<br>≤ 3 ?", DIAMOND, 11)
    d.box("q4", 1230, 705, 270, 120,
          f"<b>3a. Answer</b> {G}<br>only from the 3 chunks, in the question's language, "
          "with sources<br>“NOT_FOUND” (the chunks don't hold the answer) → treated as "
          "low, confidence 0.64", STEP, 10)
    d.box("q5", 1230, 880, 270, 95,
          f"<b>3b. Clarifying question</b> {G}<br>asks for the missing detail "
          "(place, time, what happened)", STEP, 10)
    d.box("q6", 1230, 1015, 270, 95,
          "<b>3c. Suggest a report</b><br>suggest_ticket = true: “Silakan ajukan tiket …” "
          "(the 4th unclear turn in a row, NOT_FOUND answers included)", STEP, 10)
    d.box("resp", 1550, 705, 170, 405,
          "<b>Reply to Laravel</b><br>JSON: answer or clarification, confidence, "
          "suggest_ticket, sources<br><br>Laravel saves both messages. suggest_ticket → chat "
          "frozen + <i>Kirim Laporan</i> banner → report form (/summarise, /predict)",
          SIDE, 10)
    d.box("busy", 280, 885, 670, 80,
          "<b>When Gemini is busy</b> — every call retries 429 / 5xx (waits 2 s, then 4 s); "
          "the whole reply must finish within 22 s (Laravel waits 30 s). Still busy → "
          "“Maaf, Sari sedang sibuk …” with confidence null, so the streak towards a report "
          "doesn't change.", NOTE, 10)
    d.box("legend", 280, 990, 670, 140,
          f"<b>Reading the diagram</b><br>{G} = Google Gemini API call: rewrites, translations, "
          "answers, clarifications and summaries use GEMINI_MODEL (rag .env, default "
          "gemini-3.5-flash-lite); vectors use gemini-embedding-2-preview<br>"
          "Blue = steps inside the rag container · white = Laravel side · grey = outside "
          "services · dashed = in memory<br>The 0.65 threshold and the 4-turn rule are the "
          "same in Python and in Laravel's ChatController", NOTE, 10)

    d.edge("e_trV", "trV", "q1", [(240, 780), (280, 780)], EDGE)
    d.edge("e_q1q2", "q1", "q2", [(520, 780), (570, 780)], EDGE)
    d.edge("e_q2bm", "q2", "bm25", [(700, 705), (700, 625)], EDGE)
    lbl("l_q2bm", 708, 668, 130, 20, "keyword top 10")
    d.edge("e_q2kb", "q2", "kb", [(920, 705), (920, 630)], EDGE)
    lbl("l_q2kb", 928, 668, 130, 20, "vector top 10")
    d.edge("e_q2q3", "q2", "q3", [(950, 780), (990, 780)], EDGE)
    d.edge("e_q3q4", "q3", "q4", [(1180, 780), (1230, 780)], EDGE)
    lbl("l_q3q4", 1188, 756, 40, 20, "yes")
    d.edge("e_q3q3b", "q3", "q3b", [(1085, 825), (1085, 880)], EDGE)
    lbl("l_q3q3b", 1093, 842, 30, 20, "no")
    d.edge("e_q4q5", "q4", "q5", [(1365, 825), (1365, 880)], EDGE)
    lbl("l_q4q5", 1373, 836, 150, 32, "NOT_FOUND (attempt ≤ 3;<br>on attempt 4 → 3c)")
    d.edge("e_q3bq5", "q3b", "q5", [(1160, 920), (1230, 920)], EDGE)
    lbl("l_q3bq5", 1168, 896, 40, 20, "yes")
    d.edge("e_q3bq6", "q3b", "q6", [(1085, 960), (1085, 1062), (1230, 1062)], EDGE)
    lbl("l_q3bq6", 1093, 1000, 120, 30, "no — 4th unclear<br>turn in a row")
    d.edge("e_q4r", "q4", "resp", [(1500, 765), (1550, 765)], EDGE)
    d.edge("e_q5r", "q5", "resp", [(1500, 927), (1550, 927)], EDGE)
    d.edge("e_q6r", "q6", "resp", [(1500, 1062), (1550, 1062)], EDGE)
    return d


sys.exit(0 if rag().save(OUT / "rag-architecture.drawio") else 1)
