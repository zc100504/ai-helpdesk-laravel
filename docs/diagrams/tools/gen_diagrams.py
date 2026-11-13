"""Generate the Bantu Desa architecture diagrams (draw.io) with exact
coordinates, then check them: no edge crosses another edge, no edge runs
through a box / label it doesn't connect, no two boxes overlap."""
import base64, json, re, sys
from pathlib import Path
from xml.sax.saxutils import quoteattr

HERE = Path(__file__).parent
OUT = Path(sys.argv[1])
ICONS = json.loads((HERE / "gcp_icons.json").read_text())

def svg_uri(svg):
    return base64.b64encode(svg.encode()).decode()

# Simple neutral glyphs (own drawings, Google grey) for non-GCP things
USER_SVG = svg_uri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">'
                   '<circle cx="12" cy="7" r="4.2" fill="#5F6368"/>'
                   '<path d="M3.5 22c0-4.7 3.8-8.5 8.5-8.5s8.5 3.8 8.5 8.5z" fill="#5F6368"/></svg>')


def text_w(html, size=11):
    lines = re.split(r"<br\s*/?>", html)
    plain = [re.sub(r"<[^>]+>", "", l).replace("&amp;", "&") for l in lines]
    return max(len(l) for l in plain) * size * 0.58, len(lines) * size * 1.35


class Diagram:
    def __init__(self, name, w, h):
        self.name, self.w, self.h = name, w, h
        self.cells, self.boxes, self.edges = [], {}, []

    def _cell(self, cid, value, style, x, y, w, h):
        self.cells.append(
            f'<mxCell id="{cid}" value={quoteattr(value)} style={quoteattr(style)} vertex="1" parent="1">'
            f'<mxGeometry x="{x}" y="{y}" width="{w}" height="{h}" as="geometry"/></mxCell>')

    def group(self, cid, x, y, w, h, label, style, size=12):
        """Boundary box. Its label (top-left) is registered for the checks."""
        self._cell(cid, label, style + f"fontSize={size};verticalAlign=top;align=left;"
                   "spacingLeft=10;spacingTop=4;whiteSpace=wrap;html=1;container=0;", x, y, w, h)
        lw, lh = text_w(label, size)
        self.boxes[cid + "_label"] = ("label", x + 10, y + 4, lw, lh)
        self.boxes[cid] = ("group", x, y, w, h)

    def box(self, cid, x, y, w, h, label, style, size=11):
        self._cell(cid, label, style + f"fontSize={size};whiteSpace=wrap;html=1;", x, y, w, h)
        self.boxes[cid] = ("node", x, y, w, h)

    def text(self, cid, x, y, w, h, label, size=10, align="center", color="#3C4043"):
        self._cell(cid, label, f"text;html=1;whiteSpace=wrap;align={align};verticalAlign=middle;"
                   f"fontSize={size};fontColor={color};labelBackgroundColor=none;", x, y, w, h)
        self.boxes[cid] = ("node", x, y, w, h)

    def icon(self, cid, x, y, w, h, b64, label="", label_w=0, label_h=0):
        style = ("html=1;shape=image;aspect=fixed;imageAspect=0;verticalLabelPosition=bottom;"
                 f"verticalAlign=top;fontSize=10;labelBackgroundColor=none;image=data:image/svg+xml,{b64};")
        self._cell(cid, label, style, x, y, w, h)
        self.boxes[cid] = ("node", x, y, w, h)
        if label:
            cx = x + w / 2
            self.boxes[cid + "_label"] = ("label", cx - label_w / 2, y + h + 2, label_w, label_h)

    def edge(self, cid, src, tgt, pts, style):
        sx, sy, sw, sh = self.boxes[src][1:]
        tx, ty, tw, th = self.boxes[tgt][1:]
        (ax, ay), (bx, by) = pts[0], pts[-1]
        for (px, py), (x, y, w, h), n in (((ax, ay), (sx, sy, sw, sh), src), ((bx, by), (tx, ty, tw, th), tgt)):
            on = (abs(px - x) < .5 or abs(px - x - w) < .5) and y <= py <= y + h or \
                 (abs(py - y) < .5 or abs(py - y - h) < .5) and x <= px <= x + w
            if not on:
                raise SystemExit(f"{cid}: point {(px, py)} not on the border of {n}")
        for (x1, y1), (x2, y2) in zip(pts, pts[1:]):
            if x1 != x2 and y1 != y2:
                raise SystemExit(f"{cid}: segment {(x1, y1)}-{(x2, y2)} is not orthogonal")
        st = (f"edgeStyle=none;rounded=0;html=1;{style}"
              f"exitX={(ax - sx) / sw:.4f};exitY={(ay - sy) / sh:.4f};exitDx=0;exitDy=0;"
              f"entryX={(bx - tx) / tw:.4f};entryY={(by - ty) / th:.4f};entryDx=0;entryDy=0;")
        mids = "".join(f'<mxPoint x="{x}" y="{y}"/>' for x, y in pts[1:-1])
        arr = f'<Array as="points">{mids}</Array>' if mids else ""
        self.cells.append(
            f'<mxCell id="{cid}" style={quoteattr(st)} edge="1" parent="1" source="{src}" target="{tgt}">'
            f'<mxGeometry relative="1" as="geometry">{arr}</mxGeometry></mxCell>')
        self.edges.append((cid, src, tgt, pts))

    # ---------------------------------------------------------------- checks
    def check(self):
        problems = []
        leaf = {k: v for k, v in self.boxes.items() if v[0] in ("node", "label")}
        keys = list(leaf)
        for i, a in enumerate(keys):
            for b in keys[i + 1:]:
                if a.startswith(b) or b.startswith(a):
                    continue
                _, ax, ay, aw, ah = leaf[a]; _, bx, by, bw, bh = leaf[b]
                if ax < bx + bw - 1 and bx < ax + aw - 1 and ay < by + bh - 1 and by < ay + ah - 1:
                    problems.append(f"overlap: {a} / {b}")

        def seg_hits_rect(p, q, r):
            x, y, w, h = r
            x0, x1 = sorted((p[0], q[0])); y0, y1 = sorted((p[1], q[1]))
            return x0 < x + w - 1 and x1 > x + 1 and y0 < y + h - 1 and y1 > y + 1

        for cid, src, tgt, pts in self.edges:
            for k, (kind, x, y, w, h) in leaf.items():
                if k in (src, tgt):
                    continue
                for p, q in zip(pts, pts[1:]):
                    if seg_hits_rect(p, q, (x, y, w, h)):
                        problems.append(f"edge {cid} runs through {k}")
                        break

        def cross(p1, p2, q1, q2):
            # orthogonal segments: proper crossing / overlap test
            if p1[0] == p2[0] and q1[1] == q2[1]:
                x, (ya, yb) = p1[0], sorted((p1[1], p2[1]))
                y, (xa, xb) = q1[1], sorted((q1[0], q2[0]))
                return xa < x < xb and ya < y < yb
            if p1[1] == p2[1] and q1[0] == q2[0]:
                return cross(q1, q2, p1, p2)
            if p1[0] == p2[0] == q1[0] == q2[0]:
                a0, a1 = sorted((p1[1], p2[1])); b0, b1 = sorted((q1[1], q2[1]))
                return max(a0, b0) < min(a1, b1)
            if p1[1] == p2[1] == q1[1] == q2[1]:
                a0, a1 = sorted((p1[0], p2[0])); b0, b1 = sorted((q1[0], q2[0]))
                return max(a0, b0) < min(a1, b1)
            return False

        for i, (a, *_ , pa) in enumerate(self.edges):
            for (b, *_ , pb) in self.edges[i + 1:]:
                if any(cross(p, q, r, s) for p, q in zip(pa, pa[1:]) for r, s in zip(pb, pb[1:])):
                    problems.append(f"edges cross: {a} / {b}")
        return problems

    def xml(self):
        body = "".join(self.cells)
        return (f'<mxGraphModel dx="1400" dy="900" grid="1" gridSize="10" guides="1" tooltips="1" '
                f'connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="{self.w}" '
                f'pageHeight="{self.h}" math="0" shadow="0"><root><mxCell id="0"/>'
                f'<mxCell id="1" parent="0"/>{body}</root></mxGraphModel>')

    def save(self, path):
        probs = self.check()
        if probs:
            print(f"--- {self.name}: {len(probs)} problem(s)")
            print("\n".join(probs))
            return False
        path.write_text(f'<mxfile host="app.diagrams.net"><diagram id="{path.stem}" '
                        f'name={quoteattr(self.name)}>{self.xml()}</diagram></mxfile>', encoding="utf-8")
        print(f"OK {path.name}: {len(self.boxes)} shapes, {len(self.edges)} connectors, 0 overlaps")
        return True


EDGE = "endArrow=block;endFill=1;strokeColor=#5F6368;strokeWidth=1.5;"
TUNNEL = "endArrow=block;endFill=1;strokeColor=#F38020;strokeWidth=2.5;"

# =============================================================== 1. SYSTEM
def system():
    d = Diagram("System architecture", 1480, 1060)
    card = "rounded=1;arcSize=8;fillColor=#FFFFFF;strokeColor=#9AA0A6;"
    inner = "rounded=1;arcSize=6;fillColor=#F8F9FA;strokeColor=#DADCE0;align=left;spacingLeft=8;"
    svc = "rounded=1;arcSize=6;fillColor=#E8F0FE;strokeColor=#AECBFA;"
    ext = "rounded=1;arcSize=6;fillColor=#F1F3F4;strokeColor=#9AA0A6;"

    d.text("title", 240, 10, 600, 34, "<b>Bantu Desa — System Architecture</b>", 18, "left", "#202124")
    d.text("subtitle", 1000, 14, 460, 28,
           "Arrows point from the caller to the component it calls", 10, "right", "#5F6368")

    # Users
    d.group("users", 240, 60, 1220, 110, "<b>Users</b> — web browser on phone or PC",
            "rounded=1;arcSize=4;fillColor=#FFFFFF;strokeColor=#DADCE0;fontColor=#3C4043;")
    for i, (cid, lbl) in enumerate([
            ("u_guest", "<b>Guest</b><br>chat with Sari, no account"),
            ("u_vill", "<b>Villager</b><br>chat, report, track, rate"),
            ("u_admin", "<b>Admin</b><br>triage, accounts, analytics"),
            ("u_pic", "<b>PIC / Kepala Desa</b><br>work on and resolve reports")]):
        d.box(cid, 300 + i * 280, 100, 240, 52, lbl, card)

    d.box("cf", 700, 220, 300, 70,
          "<b>Cloudflare</b> (edge)<br>DNS · HTTPS / TLS · WAF · bot + rate limits<br>Turnstile on sign-in forms",
          "rounded=1;arcSize=8;fillColor=#FEF3E7;strokeColor=#F38020;")
    d.text("cf_lbl", 470, 180, 370, 30, "HTTPS (443)", 10, "right")

    # VM
    d.group("vm", 240, 330, 1220, 500, "<b>Compute Engine VM</b> · Docker Compose",
            "rounded=1;arcSize=2;fillColor=#FFFFFF;strokeColor=#4285F4;strokeWidth=1.5;fontColor=#1A73E8;")
    d.box("cfd", 700, 380, 300, 60, "<b>cloudflared</b> container<br>Cloudflare Tunnel connector",
          "rounded=1;arcSize=8;fillColor=#FFFFFF;strokeColor=#F38020;")
    d.text("tun_lbl", 860, 296, 300, 30,
           "Tunnel — the VM opens the connection;<br>no inbound web port", 10, "left")
    d.box("vol", 1120, 380, 300, 60, "<b>Docker volumes</b> on the VM disk<br>models/ · data/ · secrets/",
          "rounded=1;arcSize=8;fillColor=#FFFFFF;strokeColor=#9AA0A6;dashed=1;")

    d.group("web", 280, 480, 580, 260, "<b>web</b> container — Laravel 12 · PHP 8.2 · Apache (:80)",
            "rounded=1;arcSize=3;fillColor=#FFFFFF;strokeColor=#5F6368;fontColor=#202124;", 11)
    rows = [
        "<b>Presentation</b> — Blade + Tailwind CSS: villager pages (EN/ID), staff panel (ID), landing page",
        "<b>Middleware</b> — auth + role check, rate limits, CSP / security headers, locale, trusted proxy",
        "<b>Controllers</b> — Chat, Ticket, My Reports, Rating, Profile, Admin, PIC, Auth, Notifications",
        "<b>Services + Eloquent models</b> — SLA, notifications, dashboard, audit log, RAG client",
    ]
    for i, r in enumerate(rows):
        d.box(f"web_r{i}", 300, 515 + i * 56, 540, 48, r, inner, 10)
    d.text("web_lbl", 766, 446, 200, 30, "HTTP :80 + X-Forwarded-*", 10, "left")

    d.group("rag", 960, 480, 460, 260, "<b>rag</b> container — Python 3.13 · FastAPI (:8001)",
            "rounded=1;arcSize=3;fillColor=#FFFFFF;strokeColor=#5F6368;fontColor=#202124;", 11)
    cells = [
        ("rag_q", "<b>Sari chatbot</b> /query<br>hybrid search (pgvector + BM25), Gemini answer"),
        ("rag_s", "<b>Report summary</b> /summarise<br>chat to subject + description"),
        ("rag_r", "<b>PIC reply draft</b> /ai-reply<br>sentiment + tone-matched reply"),
        ("rag_p", "<b>ML triage</b> /predict<br>IndoBERT: category, priority<br>LinearSVC: PIC department"),
        ("rag_t", "<b>Retraining</b> /retrain<br>admin-labelled tickets, champion vs challenger"),
        ("rag_k", "<b>Knowledge base</b> /sync-drive, /resolve-sync<br>OCR, chunking, embeddings"),
    ]
    for i, (cid, lbl) in enumerate(cells):
        col, row = divmod(i, 3)
        d.box(cid, 975 + col * 220, 515 + row * 74, 210, 66, lbl, svc, 10)
    d.text("rest_lbl", 866, 570, 88, 32, "REST / JSON<br>HTTP :8001", 10)
    d.text("vol_lbl", 1276, 446, 120, 30, "read / write", 10, "left")

    d.box("sched", 280, 760, 300, 52,
          "<b>scheduler</b> container (same Laravel image)<br>schedule:work: sla:notify every 15 min", card, 10)

    d.box("gmail", 40, 580, 140, 60, "<b>Gmail SMTP</b><br>password-reset email", ext, 10)
    d.text("smtp_lbl", 184, 586, 92, 20, "SMTP :587", 10)

    # External managed services
    d.group("ext", 240, 870, 1220, 150, "<b>Managed services outside the VM</b>",
            "rounded=1;arcSize=4;fillColor=#F8F9FA;strokeColor=#DADCE0;dashed=1;fontColor=#5F6368;")
    d.box("db", 380, 905, 420, 95,
          "<b>Supabase PostgreSQL</b> (Seoul, session pooler)<br>users, tickets, ml_predictions, conversations, "
          "messages, app_notifications, audit_logs, sessions, cache<br>+ <b>pgvector</b> knowledge-base chunks", ext, 10)
    d.box("gem", 900, 905, 250, 95,
          "<b>Google Gemini API</b><br>flash-lite: answers, summaries, replies<br>embedding model: vectors", ext, 10)
    d.box("drive", 1200, 905, 220, 95,
          "<b>Google Drive</b><br>knowledge documents +<br>anonymised resolutions", ext, 10)
    d.text("sql_lbl", 706, 790, 120, 20, "SQL over TLS :5432", 10, "left")
    d.text("sql2_lbl", 546, 842, 40, 20, "SQL", 10, "left")
    d.text("vec_lbl", 800, 836, 180, 20, "SQL: vectors, labelled tickets", 10, "left")
    d.text("gem_lbl", 1046, 842, 70, 20, "HTTPS", 10, "left")
    d.text("drv_lbl", 1316, 842, 80, 20, "Drive API", 10, "left")

    # Connectors
    d.edge("e_users", "users", "cf", [(850, 170), (850, 220)], EDGE)
    d.edge("e_tunnel", "cf", "cfd", [(850, 290), (850, 380)], TUNNEL)
    d.edge("e_web", "cfd", "web", [(760, 440), (760, 480)], EDGE)
    d.edge("e_rag", "web", "rag", [(860, 610), (960, 610)], EDGE)
    d.edge("e_vol", "rag", "vol", [(1270, 480), (1270, 440)], EDGE)
    d.edge("e_mail", "web", "gmail", [(280, 610), (180, 610)], EDGE)
    d.edge("e_db", "web", "db", [(700, 740), (700, 905)], EDGE)
    d.edge("e_sdb", "sched", "db", [(540, 812), (540, 905)], EDGE)
    d.edge("e_rdb", "rag", "db", [(990, 740), (990, 860), (780, 860), (780, 905)], EDGE)
    d.edge("e_gem", "rag", "gem", [(1040, 740), (1040, 905)], EDGE)
    d.edge("e_drv", "rag", "drive", [(1310, 740), (1310, 905)], EDGE)
    return d


# ================================================================== 2. GCP
def gcp():
    d = Diagram("Google Cloud deployment", 1740, 1000)
    I = ICONS
    cont = "rounded=1;arcSize=8;fillColor=#FFFFFF;strokeColor=#9AA0A6;"
    ext = "rounded=1;arcSize=8;fillColor=#F1F3F4;strokeColor=#9AA0A6;"

    d.text("title", 20, 10, 900, 34, "<b>Bantu Desa — Deployment on Google Cloud</b>", 18, "left", "#202124")
    d.box("legend", 20, 64, 190, 150,
          "<b>Legend</b><br><br>Blue icons: Google Cloud products (official icon set)<br><br>"
          "Grey cards: services outside Google Cloud<br><br>Orange line: Cloudflare Tunnel<br><br>"
          "Arrows: from caller to callee",
          "rounded=1;arcSize=4;fillColor=#FFFFFF;strokeColor=#DADCE0;align=left;spacingLeft=8;"
          "spacingRight=6;fontColor=#3C4043;", 10)

    d.icon("users", 70, 300, 48, 48, USER_SVG, "Villagers and<br>village staff", 110, 30)
    d.box("cf", 200, 280, 230, 90,
          "<b>Cloudflare</b><br>DNS · HTTPS · WAF · rate limits<br>Turnstile · public hostname",
          "rounded=1;arcSize=8;fillColor=#FEF3E7;strokeColor=#F38020;")
    d.text("https_lbl", 120, 302, 78, 20, "HTTPS 443", 10)
    d.text("tun_lbl", 200, 376, 230, 44,
           "Tunnel: cloudflared connects out (443);<br>requests come back through it", 10, "left")

    d.group("gc", 520, 60, 800, 860, "<b>Google Cloud</b>",
            "rounded=0;fillColor=#F1F3F4;strokeColor=none;fontColor=#5F6368;", 14)
    d.group("proj", 540, 100, 760, 800, "Project: <b>bantu-desa-helpdesksystem</b> (free trial)",
            "rounded=0;fillColor=#FFFFFF;strokeColor=#DADCE0;fontColor=#3C4043;")
    d.icon("iam", 560, 135, 32, 39, I["iam"])
    d.text("iam_lbl", 598, 135, 300, 40,
           "<b>IAM</b>: owner account; SSH keys in<br>project metadata (gcloud)", 10, "left")
    d.icon("mon", 930, 141, 40, 27, I["monitoring"])
    d.text("mon_lbl", 976, 135, 300, 40,
           "<b>Cloud Monitoring</b> uptime check +<br>disk snapshots: <i>planned</i>", 10, "left")
    d.group("region", 560, 200, 720, 680, "Region: <b>asia-northeast3</b> (Seoul)",
            "rounded=0;fillColor=#F8F9FA;strokeColor=#9AA0A6;dashed=1;fontColor=#3C4043;")
    d.group("vpc", 580, 240, 680, 620, "",
            "rounded=0;fillColor=#E8F0FE;strokeColor=#4285F4;")
    d.icon("vpc_i", 592, 250, 26, 26, I["vpc"])
    d.text("vpc_lbl", 624, 250, 300, 26, "<b>VPC network</b>: default", 11, "left")
    d.icon("fw", 600, 298, 30, 30, I["firewall"])
    d.text("fw_lbl", 638, 294, 420, 40,
           "<b>Firewall rules</b>: allow tcp:22 (SSH), ICMP, internal<br>no rule for 80 / 443 / 8001", 10, "left")
    d.group("zone", 600, 360, 640, 480, "Zone: <b>asia-northeast3-a</b>",
            "rounded=0;fillColor=#FFFFFF;strokeColor=#9AA0A6;dashed=1;dashPattern=1 3;fontColor=#3C4043;")
    d.group("vm", 620, 400, 600, 420, "",
            "rounded=1;arcSize=2;fillColor=#FFFFFF;strokeColor=#4285F4;strokeWidth=1.5;")
    d.icon("ce", 635, 410, 40, 40, I["compute_engine"])
    d.text("vm_lbl", 685, 405, 520, 52,
           "<b>Compute Engine VM: bantu-desa</b><br>e2-medium (2 vCPU, 4 GB) · Ubuntu 24.04 · Docker Compose<br>"
           "ephemeral external IP, used for outbound traffic only", 10, "left")

    d.box("cfd", 650, 480, 200, 56, "<b>cloudflared</b><br>tunnel connector",
          "rounded=1;arcSize=8;fillColor=#FFFFFF;strokeColor=#F38020;", 10)
    d.box("web", 650, 580, 200, 56, "<b>web</b><br>Laravel 12 + Apache :80", cont, 10)
    d.box("sched", 650, 680, 200, 56, "<b>scheduler</b><br>sla:notify every 15 min", cont, 10)
    d.box("rag", 920, 580, 260, 56, "<b>rag</b><br>FastAPI :8001 · RAG · IndoBERT ML", cont, 10)
    d.icon("pd", 1030, 690, 32, 40, I["persistent_disk"],
           "<b>Persistent Disk</b> 30 GB pd-balanced<br>models · data · secrets · .env", 230, 30)
    d.text("http_lbl", 756, 548, 70, 20, "HTTP :80", 10, "left")
    d.text("rest_lbl", 852, 586, 66, 20, "REST :8001", 9)
    d.text("mnt_lbl", 1052, 652, 90, 20, "volume mount", 10, "left")

    ext_rows = [
        ("db", 420, "<b>Supabase PostgreSQL</b> + pgvector<br>Seoul (ap-northeast-2), outside GCP",
         "SQL over TLS :5432<br>web, scheduler, rag"),
        ("gem", 510, "<b>Gemini API</b> (Google AI)<br>answers, summaries, embeddings", "HTTPS REST<br>rag"),
        ("drive", 600, "<b>Google Drive</b><br>knowledge docs, resolutions", "Drive API<br>rag"),
        ("gmail", 690, "<b>Gmail SMTP</b><br>password-reset emails", "SMTP TLS :587<br>web"),
    ]
    for cid, y, lbl, elbl in ext_rows:
        d.box(cid, 1460, y, 240, 70, lbl, ext, 10)
        d.text(cid + "_lbl", 1326, y + 2, 130, 30, elbl, 10)
        d.edge("e_" + cid, "vm", cid, [(1220, y + 35), (1460, y + 35)], EDGE)

    d.box("gh", 1460, 860, 240, 70,
          "<b>GitHub</b> (private repositories)<br>Actions: CI (tests + image build)<br>+ Deploy button (CD)", ext, 10)
    d.text("pull_lbl", 1326, 852, 130, 34, "git pull (HTTPS,<br>read-only token)", 10)
    d.text("cd_lbl", 1300, 796, 156, 34, "Deploy (CD): SSH :22<br>restricted deploy key", 10, "left")
    d.box("dev", 200, 820, 230, 70, "<b>Developer PC</b><br>Google Cloud SDK (gcloud) · git", ext, 10)
    d.text("ssh_lbl", 434, 820, 82, 30, "SSH :22<br>(gcloud)", 10, "left")
    d.text("push_lbl", 860, 962, 200, 20, "git push", 10)

    d.edge("e_users", "users", "cf", [(118, 324), (200, 324)], EDGE)
    d.edge("e_tunnel", "cf", "cfd", [(430, 350), (475, 350), (475, 508), (650, 508)], TUNNEL)
    d.edge("e_web", "cfd", "web", [(750, 536), (750, 580)], EDGE)
    d.edge("e_rag", "web", "rag", [(850, 608), (920, 608)], EDGE)
    d.edge("e_pd", "rag", "pd", [(1046, 636), (1046, 690)], EDGE)
    d.edge("e_ssh", "dev", "vm", [(430, 855), (680, 855), (680, 820)], EDGE)
    d.edge("e_pull", "vm", "gh", [(1140, 820), (1140, 890), (1460, 890)], EDGE)
    d.edge("e_cd", "gh", "vm", [(1490, 860), (1490, 790), (1220, 790)], EDGE)
    d.edge("e_push", "dev", "gh", [(315, 890), (315, 960), (1580, 960), (1580, 930)], EDGE)
    return d


if __name__ == "__main__":   # gen_rag.py imports Diagram from here
    ok = system().save(OUT / "system-architecture.drawio")
    ok = gcp().save(OUT / "gcp-architecture.drawio") and ok
    sys.exit(0 if ok else 1)
