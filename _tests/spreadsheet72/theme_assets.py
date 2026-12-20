"""Pure path mapping for the private #72 Admin Zone test listener.

No listener, user session or file reads. For GET requests only, after the
fixture host check. Do not expose the cache tree or accept arbitrary scripts.
"""
import re
from urllib.parse import parse_qs, urlsplit

SHEETS = frozenset(('global', 'adminzone', 'menu__dropdown', 'helper_panel', 'font_sizer'))


def theme_asset(target):
    """Return ('css', fixed FastCGI target), ('static', relative path), or None."""
    url = urlsplit(target)
    if url.scheme or url.netloc or url.fragment:
        return None
    cached = re.fullmatch(r'/themes/admin/templates_cached/EN/([a-z_]+)\.css', url.path)
    if cached:
        name = cached[1]
    elif url.path == '/data/sheet.php':
        sheets = parse_qs(url.query).get('sheet', [])
        name = sheets[0] if len(sheets) == 1 else None
    elif '..' not in url.path.split('/') and re.fullmatch(
        r'/themes/(default|admin)/(images|fonts)/[A-Za-z0-9_./-]+\.(png|jpg|gif|svg|webp|woff2?|ttf|ico)', url.path
    ):
        # Caller must also resolve symlinks under the fixture theme root.
        return 'static', url.path[1:]
    else:
        return None
    if name in SHEETS:
        return 'css', '/data/sheet.php?sheet=' + name + '&theme=admin&keep_theme=admin'
    return None
