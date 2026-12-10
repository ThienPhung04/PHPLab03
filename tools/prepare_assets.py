from pathlib import Path
import subprocess
import urllib.request
import re
from PIL import Image, ImageDraw, ImageFont

root = Path(__file__).resolve().parents[1]
samples = root / 'sample-images'
samples.mkdir(exist_ok=True)
font = ImageFont.truetype('C:/Windows/Fonts/arial.ttf', 24)
palettes = {
    'electronics': ('#e2e9e2', '#446450', 'Electronics'),
    'documents': ('#e8e4da', '#77694d', 'Documents'),
    'wallet': ('#eee2d5', '#8c6248', 'Wallet'),
    'clothing': ('#dee6e9', '#506c7b', 'Clothing'),
    'other': ('#e9e2e8', '#775e76', 'Other'),
}
for category, (bg, ink, label) in palettes.items():
    image = Image.new('RGB', (960, 640), bg)
    draw = ImageDraw.Draw(image)
    draw.ellipse((220, 475, 740, 535), fill='#d3d8d1')
    if category == 'electronics':
        draw.arc((330, 140, 630, 430), 180, 360, fill=ink, width=35)
        draw.rounded_rectangle((300, 285, 380, 430), radius=30, fill=ink)
        draw.rounded_rectangle((580, 285, 660, 430), radius=30, fill=ink)
    elif category == 'documents':
        draw.rounded_rectangle((275, 190, 685, 440), radius=25, fill='#fffdf7', outline=ink, width=8)
        draw.rounded_rectangle((310, 230, 425, 370), radius=10, fill=bg)
        draw.ellipse((340, 245, 395, 300), fill=ink)
        draw.ellipse((325, 305, 410, 360), fill=ink)
        for y in [250, 295, 340]: draw.line((460, y, 630, y), fill=ink, width=9)
    elif category == 'wallet':
        draw.rounded_rectangle((270, 190, 690, 450), radius=30, fill=ink)
        draw.rounded_rectangle((545, 280, 720, 365), radius=15, fill='#bb9872', outline='#fff1da', width=3)
        draw.ellipse((575, 305, 610, 340), fill=ink)
        draw.line((300, 220, 650, 220), fill='#d7b99a', width=5)
    elif category == 'clothing':
        draw.arc((420, 130, 540, 235), 180, 360, fill=ink, width=12)
        draw.rounded_rectangle((335, 180, 625, 475), radius=55, fill=ink)
        draw.rounded_rectangle((360, 325, 600, 440), radius=20, fill='#7993a0', outline='#cbd6dc', width=4)
        draw.line((375, 290, 585, 290), fill='#cbd6dc', width=6)
    else:
        draw.ellipse((320, 185, 510, 375), outline=ink, width=28)
        draw.line((480, 350, 650, 485), fill=ink, width=30)
        draw.line((595, 430, 555, 480), fill=ink, width=26)
    draw.text((36, 580), 'FoundIt demo / ' + label, fill=ink, font=font)
    image.save(samples / (category + '.png'))
image = Image.open(samples / 'electronics.png')
image.save(samples / 'valid.jpg', quality=88)
image.save(samples / 'valid.webp')
(samples / 'shell.jpg').write_bytes(b'<?php echo "This is a test fixture, not an image."; ?>')
(samples / 'big-photo.jpg').write_bytes((samples / 'valid.jpg').read_bytes() + b'\0' * (3 * 1024 * 1024))
mini_samples = root / 'MiniShop' / 'sample-images'
for name in ['valid.jpg', 'shell.jpg', 'big-photo.jpg']:
    (mini_samples / name).write_bytes((samples / name).read_bytes())

# Reproducible example hashes from PHP's password_hash, no raw password DB columns.
def password_hash(password):
    return subprocess.check_output(['C:/xampp/php/php.exe', '-r', 'echo password_hash($argv[1], PASSWORD_DEFAULT);', password]).decode()

mini_schema = root / 'MiniShop/database/schema.sql'
sql = mini_schema.read_text(encoding='utf-8')
hashes = re.findall(r'\$2y\$[^\s\']+', sql)
for old, password in zip(hashes, ['Admin@123', 'Student@123']):
    sql = sql.replace(old, password_hash(password))
mini_schema.write_text(sql, encoding='utf-8')

schema = root / 'FoundIt/database/schema.sql'
sql = schema.read_text(encoding='utf-8')
for username, password, name, role in [('admin', 'Admin@123', 'Quản trị viên', 'admin'),
                                      ('student', 'Student@123', 'Nguyễn Văn An', 'user'),
                                      ('student_b', 'StudentB@123', 'Trần Thị Bình', 'user')]:
    sql += ("\nINSERT INTO users (username, email, full_name, password_hash, role)\n"
            + f"SELECT '{username}', '{username}@foundit.local', '{name}', '{password_hash(password)}', '{role}'\n"
            + f"WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = '{username}');\n")
schema.write_text(sql, encoding='utf-8')

font_path = root / 'FoundIt/assets/Manrope.ttf'
try:
    urllib.request.urlretrieve('https://raw.githubusercontent.com/google/fonts/main/ofl/manrope/Manrope%5Bwght%5D.ttf', font_path)
    urllib.request.urlretrieve('https://raw.githubusercontent.com/google/fonts/main/ofl/manrope/OFL.txt', font_path.parent / 'FONT-LICENSE.txt')
except Exception as error:
    print('Font unavailable; UI uses Segoe UI fallback:', error)
print('Prepared sample images, seed hashes and local font.')
