"""Create a portable source archive, excluding local secrets and generated data."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
target = ROOT / 'submission' / 'PHPLab03_Source.zip'
with ZipFile(target, 'w', ZIP_DEFLATED) as archive:
    for path in sorted(ROOT.rglob('*')):
        if not path.is_file():
            continue
        rel = path.relative_to(ROOT)
        if any(part in {'.git', '.playwright-cli', '__pycache__', 'tmp'} for part in rel.parts):
            continue
        if path.name == 'config.php' or path.suffix == '.log':
            continue
        if rel.parts[0] == 'submission' and path.suffix != '.pdf':
            continue
        if 'uploads' in rel.parts and path.name not in {'.gitkeep', '.htaccess'}:
            continue
        archive.write(path, Path('PHPLab03') / rel)
with ZipFile(target) as archive:
    assert archive.testzip() is None
    names = archive.namelist()
    assert not any(n.endswith('/config.php') for n in names)
    for required in ['setup.cmd', 'tools/setup.php', 'MiniShop/database/schema.sql',
                     'FoundIt/database/schema.sql', 'sample-images/electronics.png', 'docs/REPORT.md']:
        assert 'PHPLab03/' + required in names, required
print(f'{target}: {len(names)} files, {target.stat().st_size:,} bytes; verified')
