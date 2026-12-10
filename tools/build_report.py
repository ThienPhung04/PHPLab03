"""Render the editable report Markdown and its real evidence into a PDF.

Requirements: Python, reportlab, Pillow. Run from any working directory.
"""
from pathlib import Path
import html
import os
import re
import textwrap

from PIL import Image as PILImage
from reportlab.lib import colors
from reportlab.lib.enums import TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import (
    Image, PageBreak, Paragraph, Preformatted, SimpleDocTemplate,
    Spacer, Table, TableStyle, KeepTogether,
)

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / 'docs' / 'REPORT.md'
OUTPUT = ROOT / 'submission' / 'ThienPhung_PHP-Lab03_Report.pdf'
FONT_DIR = Path(os.environ.get('WINDIR', 'C:/Windows')) / 'Fonts'
for name, filename in [('Body', 'arial.ttf'), ('BodyBold', 'arialbd.ttf'),
                       ('BodyItalic', 'ariali.ttf'), ('Mono', 'consola.ttf')]:
    pdfmetrics.registerFont(TTFont(name, str(FONT_DIR / filename)))
pdfmetrics.registerFontFamily('Body', normal='Body', bold='BodyBold',
                              italic='BodyItalic', boldItalic='BodyBold')

styles = getSampleStyleSheet()
styles.add(ParagraphStyle('TextVN', fontName='Body', fontSize=9.5,
                         leading=13.5, spaceAfter=5, splitLongWords=True))
styles.add(ParagraphStyle('TitleVN', fontName='BodyBold', fontSize=23,
                         leading=29, spaceBefore=12, spaceAfter=18,
                         textColor=colors.HexColor('#225d51'), keepWithNext=True))
styles.add(ParagraphStyle('H1VN', fontName='BodyBold', fontSize=16,
                         leading=22, spaceBefore=16, spaceAfter=10,
                         textColor=colors.HexColor('#225d51'), keepWithNext=True))
styles.add(ParagraphStyle('H2VN', fontName='BodyBold', fontSize=13,
                         leading=18, spaceBefore=8, spaceAfter=6,
                         keepWithNext=True))
styles.add(ParagraphStyle('H3VN', fontName='BodyBold', fontSize=11,
                         leading=16, spaceBefore=11, spaceAfter=7,
                         keepWithNext=True))
styles.add(ParagraphStyle('CellVN', fontName='Body', fontSize=8.3,
                         leading=12, splitLongWords=True))
styles.add(ParagraphStyle('CaptionVN', fontName='BodyItalic', fontSize=9,
                         leading=13, textColor=colors.HexColor('#526072'),
                         spaceBefore=7, spaceAfter=12))
styles.add(ParagraphStyle('CodeVN', fontName='Mono', fontSize=7.7,
                         leading=9, leftIndent=9, rightIndent=9,
                         borderPadding=8, spaceBefore=4, spaceAfter=8,
                         backColor=colors.HexColor('#F1F3F5')))
styles.add(ParagraphStyle('BulletVN', parent=styles['TextVN'], leftIndent=12,
                         firstLineIndent=-9))

WIDTH = A4[0] - 84
story = []


def inline(text):
    escaped = html.escape(text)
    escaped = re.sub(r'`([^`]+)`', r'<font name="Mono">\1</font>', escaped)
    escaped = re.sub(r'\*\*([^*]+)\*\*', r'<b>\1</b>', escaped)
    return escaped


def expanded_text(path):
    text = path.read_text(encoding='utf-8-sig')
    def include(match):
        target = (path.parent / match.group(2)).resolve()
        if match.group(1) == 'INCLUDE-MD':
            return expanded_text(target)
        return '\n```text\n' + target.read_text(encoding='utf-8-sig') + '\n```\n'
    return re.sub(r'\[(INCLUDE-MD|INCLUDE):([^\]]+)\]', include, text)


def code_block(lines):
    wrapped = []
    for line in lines:
        wrapped.extend(textwrap.wrap(line, width=99, replace_whitespace=False,
                                     drop_whitespace=False) or [''])
    story.append(KeepTogether([Preformatted('\n'.join(wrapped), styles['CodeVN'])]))


def table_block(lines):
    rows = [[cell.strip() for cell in line.strip().strip('|').split('|')]
            for line in lines if not re.fullmatch(r'[\s|:\-]+', line)]
    count = len(rows[0])
    if any(len(row) != count for row in rows):
        raise ValueError('Inconsistent Markdown table: ' + str(rows))
    weights = [min(30, max(10, max(len(row[i]) for row in rows)))
               for i in range(count)]
    if count == 2:
        weights = [0.34, 0.66]
    elif count == 3:
        weights = [0.32, 0.34, 0.34]
        if rows[0][0] == 'Giai đoạn':
            weights = [0.12, 0.53, 0.35]
    widths = [WIDTH * weight / sum(weights) for weight in weights]
    data = []
    for n, row in enumerate(rows):
        data.append([Paragraph(('<b>' if n == 0 else '') + inline(cell)
                               + ('</b>' if n == 0 else ''), styles['CellVN'])
                     for cell in row])
    table = Table(data, colWidths=widths, repeatRows=1, hAlign='LEFT')
    table.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#E4F0EC')),
        ('ROWBACKGROUNDS', (0, 1), (-1, -1), [colors.white, colors.HexColor('#F8F9FA')]),
        ('GRID', (0, 0), (-1, -1), 0.4, colors.HexColor('#D7DEE5')),
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('LEFTPADDING', (0, 0), (-1, -1), 7),
        ('RIGHTPADDING', (0, 0), (-1, -1), 7),
        ('TOPPADDING', (0, 0), (-1, -1), 5),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 5),
    ]))
    story.extend([table, Spacer(1, 11)])


lines = expanded_text(SOURCE).splitlines()
i = 0
first_title = True
while i < len(lines):
    line = lines[i].strip()
    if not line:
        i += 1
        continue
    if line == '[PAGEBREAK]':
        story.append(PageBreak())
    elif line.startswith('```'):
        block = []
        i += 1
        while i < len(lines) and not lines[i].strip().startswith('```'):
            block.append(lines[i])
            i += 1
        code_block(block)
    elif line.startswith('|'):
        block = []
        while i < len(lines) and lines[i].strip().startswith('|'):
            block.append(lines[i])
            i += 1
        table_block(block)
        continue
    elif line.startswith('!['):
        match = re.fullmatch(r'!\[([^\]]*)\]\(([^)]+)\)', line)
        if not match:
            raise ValueError('Invalid image line: ' + line)
        image_path = SOURCE.parent / match.group(2)
        with PILImage.open(image_path) as im:
            width, height = im.size
        scale = min(WIDTH / width, 570 / height)
        story.append(Image(str(image_path), width=width * scale, height=height * scale))
        story.append(Paragraph(inline(match.group(1)), styles['CaptionVN']))
    elif line.startswith('#'):
        level = len(line) - len(line.lstrip('#'))
        heading = line.lstrip('#').strip()
        if first_title:
            style = 'TitleVN'
            first_title = False
        else:
            style = {1: 'H1VN', 2: 'H2VN'}.get(level, 'H3VN')
        story.append(Paragraph(inline(heading), styles[style]))
    elif line.startswith('- '):
        story.append(Paragraph('• ' + inline(line[2:]), styles['BulletVN']))
    else:
        story.append(Paragraph(inline(line), styles['TextVN']))
    i += 1


def footer(canvas, doc):
    canvas.saveState()
    canvas.setStrokeColor(colors.HexColor('#D7DEE5'))
    canvas.line(42, 38, A4[0] - 42, 38)
    canvas.setFont('Body', 8)
    canvas.setFillColor(colors.HexColor('#526072'))
    canvas.drawString(42, 24, 'PHP-Lab03 | MiniShop & FoundIt')
    canvas.drawRightString(A4[0] - 42, 24, f'Trang {doc.page}')
    canvas.restoreState()


OUTPUT.parent.mkdir(exist_ok=True)
doc = SimpleDocTemplate(str(OUTPUT), pagesize=A4, rightMargin=42, leftMargin=42,
                        topMargin=38, bottomMargin=52,
                        title='PHP-Lab03 - MiniShop & FoundIt',
                        author='Thiên Phụng',
                        allowSplitting=True)
doc.build(story, onFirstPage=footer, onLaterPages=footer)
print(OUTPUT)
