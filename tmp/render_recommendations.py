from pathlib import Path
import re
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import inch
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak

root = Path(r'C:\xampp\htdocs\capstone')
src = root / 'THESIS_RECOMMENDATIONS.md'
out = root / 'THESIS_RECOMMENDATIONS.pdf'
text = src.read_text(encoding='utf-8')
styles = getSampleStyleSheet()
styles.add(ParagraphStyle(name='DocTitle', parent=styles['Title'], fontName='Helvetica-Bold', fontSize=19, leading=23, alignment=TA_CENTER, textColor=colors.HexColor('#183153'), spaceAfter=12))
styles.add(ParagraphStyle(name='H2x', parent=styles['Heading2'], textColor=colors.HexColor('#183153'), spaceBefore=12, spaceAfter=7))
styles.add(ParagraphStyle(name='H3x', parent=styles['Heading3'], textColor=colors.HexColor('#28527a'), spaceBefore=9, spaceAfter=5))
styles.add(ParagraphStyle(name='Bodyx', parent=styles['BodyText'], fontName='Helvetica', fontSize=9.5, leading=14, spaceAfter=7))
styles.add(ParagraphStyle(name='Smallx', parent=styles['BodyText'], fontName='Helvetica', fontSize=8, leading=10))
styles.add(ParagraphStyle(name='Codex', parent=styles['Code'], fontName='Courier', fontSize=7, leading=9, leftIndent=8, backColor=colors.HexColor('#f1f4f8'), borderPadding=6, spaceAfter=8))

def inline(s):
    s = s.replace('&','&amp;').replace('<','&lt;').replace('>','&gt;')
    s = re.sub(r'\*\*(.+?)\*\*', r'<b>\1</b>', s)
    s = re.sub(r'`([^`]+)`', r'<font name="Courier">\1</font>', s)
    s = re.sub(r'\*(.+?)\*', r'<i>\1</i>', s)
    return s

def split_row(line):
    return [x.strip() for x in line.strip().strip('|').split('|')]

story=[]
lines=text.splitlines(); i=0
while i < len(lines):
    line=lines[i].rstrip()
    if not line.strip() or line.strip() == '---':
        story.append(Spacer(1,4)); i+=1; continue
    if line.startswith('```'):
        lang=line[3:].strip(); block=[]; i+=1
        while i<len(lines) and not lines[i].startswith('```'):
            block.append(lines[i]); i+=1
        i+=1
        if lang == 'mermaid':
            # Render the flow in a concise, readable sequence for the PDF.
            clean=[x.strip() for x in block if '-->' in x]
            label='  →  '.join(re.sub(r'.*?\[([^]]+)\].*',r'\1',x).replace('|','') for x in clean)
            story.append(Paragraph(inline(label), styles['Bodyx']))
        else:
            story.append(Paragraph(inline('<br/>'.join(block)), styles['Codex']))
        continue
    if line.startswith('|') and i+1<len(lines) and re.match(r'^\s*\|?\s*:?-{2,}', lines[i+1]):
        rows=[split_row(line)]; i+=2
        while i<len(lines) and lines[i].strip().startswith('|'):
            rows.append(split_row(lines[i])); i+=1
        data=[[Paragraph(inline(c), styles['Smallx']) for c in row] for row in rows]
        n=len(rows[0]); widths=[(7.1*inch)/n]*n
        tbl=Table(data, colWidths=widths, repeatRows=1, hAlign='LEFT')
        tbl.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),colors.HexColor('#183153')),('TEXTCOLOR',(0,0),(-1,0),colors.white),('GRID',(0,0),(-1,-1),0.35,colors.HexColor('#b8c4d1')),('VALIGN',(0,0),(-1,-1),'TOP'),('ROWBACKGROUNDS',(0,1),(-1,-1),[colors.white,colors.HexColor('#f4f7fa')]),('LEFTPADDING',(0,0),(-1,-1),5),('RIGHTPADDING',(0,0),(-1,-1),5),('TOPPADDING',(0,0),(-1,-1),5),('BOTTOMPADDING',(0,0),(-1,-1),5)]))
        story.extend([tbl,Spacer(1,8)]); continue
    if line.startswith('# '): story.append(Paragraph(inline(line[2:]), styles['DocTitle']))
    elif line.startswith('## '): story.append(Paragraph(inline(line[3:]), styles['H2x']))
    elif line.startswith('### '): story.append(Paragraph(inline(line[4:]), styles['H3x']))
    elif line.startswith('* '): story.append(Paragraph('• '+inline(line[2:]), styles['Bodyx']))
    elif re.match(r'^\d+\.\s',line): story.append(Paragraph(inline(line), styles['Bodyx']))
    else: story.append(Paragraph(inline(line), styles['Bodyx']))
    i+=1

def footer(canvas, doc):
    canvas.saveState(); canvas.setFont('Helvetica',8); canvas.setFillColor(colors.HexColor('#667085'))
    canvas.drawString(0.7*inch,0.45*inch,'Chapter 5: Recommendations')
    canvas.drawRightString(7.8*inch,0.45*inch,f'Page {doc.page}')
    canvas.restoreState()

doc=SimpleDocTemplate(str(out), pagesize=letter, rightMargin=.7*inch,leftMargin=.7*inch,topMargin=.65*inch,bottomMargin=.7*inch,title='Thesis Chapter 5: Recommendations',author='')
doc.build(story,onFirstPage=footer,onLaterPages=footer)
print(f'Created {out} ({out.stat().st_size} bytes)')
