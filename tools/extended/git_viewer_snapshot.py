#!/usr/bin/env python3
"""Produce a private, read-only snapshot for the Extended Git viewer (Linux)."""
import argparse
import fnmatch
import json
import os
from pathlib import Path
import selectors
import subprocess
import tempfile
import time


HIDDEN = ('_config.php', '.env*', '*.key', '*.pem', '*.p12', '*.pfx', '.netrc',
          '.npmrc', 'auth.json', 'credentials*', 'secrets*', 'private_data', '.ssh')
LIMIT = 2 * 1024 * 1024


class Unavailable(Exception):
    pass


def git(root, *args, limit=LIMIT, allowed=(0,)):
    command = ['git', '--no-pager', '--no-optional-locks', '--literal-pathspecs',
               '-c', 'core.hooksPath=/dev/null', '-c', 'core.fsmonitor=false',
               '-c', 'color.ui=false', '-c', 'core.untrackedCache=false', *args]
    env = dict(PATH=os.defpath, HOME='/nonexistent', LC_ALL='C', GIT_CONFIG_NOSYSTEM='1',
               GIT_CONFIG_GLOBAL='/dev/null', GIT_TERMINAL_PROMPT='0',
               GIT_NO_LAZY_FETCH='1', GIT_ALLOW_PROTOCOL='', GIT_NO_REPLACE_OBJECTS='1')
    try:
        proc = subprocess.Popen(command, cwd=root, env=env, stdin=subprocess.DEVNULL,
                                stdout=subprocess.PIPE, stderr=subprocess.DEVNULL)
    except FileNotFoundError:
        raise Unavailable('Git is unavailable')
    deadline = time.monotonic() + 8
    data = bytearray()
    with proc, selectors.DefaultSelector() as selector:
        selector.register(proc.stdout, selectors.EVENT_READ)
        try:
            while True:
                if not selector.select(max(0, deadline - time.monotonic())):
                    raise Unavailable('Git timed out')
                chunk = os.read(proc.stdout.fileno(), 65536)
                if not chunk:
                    break
                data.extend(chunk)
                if len(data) > limit:
                    raise Unavailable('Output exceeds the display limit')
            if proc.wait(timeout=max(0, deadline - time.monotonic())) not in allowed:
                raise Unavailable('Git command failed')
        except subprocess.TimeoutExpired:
            raise Unavailable('Git timed out')
        finally:
            if proc.poll() is None:
                proc.kill()
    return bytes(data)


def visible(path, hidden):
    parts = path.split('/')
    if any(p in ('', '.', '..', '.git') for p in parts):
        return False
    return not any(fnmatch.fnmatchcase(item.casefold(), rule.casefold())
                   for rule in hidden for item in (path, *parts))


def display(value):
    return ''.join(c if c.isprintable() else ascii(c)[1:-1] for c in value)


def snapshot(root, redact=(), diff=()):
    try:
        root = Path(root).resolve(strict=True)
        if not root.is_dir() or not (root / '.git').exists():
            raise Unavailable('Not a checkout root')
        if not os.access(root, os.R_OK | os.X_OK):
            raise PermissionError()
        if git(root, 'rev-parse', '--show-prefix') != b'\n':
            raise Unavailable('Not a checkout root')
        # A status scan may use local clean filters. Decline such checkouts.
        if git(root, 'config', '--get-regexp', r'^filter\..*\.(process|clean)$', allowed=(0, 1)):
            raise Unavailable('Checkout has custom clean filters')
        raw = git(root, 'status', '--porcelain=v2', '-z', '--branch', '--ahead-behind',
                  '--untracked-files=all', '--ignore-submodules=all', '--renames')
        records = iter(raw.rstrip(b'\0').split(b'\0'))
        headers, changes = {}, []
        total = hidden = previews = 0
        for line in records:
            if line.startswith(b'# '):
                key, value = line[2:].split(b' ', 1)
                headers[key] = value.decode('utf-8', 'replace')
                continue
            kind = line[:1]
            if kind not in (b'1', b'2', b'u', b'?'):
                raise Unavailable('Unsupported status record')
            fields = line.split(b' ', {b'1': 8, b'2': 9, b'u': 10, b'?': 1}[kind])
            state = '??' if kind == b'?' else fields[1].decode('ascii')
            names = [fields[-1]]
            if kind == b'2':
                names.insert(0, next(records))
            total += 1
            try:
                paths = [name.decode('utf-8') for name in names]
            except UnicodeDecodeError:
                hidden += 1
                continue
            if not all(visible(p, HIDDEN + tuple(redact)) for p in paths):
                hidden += 1
                continue
            if len(changes) >= 150:
                continue
            row = dict(state=state, path=' → '.join(map(display, paths)), patches=[])
            changes.append(row)
            if kind not in (b'1', b'2') or not all(
                    any(fnmatch.fnmatchcase(p, rule) for rule in diff) for p in paths):
                continue
            if previews >= 12:
                row['note'] = 'Preview limit reached'
                continue
            previews += 1
            for index, label in enumerate(('Staged', 'Working tree')):
                if state[index] == '.':
                    continue
                flags = ['--cached'] if index == 0 else []
                try:
                    patch = git(root, 'diff', *flags, '--no-ext-diff', '--no-textconv',
                                '--ignore-submodules=all', '--no-color', '--no-renames',
                                '--', *paths, limit=16384)
                    text = '\n'.join(display(x) for x in patch.decode('utf-8', 'replace').split('\n'))
                    row['patches'].append([label, text])
                except Unavailable as exc:
                    row['note'] = str(exc)
        branch = headers[b'branch.head']
        upstream = headers.get(b'branch.upstream')
        counts = headers.get(b'branch.ab')
        ahead, behind = (map(lambda s: abs(int(s)), counts.split()) if counts else (None, None))
        stamp = None
        if upstream and counts:
            date = git(root, 'log', '-1', '--format=%ct', '@{upstream}', '--').strip()
            stamp = int(date) if date else None
        return dict(branch=display(branch), commit=headers[b'branch.oid'],
                    upstream=display(upstream) if upstream else None, upstream_commit_time=stamp,
                    ahead=ahead, behind=behind, total=total, hidden=hidden, changes=changes)
    except PermissionError:
        return {'error': 'Permission denied'}
    except FileNotFoundError:
        return {'error': 'Checkout unavailable'}
    except Unavailable as exc:
        return {'error': str(exc)}
    except (KeyError, ValueError, StopIteration, OSError, RuntimeError):
        return {'error': 'Cannot read checkout status'}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--core', type=Path)
    parser.add_argument('--hub', type=Path)
    parser.add_argument('--redact', action='append', default=[], metavar='GLOB')
    parser.add_argument('--diff', action='append', default=[], metavar='GLOB')
    parser.add_argument('--output', required=True, type=Path)
    args = parser.parse_args()
    roots = {k: p for k, p in [('Core', args.core), ('Hub', args.hub)] if p}
    if not roots:
        parser.error('Specify --core or --hub')
    directory = args.output.parent.resolve(strict=True)
    if args.output.is_symlink() or any(directory.is_relative_to(p.resolve()) for p in roots.values()):
        parser.error('Use a private snapshot file outside the checkouts')
    data = {key: snapshot(root, args.redact, args.diff) for key, root in roots.items()}
    payload = json.dumps(dict(version=1, captured=int(time.time()), repos=data),
                         ensure_ascii=False).encode()
    if len(payload) > LIMIT:
        parser.error('Snapshot too large. Narrow the diff patterns.')
    with tempfile.NamedTemporaryFile(dir=directory, delete=False) as output:
        try:
            output.write(payload)
            output.flush()
            os.fsync(output.fileno())
            output.close()
            os.replace(output.name, args.output)
        finally:
            Path(output.name).unlink(missing_ok=True)
    return int(any('error' in repo for repo in data.values()))


if __name__ == '__main__':
    raise SystemExit(main())
