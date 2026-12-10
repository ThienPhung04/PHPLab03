"""Render each final report page and build contact sheets for visual QA."""
from pathlib import Path
import subprocess
from pypdf import PdfReader
from PIL import Image, ImageOps, ImageDraw

root = Path(__file__).resolve().parents[1]
pdf = root / 'submission/ThienPhung_PHP-Lab03_Report.pdf'
out = root / 'tmp/pdfs'
out.mkdir(parents=True, exist_ok=True)
reader = PdfReader(pdf)
texts = [p.extract_text() for p in reader.pages]
assert all(len(t.strip()) > 25 for t in texts)
for phrase in ['T16', 'Problem Solving', 'C6.', 'Thiên Phụng']:
    assert phrase in '\n'.join(texts), phrase
subprocess.run(['pdftoppm', '-scale-to', '1000', '-png', str(pdf), str(out / 'page')], check=True)
pages = sorted(out.glob('page-*.png'))
for start in range(0, len(pages), 12):
    selected = pages[start:start+12]
    sheet = Image.new('RGB', (4*320, 3*475), '#b9c0c3')
    draw = ImageDraw.Draw(sheet)
    for i, path in enumerate(selected):
        im = Image.open(path).convert('RGB')
        im.thumbnail((306, 445))
        x, y = (i % 4)*320 + 7, (i // 4)*475 + 23
        sheet.paste(im, (x, y))
        draw.text((x, y-18), path.stem, fill='black')
    sheet.save(out / f'contact-{start//12+1}.jpg')
print(f'PDF verified: {len(reader.pages)} pages; rendered {len(pages)} pages')
