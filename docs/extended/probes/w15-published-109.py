"""Prepare the alpha.109 private FPM drivers. Never install fixtures on a public site."""
from pathlib import Path
import sys

source = Path(__file__).resolve().parent
out = Path(sys.argv[1])
for group, name in [('display31','display'), ('synd31','syndication'),
                    ('articles31','free-article'), ('mail31','better-mail')]:
    dest = out / group
    dest.mkdir(mode=0o700)
    code = (source / (name+'-installed.py')).read_text()
    fixture = (source / (name+'-installed.php')).read_text()
    # Keep the signed release digest check. Drop only the old candidate overlay.
    start = code.index("    candidate=work/'policy/tars'") if name=='free-article' else code.index("    if name=='", code.index("src=work/'signed'"))
    end = code.index("    dest=d/", start)
    assert "src=candidate" in code[start:end]
    code = code[:start] + code[end:]
    code = code.replace('3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303',
                        '3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f')
    if name=='better-mail':
        code = code.replace("('cloudinary','better_mail')", "('better_mail',)")
        fixture = ''.join(line.replace("'cloudinary',", '') for line in fixture.splitlines(True)
                          if 'cdn_transfer/cloudinary' not in line and 'Hook_cdn_transfer_cloudinary' not in line)
    assert '3324479b' in code and 'rows[name]' in code and 'cloudinary' not in code+fixture
    compile(code, name, 'exec')
    (dest/'run.py').write_text(code)
    (dest/'fixture.php').write_text(fixture)
