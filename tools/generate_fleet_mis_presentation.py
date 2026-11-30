from pathlib import Path

from pptx import Presentation
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor


OUT = Path("presentations/Fleet_MIS_Presentation.pptx")
W, H = Inches(13.333), Inches(7.5)

NAVY = "102A43"
BLUE = "1479B8"
TEAL = "00A6A6"
GREEN = "2BAE66"
AMBER = "F4A340"
RED = "D95D5D"
INK = "1D2939"
MUTED = "667085"
LIGHT = "F4F7FA"
PALE = "EAF3F8"
WHITE = "FFFFFF"


def rgb(value):
    return RGBColor.from_string(value)


def add_box(slide, x, y, w, h, fill=WHITE, line=None, radius=True):
    shape = slide.shapes.add_shape(
        MSO_SHAPE.ROUNDED_RECTANGLE if radius else MSO_SHAPE.RECTANGLE,
        x, y, w, h,
    )
    shape.fill.solid()
    shape.fill.fore_color.rgb = rgb(fill)
    shape.line.color.rgb = rgb(line or fill)
    return shape


def add_text(slide, text, x, y, w, h, size=18, color=INK, bold=False,
             align=PP_ALIGN.LEFT, font="Aptos", valign=MSO_ANCHOR.TOP):
    box = slide.shapes.add_textbox(x, y, w, h)
    tf = box.text_frame
    tf.clear()
    tf.margin_left = tf.margin_right = 0
    tf.margin_top = tf.margin_bottom = 0
    tf.vertical_anchor = valign
    lines = text.split("\n")
    for index, line in enumerate(lines):
        p = tf.paragraphs[0] if index == 0 else tf.add_paragraph()
        p.text = line
        p.alignment = align
        p.space_after = Pt(0)
        for run in p.runs:
            run.font.name = font
            run.font.size = Pt(size)
            run.font.bold = bold
            run.font.color.rgb = rgb(color)
    return box


def title(slide, heading, subheading=None, page=None):
    add_text(slide, heading, Inches(.65), Inches(.42), Inches(10.7), Inches(.4), 27, NAVY, True)
    if subheading:
        add_text(slide, subheading, Inches(.67), Inches(.9), Inches(11.4), Inches(.32), 11, MUTED)
    slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(.67), Inches(1.25), Inches(1.0), Inches(.045)).fill.solid()
    accent = slide.shapes[-1]
    accent.fill.fore_color.rgb = rgb(TEAL)
    accent.line.color.rgb = rgb(TEAL)
    if page:
        add_text(slide, f"FLEET MIS  |  {page:02d}", Inches(11.4), Inches(7.08), Inches(1.2), Inches(.18), 8, MUTED, align=PP_ALIGN.RIGHT)


def footer(slide, text="Source: FleetManager backend schema and API routes • 20 Aug 2026"):
    add_text(slide, text, Inches(.67), Inches(7.08), Inches(8.8), Inches(.18), 8, MUTED)


def bullet(slide, heading, body, x, y, w, accent=TEAL):
    slide.shapes.add_shape(MSO_SHAPE.OVAL, x, y + Inches(.07), Inches(.14), Inches(.14)).fill.solid()
    dot = slide.shapes[-1]
    dot.fill.fore_color.rgb = rgb(accent)
    dot.line.color.rgb = rgb(accent)
    add_text(slide, heading, x + Inches(.25), y, w - Inches(.25), Inches(.22), 13, INK, True)
    add_text(slide, body, x + Inches(.25), y + Inches(.27), w - Inches(.25), Inches(.46), 10.5, MUTED)


def card(slide, x, y, w, h, heading, body, accent=TEAL):
    add_box(slide, x, y, w, h, WHITE, "DCE6ED")
    add_box(slide, x, y, Inches(.09), h, accent, accent, False)
    add_text(slide, heading, x + Inches(.25), y + Inches(.17), w - Inches(.4), Inches(.26), 14, NAVY, True)
    add_text(slide, body, x + Inches(.25), y + Inches(.55), w - Inches(.42), h - Inches(.68), 10.5, MUTED)


def slide_title(prs):
    s = prs.slides.add_slide(prs.slide_layouts[6])
    add_box(s, 0, 0, W, H, NAVY, NAVY, False)
    add_box(s, Inches(8.7), 0, Inches(4.63), H, "123B5D", "123B5D", False)
    # Graphic: fleet route / connected assets
    for x, y, r, col in [(9.4, 1.35, .22, TEAL), (11.55, 2.0, .16, AMBER), (10.35, 3.4, .26, GREEN), (12.0, 4.35, .2, TEAL), (9.15, 5.4, .18, AMBER)]:
        sh = s.shapes.add_shape(MSO_SHAPE.OVAL, Inches(x), Inches(y), Inches(r), Inches(r))
        sh.fill.solid(); sh.fill.fore_color.rgb = rgb(col); sh.line.color.rgb = rgb(col)
    for x, y, w, h in [(9.55,1.55,1.8,.45),(10.55,2.2,.14,1.0),(10.6,3.5,1.28,.65),(9.33,4.55,.75,.75)]:
        sh = s.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(.035))
        sh.fill.solid(); sh.fill.fore_color.rgb = rgb("79BFD3"); sh.line.color.rgb = rgb("79BFD3")
    add_text(s, "FLEET\nMANAGEMENT\nINFORMATION SYSTEM", Inches(.75), Inches(1.15), Inches(7.5), Inches(2.1), 28, WHITE, True)
    add_text(s, "Management presentation • operational visibility, cost control and workshop governance", Inches(.78), Inches(3.55), Inches(6.8), Inches(.45), 14, "C5D8E5")
    add_box(s, Inches(.78), Inches(4.55), Inches(2.35), Inches(.43), TEAL, TEAL)
    add_text(s, "SYSTEM OVERVIEW", Inches(.92), Inches(4.66), Inches(2.0), Inches(.2), 10, WHITE, True, align=PP_ALIGN.CENTER)
    add_text(s, "Prepared from the FleetManager backend data model\n20 August 2026", Inches(.78), Inches(6.35), Inches(4.4), Inches(.48), 10, "C5D8E5")


def slide_exec(prs):
    s = prs.slides.add_slide(prs.slide_layouts[6]); title(s, "Executive view", "What the current system can organise — and where management reporting should mature.", 2)
    add_box(s, Inches(.67), Inches(1.6), Inches(3.65), Inches(4.7), PALE, PALE)
    add_text(s, "THE MIS CONNECTS", Inches(.95), Inches(1.92), Inches(2.9), Inches(.2), 10, BLUE, True)
    add_text(s, "Fleet assets\nwith trip activity,\noperating costs\nand controls.", Inches(.95), Inches(2.28), Inches(2.85), Inches(1.6), 24, NAVY, True)
    add_text(s, "A shared record for operations, stores, workshop and management.", Inches(.95), Inches(4.52), Inches(2.85), Inches(.6), 11, MUTED)
    bullet(s, "One operational backbone", "Vehicles, drivers, consignments, fuel, services, tyres, lubricants, expenses and certificates are recorded as connected entities.", Inches(4.8), Inches(1.8), Inches(7.6), TEAL)
    bullet(s, "Approval-led cost control", "Fuel transactions, services, expenses and consignments use pending / approved / rejected states with initiator and approver fields.", Inches(4.8), Inches(3.05), Inches(7.6), AMBER)
    bullet(s, "Job cards are the next workshop control point", "The new job_cards table creates a traceable request and decision record for vehicle, horse, trailer, component and other work.", Inches(4.8), Inches(4.3), Inches(7.6), GREEN)
    add_box(s, Inches(4.8), Inches(5.62), Inches(7.6), Inches(.67), "FFF6E9", "F6D294")
    add_text(s, "Reporting note: no operational records were supplied, so this deck shows the data model and KPI design — not actual fleet performance.", Inches(5.05), Inches(5.83), Inches(7.1), Inches(.22), 10, "8A5A16", True)
    footer(s)


def slide_coverage(prs):
    s = prs.slides.add_slide(prs.slide_layouts[6]); title(s, "MIS coverage", "The system is organised around the fleet asset and its operational lifecycle.", 3)
    cx, cy = Inches(6.0), Inches(3.3)
    add_box(s, cx, cy, Inches(1.35), Inches(.68), NAVY, NAVY)
    add_text(s, "FLEET\nASSET", cx, cy + Inches(.11), Inches(1.35), Inches(.38), 13, WHITE, True, PP_ALIGN.CENTER)
    items = [
        ("Master data", "Vehicles • drivers • fuels\nStores • spare parts", 1.0, 1.7, BLUE),
        ("Operations", "Consignments • routes\nMileage • load weights", 4.15, 1.55, TEAL),
        ("Cost capture", "Fuel • services • expenses\nLubricants • allowances", 8.4, 1.55, AMBER),
        ("Workshop", "Tyres • movements • repairs\nJob cards • mechanics", 1.0, 4.75, GREEN),
        ("Compliance", "Insurance • COF\nDocuments • audit trail", 4.15, 5.05, BLUE),
        ("Management", "Approvals • reports\nExports • dashboard", 8.4, 4.75, TEAL),
    ]
    for head, body, x, y, col in items:
        card(s, Inches(x), Inches(y), Inches(2.9), Inches(1.18), head, body, col)
    # simple connectors behind boxes / visual relationship
    for x1,y1,x2,y2 in [(3.9,2.3,6.0,3.3),(7.05,2.3,7.35,3.3),(3.9,5.3,6.0,3.8),(7.05,5.6,7.35,3.8)]:
        ln = s.shapes.add_connector(1, Inches(x1), Inches(y1), Inches(x2), Inches(y2)); ln.line.color.rgb = rgb("A8C8D5"); ln.line.width=Pt(1.3)
    footer(s)


def slide_jobcards(prs):
    s = prs.slides.add_slide(prs.slide_layouts[6]); title(s, "Job cards: the workshop control workflow", "Implemented in migration 2026_07_15_081834_create_job_cards_table.php.", 4)
    steps = [("1", "Open", "Record date, asset type and linked vehicle."), ("2", "Review", "Opened-by user submits for decision."), ("3", "Decide", "Status becomes accepted or rejected."), ("4", "Analyse", "Use decisions as the start of workshop MIS reporting.")]
    x = .85
    for idx, (num, head, body) in enumerate(steps):
        add_box(s, Inches(x), Inches(2.0), Inches(2.65), Inches(2.1), WHITE, "DCE6ED")
        sh = s.shapes.add_shape(MSO_SHAPE.OVAL, Inches(x+.22), Inches(2.23), Inches(.45), Inches(.45)); sh.fill.solid(); sh.fill.fore_color.rgb=rgb([BLUE,TEAL,AMBER,GREEN][idx]); sh.line.color.rgb=rgb([BLUE,TEAL,AMBER,GREEN][idx])
        add_text(s, num, Inches(x+.22), Inches(2.34), Inches(.45), Inches(.15), 12, WHITE, True, PP_ALIGN.CENTER)
        add_text(s, head, Inches(x+.83), Inches(2.28), Inches(1.55), Inches(.23), 15, NAVY, True)
        add_text(s, body, Inches(x+.25), Inches(2.98), Inches(2.15), Inches(.62), 10.5, MUTED)
        if idx < 3:
            add_text(s, "→", Inches(x+2.76), Inches(2.85), Inches(.38), Inches(.3), 20, "A8C8D5", True, PP_ALIGN.CENTER)
        x += 3.12
    card(s, Inches(.85), Inches(4.78), Inches(5.65), Inches(1.05), "What is captured now", "Type: vehicle / horse / trailer / component / other • optional vehicle link • date • opened_by • status: pending / accepted / rejected.", TEAL)
    card(s, Inches(6.82), Inches(4.78), Inches(5.65), Inches(1.05), "What to add for a complete maintenance MIS", "Priority, fault / work description, assigned mechanic, labour and parts, downtime, completion date, closure status and failure code.", AMBER)
    footer(s, "Source: database/migrations/2026_07_15_081834_create_job_cards_table.php • 20 Aug 2026")


def slide_kpis(prs):
    s = prs.slides.add_slide(prs.slide_layouts[6]); title(s, "KPI framework", "Recommended management measures, mapped to the current data model.", 5)
    cols = [("KPI family", 0.7, 2.1), ("Management question", 2.8, 4.0), ("Current data signals", 6.8, 3.45), ("Readiness", 10.25, 2.35)]
    for text_,x,w in cols:
        add_box(s, Inches(x), Inches(1.55), Inches(w), Inches(.48), NAVY, NAVY, False); add_text(s,text_, Inches(x+.12),Inches(1.69),Inches(w-.2),Inches(.16),10,WHITE,True)
    rows = [
        ("Availability", "Which assets are fit to operate?", "vehicle status; job-card decisions", "Partial", AMBER),
        ("Fuel efficiency", "What is cost and litres per km?", "fuel quantity, cost/litre, mileage", "Needs validated mileage", AMBER),
        ("Trip economics", "Which consignments generate the highest cost?", "allowance, fuel, service, expenses, lubricants", "Available", GREEN),
        ("Maintenance", "Where are repeat costs and downtime?", "services, parts, tyres; job cards", "Partial", AMBER),
        ("Compliance", "Which certificates require attention?", "issue / expiry dates, validity status", "Available", GREEN),
    ]
    y=2.05
    for family,question,signals,ready,col in rows:
        add_box(s, Inches(.7), Inches(y), Inches(11.9), Inches(.76), "F8FAFC", "E4EBF0", False)
        add_text(s,family,Inches(.82),Inches(y+.21),Inches(1.8),Inches(.2),11,NAVY,True)
        add_text(s,question,Inches(2.92),Inches(y+.15),Inches(3.65),Inches(.4),10,MUTED)
        add_text(s,signals,Inches(6.92),Inches(y+.15),Inches(3.1),Inches(.4),10,MUTED)
        add_box(s,Inches(10.48),Inches(y+.18),Inches(1.55),Inches(.31),col,col)
        add_text(s,ready.upper(),Inches(10.48),Inches(y+.27),Inches(1.55),Inches(.12),8,WHITE,True,PP_ALIGN.CENTER)
        y+=.82
    add_box(s, Inches(.7), Inches(6.22), Inches(11.9), Inches(.45), PALE, PALE, False)
    add_text(s, "Define formulas, data-quality rules and reporting cadence before setting targets. A KPI is reliable only when the source field is complete and approved.", Inches(.92), Inches(6.36), Inches(11.4), Inches(.15), 10, NAVY, True)
    footer(s)


def slide_dashboard(prs):
    s = prs.slides.add_slide(prs.slide_layouts[6]); title(s, "Management dashboard design", "A monthly executive view should lead from exceptions to the underlying asset or consignment.", 6)
    metrics = [("Fleet availability", "Active fleet vs. unavailable / written-off", TEAL), ("Fuel cost / km", "Approved fuel spend ÷ validated mileage", AMBER), ("Maintenance exposure", "Open job cards + pending services", RED), ("Certificate risk", "Expired or near-expiry certificates", BLUE)]
    x=.7
    for head,body,col in metrics:
        add_box(s, Inches(x), Inches(1.55), Inches(2.85), Inches(1.08), WHITE, "DCE6ED")
        add_box(s, Inches(x), Inches(1.55), Inches(2.85), Inches(.1), col, col, False)
        add_text(s,head,Inches(x+.18),Inches(1.82),Inches(2.45),Inches(.18),12,NAVY,True)
        add_text(s,body,Inches(x+.18),Inches(2.15),Inches(2.45),Inches(.26),9.5,MUTED)
        x+=3.05
    card(s, Inches(.7), Inches(3.05), Inches(4.0), Inches(2.65), "1. Fleet exception list", "• Assets not active\n• Pending or accepted job cards\n• High-cost / repeat service events\n• Tyres in repair or scrapped\n• Certificates expiring soon", RED)
    card(s, Inches(4.95), Inches(3.05), Inches(3.7), Inches(2.65), "2. Cost drill-down", "Start at period total → cost category → consignment → vehicle → transaction.\n\nUse approval status as a default filter.", AMBER)
    card(s, Inches(8.9), Inches(3.05), Inches(3.7), Inches(2.65), "3. Accountability", "Show capturer / initiator, approver, age in pending state and action owner.\n\nEscalate unresolved exceptions weekly.", TEAL)
    footer(s)


def slide_controls(prs):
    s = prs.slides.add_slide(prs.slide_layouts[6]); title(s, "Control model and reporting cadence", "The existing workflow fields support clear accountability when used consistently.", 7)
    stages=[("Capture", "Operations / stores / workshop logs the event", BLUE), ("Validate", "Required linkage, dates, costs and mileage are checked", TEAL), ("Approve", "An independent approver accepts or rejects", AMBER), ("Review", "Management consumes approved data and exceptions", GREEN)]
    x=.75
    for i,(head,body,col) in enumerate(stages):
        add_box(s,Inches(x),Inches(1.75),Inches(2.8),Inches(1.48),WHITE,"DCE6ED")
        add_box(s,Inches(x),Inches(1.75),Inches(2.8),Inches(.12),col,col,False)
        add_text(s,head,Inches(x+.2),Inches(2.08),Inches(2.3),Inches(.22),15,NAVY,True)
        add_text(s,body,Inches(x+.2),Inches(2.5),Inches(2.3),Inches(.38),10,MUTED)
        if i<3: add_text(s,"→",Inches(x+2.85),Inches(2.32),Inches(.3),Inches(.2),18,"A8C8D5",True,PP_ALIGN.CENTER)
        x+=3.1
    card(s, Inches(.75), Inches(4.0), Inches(3.7), Inches(1.5), "Daily", "Operational exceptions: inactive assets, job-card intake, fuel/service records and items awaiting approval.", TEAL)
    card(s, Inches(4.8), Inches(4.0), Inches(3.7), Inches(1.5), "Weekly", "Workshop and fleet review: unresolved jobs, tyre movements / repairs, compliance exceptions and recurring costs.", AMBER)
    card(s, Inches(8.85), Inches(4.0), Inches(3.7), Inches(1.5), "Monthly", "Executive MIS: fleet availability, approved cost profile, trip economics, compliance and corrective actions.", GREEN)
    footer(s)


def slide_roadmap(prs):
    s = prs.slides.add_slide(prs.slide_layouts[6]); title(s, "Recommended roadmap", "Build from controlled transaction capture to dependable decision support.", 8)
    roadmap=[
        ("0–30 days", "Complete the job-card data model", "Add work details, priority, assignments, closure and cost / downtime fields. Seed meaningful mechanic attributes.", TEAL),
        ("31–60 days", "Standardise data quality", "Mandate asset and consignment linkage where applicable; validate mileage and approval ageing; define ownership.", AMBER),
        ("61–90 days", "Publish the management MIS", "Deliver KPI definitions, a monthly dashboard, exception drill-downs and scheduled certificate / approval alerts.", GREEN),
    ]
    y=1.65
    for period,head,body,col in roadmap:
        add_box(s,Inches(.75),Inches(y),Inches(1.55),Inches(1.25),col,col)
        add_text(s,period,Inches(.87),Inches(y+.47),Inches(1.3),Inches(.2),14,WHITE,True,PP_ALIGN.CENTER)
        add_box(s,Inches(2.52),Inches(y),Inches(9.9),Inches(1.25),WHITE,"DCE6ED")
        add_text(s,head,Inches(2.82),Inches(y+.22),Inches(4.5),Inches(.25),15,NAVY,True)
        add_text(s,body,Inches(2.82),Inches(y+.64),Inches(9.1),Inches(.35),10.5,MUTED)
        y+=1.53
    add_box(s, Inches(.75), Inches(6.35), Inches(11.65), Inches(.36), NAVY, NAVY, False)
    add_text(s, "Decision requested: confirm KPI owners, reporting cadence, and the minimum job-card fields required before rollout.", Inches(1.0), Inches(6.46), Inches(11.1), Inches(.15), 10, WHITE, True, PP_ALIGN.CENTER)
    footer(s)


def main():
    OUT.parent.mkdir(exist_ok=True)
    prs = Presentation()
    prs.slide_width, prs.slide_height = W, H
    prs.core_properties.title = "Fleet Management Information System"
    prs.core_properties.subject = "Fleet MIS presentation based on FleetManager backend schema"
    prs.core_properties.author = "FleetManager"
    slide_title(prs)
    slide_exec(prs)
    slide_coverage(prs)
    slide_jobcards(prs)
    slide_kpis(prs)
    slide_dashboard(prs)
    slide_controls(prs)
    slide_roadmap(prs)
    prs.save(OUT)
    print(OUT.resolve())


if __name__ == "__main__":
    main()
