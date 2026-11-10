"""Corrected use case diagram (Figure 4.15, iteration 3) for Bantu Desa.

Applies the 14 review points in docs/diagrams/README.md. Keeps the original
UC numbers; new use cases are UC-23 onwards, extensions UC-xxa/b/c.
Refuses to save if a line crosses another line or runs through a shape or
a label. Usage:  python gen_usecase.py <output folder>
"""
import math, re, sys
from pathlib import Path
from xml.sax.saxutils import quoteattr

OUT = Path(sys.argv[1])
UW, UH = 212, 62            # use case ellipse size

# ------------------------------------------------------------------ model
cells, shapes, edges, labels = [], {}, [], {}


def add(cid, value, style, x, y, w, h):
    cells.append(f'<mxCell id="{cid}" value={quoteattr(value)} style={quoteattr(style)} '
                 f'vertex="1" parent="1"><mxGeometry x="{x}" y="{y}" width="{w}" '
                 f'height="{h}" as="geometry"/></mxCell>')


def uc(cid, cx, cy, label):
    add(cid, label, "ellipse;whiteSpace=wrap;html=1;fontSize=11;fillColor=#FFFFFF;strokeColor=#000000;",
        cx - UW / 2, cy - UH / 2, UW, UH)
    shapes[cid] = ("ellipse", cx, cy, UW, UH)


def actor(cid, cx, cy, label, abstract=False, side="below"):
    pos = {
        "below": "verticalLabelPosition=bottom;verticalAlign=top;",
        "above": "verticalLabelPosition=top;verticalAlign=bottom;",
        "left": "labelPosition=left;verticalLabelPosition=middle;align=right;verticalAlign=middle;",
        "right": "labelPosition=right;verticalLabelPosition=middle;align=left;verticalAlign=middle;",
    }[side]
    st = ("shape=umlActor;html=1;outlineConnect=0;fontSize=11;fillColor=#FFFFFF;strokeColor=#000000;"
          + pos + ("fontStyle=2;" if abstract else ""))
    add(cid, label, st, cx - 15, cy - 30, 30, 60)
    shapes[cid] = ("rect", cx, cy, 30, 60)
    w = len(re.sub(r"<[^>]+>", "", label)) * 6.5 + 4
    box = {"below": (cx, cy + 30 + 10, w, 18), "above": (cx, cy - 30 - 10, w, 18),
           "left": (cx - 15 - w / 2 - 2, cy, w, 18), "right": (cx + 15 + w / 2 + 2, cy, w, 18)}[side]
    shapes[cid + "_lbl"] = ("rect", *box)


def system(cid, cx, cy, name, w=190):
    add(cid, f"«system»<br><b>{name}</b>",
        "rounded=0;whiteSpace=wrap;html=1;fontSize=11;fillColor=#F5F5F5;strokeColor=#666666;",
        cx - w / 2, cy - 25, w, 50)
    shapes[cid] = ("rect", cx, cy, w, 50)


def center(cid):
    return shapes[cid][1], shapes[cid][2]


def edge(cid, src, tgt, kind, label="", via=(), lbl_at=None, lbl_w=None, tip=None, stip=None):
    """tip='r' / 'l': the line ends at the right / left tip of the target ellipse;
    stip: the same for where it leaves the source."""
    styles = {
        "assoc": "endArrow=none;html=1;strokeColor=#000000;",
        "include": "endArrow=open;endSize=10;dashed=1;html=1;strokeColor=#000000;",
        "extend": "endArrow=open;endSize=10;dashed=1;html=1;strokeColor=#000000;",
        "gen": "endArrow=block;endFill=0;endSize=14;html=1;strokeColor=#000000;",
    }
    end = center(tgt)
    st = styles[kind] + ("edgeStyle=none;rounded=0;" if via else "")
    if tip:
        _, cx, cy, w, h = shapes[tgt]
        end = (cx + w / 2, cy) if tip == "r" else (cx - w / 2, cy)
        st += f"entryX={1 if tip == 'r' else 0};entryY=0.5;entryDx=0;entryDy=0;"
    start = center(src)
    if stip:
        _, cx, cy, w, h = shapes[src]
        start = (cx + w / 2, cy) if stip == "r" else (cx - w / 2, cy)
        st += f"exitX={1 if stip == 'r' else 0};exitY=0.5;exitDx=0;exitDy=0;"
    pts = [start, *via, end]
    mids = "".join(f'<mxPoint x="{x}" y="{y}"/>' for x, y in via)
    arr = f'<Array as="points">{mids}</Array>' if mids else ""
    cells.append(f'<mxCell id="{cid}" style={quoteattr(st)} edge="1" parent="1" source="{src}" '
                 f'target="{tgt}"><mxGeometry relative="1" as="geometry">{arr}</mxGeometry></mxCell>')
    edges.append((cid, src, tgt, pts))
    if label:
        plain = re.sub(r"<[^>]+>", "", label.replace("<br>", "\n"))
        w = lbl_w or max(len(l) for l in plain.split("\n")) * 6.2 + 6
        h = (plain.count("\n") + 1) * 14 + 2
        lx, ly = lbl_at if lbl_at else midpoint(src, tgt, pts)
        add(cid + "_l", label, "text;html=1;align=center;verticalAlign=middle;fontSize=10;"
            "labelBackgroundColor=#FFFFFF;whiteSpace=wrap;", lx - w / 2, ly - h / 2, w, h)
        labels[cid + "_l"] = ("rect", lx, ly, w, h, cid)


def inside(sh, x, y, pad=0):
    kind, cx, cy, w, h = sh[:5]
    if kind == "ellipse":
        return ((x - cx) / (w / 2 + pad)) ** 2 + ((y - cy) / (h / 2 + pad)) ** 2 < 1
    return abs(x - cx) < w / 2 + pad and abs(y - cy) < h / 2 + pad


def visible(src, tgt, pts):
    """Sample points of the drawn line (the parts outside source and target)."""
    out = []
    for (x1, y1), (x2, y2) in zip(pts, pts[1:]):
        n = max(2, int(math.hypot(x2 - x1, y2 - y1) / 3))
        for i in range(n + 1):
            x, y = x1 + (x2 - x1) * i / n, y1 + (y2 - y1) * i / n
            if not inside(shapes[src], x, y, 1) and not inside(shapes[tgt], x, y, 1):
                out.append((x, y))
    return out


def midpoint(src, tgt, pts):
    vis = visible(src, tgt, pts)
    return vis[len(vis) // 2]


def seg_cross(p1, p2, p3, p4):
    def o(a, b, c):
        return (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0])
    d1, d2, d3, d4 = o(p3, p4, p1), o(p3, p4, p2), o(p1, p2, p3), o(p1, p2, p4)
    return (d1 * d2 < 0) and (d3 * d4 < 0)


def check():
    probs = []
    allshapes = {**shapes, **{k: v[:5] for k, v in labels.items()}}
    # shapes overlapping
    ks = list(allshapes)
    for i, a in enumerate(ks):
        for b in ks[i + 1:]:
            A, B = allshapes[a], allshapes[b]
            if a.split("_")[0] == b.split("_")[0] and (a.endswith("_lbl") or b.endswith("_lbl")):
                continue
            if abs(A[1] - B[1]) < (A[3] + B[3]) / 2 + 4 and abs(A[2] - B[2]) < (A[4] + B[4]) / 2 + 4:
                probs.append(f"overlap {a} / {b}")
    # lines through shapes / labels
    for cid, src, tgt, pts in edges:
        vis = visible(src, tgt, pts)
        for k, sh in allshapes.items():
            if k in (src, tgt) or k == cid + "_l" or k in (src + "_lbl", tgt + "_lbl") and False:
                continue
            if k.endswith("_lbl") and k[:-4] in (src, tgt):
                if any(inside(sh, x, y, 2) for x, y in vis):
                    probs.append(f"{cid} runs through the name of {k[:-4]}")
                continue
            if any(inside(sh, x, y, 3) for x, y in vis):
                probs.append(f"{cid} runs through {k}")
    # lines crossing
    segs = []
    for cid, src, tgt, pts in edges:
        vis = visible(src, tgt, pts)
        segs.append((cid, src, tgt, vis))
    for i, (a, s1, t1, va) in enumerate(segs):
        for b, s2, t2, vb in segs[i + 1:]:
            # lines leaving the same shape touch at its border: ignore that spot
            shared = [shapes[n] for n in {s1, t1} & {s2, t2}]
            keep = lambda v: [p for p in v if not any(inside(sh, *p, 14) for sh in shared)]
            ka, kb = keep(va), keep(vb)
            sa, sb = list(zip(ka, ka[1:])), list(zip(kb, kb[1:]))
            hit = False
            for p, q in sa[::1]:
                for r, s in sb:
                    if seg_cross(p, q, r, s):
                        hit = True
                        break
                if hit:
                    break
            if hit:
                probs.append(f"cross {a} / {b}")
    return probs


# ------------------------------------------------------------------ layout
A, B, C, D = 470, 760, 1050, 1330          # use case columns (centre x)
BX0, BX1, BY0, BY1 = 300, 1470, 120, 1530  # system boundary

add("boundary", "<b>Bantu Desa — AI Help Desk System</b>",
    "rounded=0;whiteSpace=wrap;html=1;fillColor=none;strokeColor=#000000;verticalAlign=top;"
    "align=left;spacingLeft=10;spacingTop=6;fontSize=12;", BX0, BY0, BX1 - BX0, BY1 - BY0)
add("title", "<b>Figure 4.15 Use Case Diagram — Bantu Desa AI Help Desk (Iteration 3)</b>",
    "text;html=1;align=left;verticalAlign=middle;fontSize=14;", 20, 0, 640, 30)

# external systems (top, left, bottom)
system("gemini", 760, 62, "Google Gemini API")
system("drive", C, 62, "Google Drive", 160)
system("email", 120, 1440, "Email Service<br>(Gmail SMTP)", 150)
system("sched", 1300, 1580, "Laravel Scheduler", 170)

# human actors
RX = 1680
actor("guest", 120, 300, "Guest", side="left")
actor("villager", 120, 800, "Villager", side="left")
actor("pic", RX, 300, "PIC", side="above")
actor("kepala", RX, 560, "Kepala Desa", side="right")
actor("admin", 1700, 920, "Admin", side="right")
actor("staff", 300, 1650, "Village Staff", abstract=True)

# use cases — villager side
uc("uc02", A, 180, "UC-02<br>Register Account")
uc("uc23", A, 275, "UC-23<br>Switch Language (EN/ID)")
uc("uc05", A, 390, "UC-05<br>Interact with Chatbot (Sari)")
uc("uc07", A, 640, "UC-07<br>Submit Service Ticket")
uc("uc11", A, 790, "UC-11<br>Track and Rate Ticket")
uc("uc03", A, 900, "UC-03<br>Manage Profile and Password")

uc("uc06", B, 390, "UC-06<br>Query Knowledge Base via RAG")
uc("uc24", B, 520, "UC-24<br>Generate AI Report Summary")
uc("uc08", B, 640, "UC-08<br>Auto-Categorise Ticket")
uc("uc09", B, 740, "UC-09<br>Auto-Prioritise Ticket")
uc("uc10", B, 840, "UC-10<br>Recommend PIC Department")

# knowledge base (top middle)
uc("uc27", C, 200, "UC-27<br>Add Resolution to Knowledge Base")
uc("uc17", C, 320, "UC-17<br>Manage Knowledge Base")

# PIC
uc("uc16", D, 200, "UC-16<br>Resolve Ticket with AI Reply")
uc("uc25", D, 295, "UC-25<br>Update Ticket Status")
uc("uc26", D, 390, "UC-26<br>View My Resolved Tickets and Rating")
uc("uc14", D, 470, "UC-14<br>Search and Filter Tickets")

# Admin
uc("uc18", D, 630, "UC-18<br>Retrain Models (HITL)")
uc("uc19", D, 712, "UC-19<br>View Analytics Dashboard")
uc("uc20", D, 794, "UC-20<br>View Audit Log")
uc("uc21", D, 876, "UC-21<br>Manage Villager Accounts")
uc("uc22", D, 958, "UC-22<br>Manage Staff Accounts")
uc("uc15", D, 1040, "UC-15<br>Create Walk-in Ticket")
uc("uc14a", D, 1122, "UC-14a<br>Export Tickets to CSV")
uc("uc13", D, 1204, "UC-13<br>Review and Manage Ticket")
uc("uc13a", C, 1114, "UC-13a<br>Approve AI Recommendation")
uc("uc13b", C, 1204, "UC-13b<br>Override AI Recommendation")
uc("uc13c", C, 1294, "UC-13c<br>Adjust SLA Deadline")

# shared by every signed-in user
uc("uc01a", 420, 1440, "UC-01a<br>Reset Password")
uc("uc01", 650, 1440, "UC-01<br>Login / Authenticate User")
uc("uc04", 900, 1440, "UC-04<br>Switch Theme")
uc("uc12", 1150, 1440, "UC-12<br>Receive Notifications")

# ------------------------------------------------------------------ links
for t in ("uc02", "uc23", "uc05"):
    edge(f"guest_{t}", "guest", t, "assoc", tip="l")
for t in ("uc07", "uc11", "uc03"):
    edge(f"vil_{t}", "villager", t, "assoc", tip="l")
for t in ("uc01", "uc04", "uc12"):
    edge(f"vil_{t}", "villager", t, "assoc")
for t in ("uc16", "uc25", "uc26", "uc14"):
    edge(f"pic_{t}", "pic", t, "assoc", tip="r")
for t in ("uc14", "uc18", "uc19", "uc20", "uc21", "uc22", "uc15", "uc14a", "uc13"):
    edge(f"adm_{t}", "admin", t, "assoc", tip="r")
# Admin → UC-17 runs through the gap between UC-14 and UC-18
edge("adm_uc17", "admin", "uc17", "assoc", via=[(1415, 585), (1100, 585)])
for t in ("uc01", "uc04", "uc12"):
    edge(f"stf_{t}", "staff", t, "assoc")

edge("gen_vil", "villager", "guest", "gen")
edge("gen_kep", "kepala", "pic", "gen")
# Admin and PIC → Village Staff share one arrowhead (UML generalisation tree)
edge("gen_pic", "pic", "staff", "gen", via=[(1800, 300), (1800, 1650)], tip="r")
edge("gen_adm", "admin", "staff", "gen", via=[(1700, 1650)], tip="r")

edge("gem_06", "gemini", "uc06", "assoc")
edge("gem_24", "gemini", "uc24", "assoc", via=[(880, 62), (880, 520)])
edge("gem_16", "gemini", "uc16", "assoc", via=[(760, 18), (D, 18)])
edge("drv_27", "drive", "uc27", "assoc")
edge("drv_17", "drive", "uc17", "assoc", via=[(920, 62), (920, 320)])
edge("mail_01a", "email", "uc01a", "assoc")
edge("sch_12", "sched", "uc12", "assoc")

edge("inc_05_06", "uc05", "uc06", "include", "«include»")
edge("ext_07_05", "uc07", "uc05", "extend",
     "«extend»<br>[Sari suggests a report<br>after 3 unclear answers]", lbl_w=150)
edge("ext_24_07", "uc24", "uc07", "extend", "«extend»<br>[opened from a chat]", lbl_w=112)
for t in ("uc08", "uc09", "uc10"):
    edge(f"inc_07_{t}", "uc07", t, "include")
    edge(f"inc_15_{t}", "uc15", t, "include", stip="l")
edge("inc_16_27", "uc16", "uc27", "include", "«include»", lbl_at=(1190, 150))
edge("ext_01a", "uc01a", "uc01", "extend", "«extend»<br>[forgot password]", lbl_w=100,
     lbl_at=(535, 1385))
for t in ("uc13a", "uc13b", "uc13c"):
    edge(f"ext_{t}", t, "uc13", "extend")

# shared «include» / «extend» captions for the fans (placed in free space)
def caption(cid, x, y, text, w=60):
    add(cid, text, "text;html=1;align=center;verticalAlign=middle;fontSize=10;", x - w / 2, y - 8, w, 16)
    labels[cid] = ("rect", x, y, w, 16, None)

caption("cap_inc07", 612, 663, "«include»")
caption("cap_inc15", 905, 802, "«include»", 56)
caption("cap_ext13", 1190, 1222, "«extend»")

add("note", "<b>Notes</b><br>1. Guest = visitor without an account; Villager = resident with an account "
    "(inherits the Guest's use cases). Village Staff is abstract: Admin and PIC inherit its use cases "
    "(UC-01, UC-04, UC-12); Kepala Desa inherits PIC's (works on reports escalated to them).<br>"
    "2. Login (UC-01) is a precondition of every use case except UC-02, UC-05, UC-23.<br>"
    "3. UC-03 (profile, password) is for villagers only; staff accounts are managed by the Admin "
    "(UC-21, UC-22).<br>4. UC-14a is Admin only; a PIC can filter tickets (UC-14) but not export.<br>"
    "5. «system» actors are external services outside the system boundary.",
    "shape=note;whiteSpace=wrap;html=1;size=14;align=left;verticalAlign=top;spacingLeft=6;"
    "spacingTop=4;fontSize=10;fillColor=#FFF9DB;strokeColor=#C9A227;", 1850, 120, 300, 230)
shapes["note"] = ("rect", 2000, 235, 300, 230)

probs = check()
if probs:
    print(f"{len(probs)} problem(s):")
    print("\n".join(sorted(set(probs))))
    sys.exit(1)
xml = ("<mxGraphModel dx=\"1400\" dy=\"900\" grid=\"1\" gridSize=\"10\" guides=\"1\" tooltips=\"1\" "
       "connect=\"1\" arrows=\"1\" fold=\"1\" page=\"1\" pageScale=\"1\" pageWidth=\"2140\" "
       "pageHeight=\"1740\" math=\"0\" shadow=\"0\"><root><mxCell id=\"0\"/><mxCell id=\"1\" parent=\"0\"/>"
       + "".join(cells) + "</root></mxGraphModel>")
(OUT / "use-case-diagram.drawio").write_text(
    f'<mxfile host="app.diagrams.net"><diagram id="use-case" name="Use case diagram">{xml}</diagram></mxfile>',
    encoding="utf-8")
print(f"OK use-case-diagram.drawio: {len(shapes)} shapes, {len(edges)} lines, no crossings or overlaps")
