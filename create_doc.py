from docx import Document
from docx.shared import Inches, Pt, Cm, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml.ns import qn, nsdecls
from docx.oxml import parse_xml

doc = Document()

# -- Page setup --
for section in doc.sections:
    section.top_margin = Cm(2)
    section.bottom_margin = Cm(2)
    section.left_margin = Cm(2.5)
    section.right_margin = Cm(2.5)

# -- Style defaults --
style = doc.styles['Normal']
font = style.font
font.name = 'Calibri'
font.size = Pt(11)
font.color.rgb = RGBColor(0x33, 0x33, 0x33)

# Helper functions
def add_colored_heading(text, level=1, color=RGBColor(0x1B, 0x3A, 0x5C)):
    h = doc.add_heading(text, level=level)
    for run in h.runs:
        run.font.color.rgb = color
        run.font.name = 'Calibri'
    return h

def add_bullet(text, bold_prefix=None, indent_level=0):
    p = doc.add_paragraph(style='List Bullet')
    p.paragraph_format.space_after = Pt(2)
    p.paragraph_format.space_before = Pt(1)
    if indent_level > 0:
        p.paragraph_format.left_indent = Cm(1.2 * indent_level)
    if bold_prefix:
        run = p.add_run(bold_prefix)
        run.bold = True
        run.font.size = Pt(11)
        run.font.name = 'Calibri'
        p.add_run(text).font.size = Pt(11)
    else:
        run = p.add_run(text)
        run.font.size = Pt(11)
        run.font.name = 'Calibri'
    return p

def add_separator():
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(4)
    p.paragraph_format.space_after = Pt(4)
    # Add a horizontal line via bottom border on paragraph
    pPr = p._p.get_or_add_pPr()
    pBdr = parse_xml(
        '<w:pBdr %s>'
        '  <w:bottom w:val="single" w:sz="6" w:space="1" w:color="1B3A5C"/>'
        '</w:pBdr>' % nsdecls('w')
    )
    pPr.append(pBdr)

# =====================================================
# TITLE PAGE
# =====================================================
for _ in range(6):
    doc.add_paragraph()

# Title
title = doc.add_paragraph()
title.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = title.add_run('YALLA MEDIA')
run.bold = True
run.font.size = Pt(36)
run.font.color.rgb = RGBColor(0x1B, 0x3A, 0x5C)
run.font.name = 'Calibri'

# Subtitle
subtitle = doc.add_paragraph()
subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = subtitle.add_run('System Requirements Document')
run.font.size = Pt(18)
run.font.color.rgb = RGBColor(0x5B, 0x9B, 0xD5)
run.font.name = 'Calibri'

# Decorative line
line = doc.add_paragraph()
line.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = line.add_run('_' * 50)
run.font.color.rgb = RGBColor(0x1B, 0x3A, 0x5C)

doc.add_paragraph()

# Info table on title page
info_table = doc.add_table(rows=3, cols=2)
info_table.alignment = WD_TABLE_ALIGNMENT.CENTER
info_data = [
    ('Project:', 'Yalla Media Advertising Platform'),
    ('Platforms:', 'Android, iOS, Web'),
    ('Document Type:', 'System Requirements Specification'),
]
for i, (label, value) in enumerate(info_data):
    cell_l = info_table.cell(i, 0)
    cell_r = info_table.cell(i, 1)
    cell_l.text = ''
    cell_r.text = ''
    run_l = cell_l.paragraphs[0].add_run(label)
    run_l.bold = True
    run_l.font.size = Pt(12)
    run_l.font.color.rgb = RGBColor(0x1B, 0x3A, 0x5C)
    cell_l.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.RIGHT
    run_r = cell_r.paragraphs[0].add_run(value)
    run_r.font.size = Pt(12)
    run_r.font.color.rgb = RGBColor(0x33, 0x33, 0x33)

# Remove table borders
for row in info_table.rows:
    for cell in row.cells:
        tc = cell._tc
        tcPr = tc.get_or_add_tcPr()
        tcBorders = parse_xml(
            '<w:tcBorders %s>'
            '  <w:top w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            '  <w:left w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            '  <w:bottom w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            '  <w:right w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            '</w:tcBorders>' % nsdecls('w')
        )
        tcPr.append(tcBorders)

# Page break
doc.add_page_break()

# =====================================================
# TABLE OF CONTENTS (simple)
# =====================================================
add_colored_heading('Table of Contents', level=1)
toc_items = [
    '1. System Overview',
    '2. System Actors',
    '3. Platforms',
    '4. Customer Features (Mobile & Web)',
    '5. Role-Based Permissions',
    '6. Campaign Types',
    '7. Unique Features',
    '8. System Infrastructure',
]
for item in toc_items:
    p = doc.add_paragraph(item)
    p.paragraph_format.space_after = Pt(6)
    p.runs[0].font.size = Pt(12)
    p.runs[0].font.color.rgb = RGBColor(0x33, 0x33, 0x33)

doc.add_page_break()

# =====================================================
# 1. SYSTEM OVERVIEW
# =====================================================
add_colored_heading('1. System Overview', level=1)
p = doc.add_paragraph(
    'Yalla Media is a comprehensive advertising management platform that enables customers '
    'to create and manage advertising campaigns across multiple channels. The system supports '
    'multiple user roles with distinct permissions, and is available on Android, iOS, and Web platforms.'
)
p.paragraph_format.space_after = Pt(12)

add_separator()

# =====================================================
# 2. SYSTEM ACTORS
# =====================================================
add_colored_heading('2. System Actors', level=1)
p = doc.add_paragraph('The system defines the following user roles:')
p.paragraph_format.space_after = Pt(8)

actors_table = doc.add_table(rows=6, cols=2)
actors_table.style = 'Light Grid Accent 1'
actors_table.alignment = WD_TABLE_ALIGNMENT.CENTER

# Header row
header_cells = actors_table.rows[0].cells
header_cells[0].text = '#'
header_cells[1].text = 'Actor'
for cell in header_cells:
    for paragraph in cell.paragraphs:
        paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for run in paragraph.runs:
            run.bold = True
            run.font.size = Pt(11)

actors = ['Super Admin', 'Admin', 'Accountant', 'Employee', 'Customer']
for i, actor in enumerate(actors):
    row = actors_table.rows[i + 1]
    row.cells[0].text = str(i + 1)
    row.cells[1].text = actor
    row.cells[0].paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER

add_separator()

# =====================================================
# 3. PLATFORMS
# =====================================================
add_colored_heading('3. Platforms', level=1)

platform_table = doc.add_table(rows=4, cols=3)
platform_table.style = 'Light Grid Accent 1'
platform_table.alignment = WD_TABLE_ALIGNMENT.CENTER

headers = ['Platform', 'Type', 'Target Users']
for i, h in enumerate(headers):
    cell = platform_table.rows[0].cells[i]
    cell.text = h
    cell.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER
    for run in cell.paragraphs[0].runs:
        run.bold = True

platform_data = [
    ('Android', 'Mobile App', 'Customers'),
    ('iOS', 'Mobile App', 'Customers'),
    ('Web', 'Website', 'All Users'),
]
for i, (plat, typ, target) in enumerate(platform_data):
    row = platform_table.rows[i + 1]
    row.cells[0].text = plat
    row.cells[1].text = typ
    row.cells[2].text = target
    for cell in row.cells:
        cell.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER

add_separator()

# =====================================================
# 4. CUSTOMER FEATURES
# =====================================================
add_colored_heading('4. Customer Features (Mobile & Web)', level=1)

add_colored_heading('4.1 Dashboard Statistics', level=2, color=RGBColor(0x2E, 0x74, 0xB5))
stats = ['Active Campaigns', 'Linked Accounts', 'Total Clicks', 'Spending This Month', 'Available Balance']
for s in stats:
    add_bullet(s)

add_colored_heading('4.2 Account Management', level=2, color=RGBColor(0x2E, 0x74, 0xB5))
account_features = ['Add New Account', 'Top Up Credit', 'View Bills', 'Manage Advertising Accounts', 'View Balance Movement']
for f in account_features:
    add_bullet(f)

add_colored_heading('4.3 Campaign Management', level=2, color=RGBColor(0x2E, 0x74, 0xB5))
add_bullet('Create a Campaign')
add_bullet('Select all campaign details')

add_colored_heading('4.4 Settings', level=2, color=RGBColor(0x2E, 0x74, 0xB5))
settings = ['Edit Profile', 'Change Password', 'Change Language', 'Change App Mode (Dark / Light)']
for s in settings:
    add_bullet(s)

add_separator()

# =====================================================
# 5. ROLE-BASED PERMISSIONS
# =====================================================
add_colored_heading('5. Role-Based Permissions', level=1)

# -- Super Admin --
add_colored_heading('5.1 Super Admin', level=2, color=RGBColor(0x2E, 0x74, 0xB5))
p = doc.add_paragraph('The Super Admin has full access to the system, including:')
p.paragraph_format.space_after = Pt(6)

super_admin_perms = [
    'Reports on the size of existing funding, percentage and calculation',
    'Reports on dormant accounts (no action)',
    'Report on accounts with $0 balance',
    'Report on each employee showing how many times they opened the system and how much time they spent using it',
    'View the total balance',
    'Add balance for a specific customer',
    'Create a new Admin or Super Admin',
]
for perm in super_admin_perms:
    add_bullet(perm)

# -- Admin --
add_colored_heading('5.2 Admin', level=2, color=RGBColor(0x2E, 0x74, 0xB5))
p = doc.add_paragraph('The Admin can do everything the Super Admin can, except:')
p.paragraph_format.space_after = Pt(6)

admin_restrictions = [
    'View the total profits and balance',
    'Add balance for a specific customer',
    'Create a new Admin or Super Admin',
]
for r in admin_restrictions:
    p = doc.add_paragraph(style='List Bullet')
    run = p.add_run(r)
    run.font.size = Pt(11)
    run.font.color.rgb = RGBColor(0xC0, 0x39, 0x2B)  # Red to indicate restriction

# -- Employee --
add_colored_heading('5.3 Employee', level=2, color=RGBColor(0x2E, 0x74, 0xB5))
employee_perms = [
    'Manage and view all campaign details',
    'Accept / Reject campaigns',
]
for perm in employee_perms:
    add_bullet(perm)

# -- Accountant --
add_colored_heading('5.4 Accountant', level=2, color=RGBColor(0x2E, 0x74, 0xB5))
accountant_perms = [
    'View all profits and balances for all campaigns',
    'View all receipts',
    'Add new receipts',
    'Add balance for a specific customer after uploading receipts (requires Super Admin approval)',
]
for perm in accountant_perms:
    add_bullet(perm)

add_separator()

# =====================================================
# 6. CAMPAIGN TYPES
# =====================================================
add_colored_heading('6. Campaign Types', level=1)

campaign_table = doc.add_table(rows=5, cols=3)
campaign_table.style = 'Light Grid Accent 1'
campaign_table.alignment = WD_TABLE_ALIGNMENT.CENTER

headers = ['Campaign Type', 'Rate', 'Unit']
for i, h in enumerate(headers):
    cell = campaign_table.rows[0].cells[i]
    cell.text = h
    cell.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER
    for run in cell.paragraphs[0].runs:
        run.bold = True

campaign_data = [
    ('Message Campaign', '$1 = 3 Messages', 'Messages'),
    ('Visits Campaign', '$1 = 20 Taps', 'Taps / Clicks'),
    ('Interaction Campaign', '$1 = 50 Interactions', 'Interactions'),
    ('Views Campaign', 'TBD', 'Views'),
]
for i, (ctype, rate, unit) in enumerate(campaign_data):
    row = campaign_table.rows[i + 1]
    row.cells[0].text = ctype
    row.cells[1].text = rate
    row.cells[2].text = unit
    for cell in row.cells:
        cell.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER

doc.add_paragraph()
note = doc.add_paragraph()
run = note.add_run('Note: ')
run.bold = True
run.font.color.rgb = RGBColor(0xC0, 0x39, 0x2B)
run.font.size = Pt(11)
run = note.add_run('All pricing equations are subject to change before the final build.')
run.font.size = Pt(11)
run.font.color.rgb = RGBColor(0xC0, 0x39, 0x2B)

add_separator()

# =====================================================
# 7. UNIQUE FEATURES
# =====================================================
add_colored_heading('7. Unique Features', level=1)

features = [
    ('Low Balance Warning: ', 'The user will receive a warning when only $10 remains in their account.'),
    ('Minimum Balance Limit: ', 'Users have a minimum balance limit of $10.'),
    ('Campaign Detail Selection: ', 'Users must select all campaign details before submission.'),
]
for bold_part, rest in features:
    add_bullet(rest, bold_prefix=bold_part)

add_separator()

# =====================================================
# 8. SYSTEM INFRASTRUCTURE
# =====================================================
add_colored_heading('8. System Infrastructure', level=1)

infra_table = doc.add_table(rows=3, cols=2)
infra_table.style = 'Light Grid Accent 1'
infra_table.alignment = WD_TABLE_ALIGNMENT.CENTER

headers = ['Metric', 'Requirement']
for i, h in enumerate(headers):
    cell = infra_table.rows[0].cells[i]
    cell.text = h
    cell.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER
    for run in cell.paragraphs[0].runs:
        run.bold = True

infra_data = [
    ('Concurrent Customers', '80 - 90 users per second'),
    ('Employees Online', '6 - 10 employees, 24/7 availability'),
]
for i, (metric, req) in enumerate(infra_data):
    row = infra_table.rows[i + 1]
    row.cells[0].text = metric
    row.cells[1].text = req
    for cell in row.cells:
        cell.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER

# =====================================================
# SAVE
# =====================================================
output_path = r'C:\Users\Lenovo\Desktop\vegaCore\projects\Yalla Media\Yalla_Media_System_Requirements.docx'
doc.save(output_path)
print(f'Document saved to: {output_path}')
