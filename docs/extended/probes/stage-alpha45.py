"""Stage (never install) the stock alpha.45 to alpha.46 transition outside the web root."""
import argparse
import hashlib
from pathlib import Path

EXPECTED = {
    'sources/addons2.php': 'cc837f6f89f8c183eaaae6d1ca130baa2f4a8afede584ed095100098926508bb',
    'sources/upgrade.php': '876b45f435d067141b88d10d57657ead40d7bf87a22b519b427534bc49ccbcd8',
    'sources/addon_install_policy.php': '724be3698a964d5ff67c92ff1364dab32e9c8a1c4f8bd54bba76d562ecce5072',
    'sources_custom/extended_version.php': 'd12915199e0993af3dd0d6e7e042c6c972cde022984a4d2d0511f31a1ddc3f05',
}


def stage(site, output):
    site = site.resolve(strict=True)
    if site == output.resolve() or site in output.resolve().parents:
        raise ValueError('Choose a new private directory outside the site')
    data = {}
    for name, expected in EXPECTED.items():
        path = site / name
        if path.resolve(strict=True) != path or not path.is_file():
            raise ValueError('Unexpected site path ' + name)
        raw = path.read_bytes()
        if hashlib.sha256(raw).hexdigest() != expected:
            raise ValueError('Not stock alpha.45, review separately: ' + name)
        data[name] = raw

    addons = data['sources/addons2.php']
    for indent in (12, 8):
        prefix = b' ' * indent
        old = b'\n' + prefix + b'require_once $version;'
        if addons.count(old) != 1:
            raise ValueError('Unexpected version loader')
        addons = addons.replace(old, b'\n' + prefix +
            b"if (!function_exists('extended_distribution_id') && !function_exists('extended_distribution_version')) {" +
            b'\n' + prefix + b'    require_once $version;\n' + prefix + b'}')

    upgrade = data['sources/upgrade.php']
    allow = b'in_array($matches[1], ExtendedAddonPolicy::CORE_VERSIONS, true)'
    if upgrade.count(allow) != 1:
        raise ValueError('Unexpected upgrade check')
    upgrade = upgrade.replace(allow, b'(' + allow +
        b" || ($current === '2026.12.1-alpha.45' && $matches[1] === '2027.01.1-alpha.46'))")
    output.mkdir(mode=0o700)
    for name, content in [('addons2.php', addons), ('upgrade.php', upgrade)]:
        with (output / name).open('xb') as f:
            f.write(content)
        print(hashlib.sha256(content).hexdigest(), name)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('site', type=Path)
    parser.add_argument('output', type=Path)
    args = parser.parse_args()
    stage(args.site, args.output)
