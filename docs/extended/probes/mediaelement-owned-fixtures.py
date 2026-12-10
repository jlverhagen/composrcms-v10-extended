#!/usr/bin/env python3
"""Write synthetic audit media into a NEW owned directory. Does not install an addon."""
import argparse, base64, hashlib, json, os, pathlib, pwd
ASSETS = {'blue.webm': {'base64': 'GkXfo59ChoEBQveBAULygQRC84EIQoKEd2VibUKHgQJChYECGFOAZwEAAAAAAAHcEU2bdLpNu4tTq4QVSalmU6yBoU27i1OrhBZUrmtTrIHGTbuMU6uEElTDZ1OsggETTbuMU6uEHFO7a1OsggHG7AEAAAAAAABZAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAVSalmoCrXsYMPQkBNgIRMYXZmV0GETGF2ZkSJiEB/QAAAAAAAFlSua8iuAQAAAAAAAD/XgQFzxYgAAAAAAAAAAZyBACK1nIN1bmSIgQCGhVZfVlA4g4EBI+ODhA7msoDgkLCBILqBIJqBAlWwhFW5gQESVMNn0HNzzWPAi2PFiAAAAAAAAAABZ8iYRaOHRU5DT0RFUkSHi0xhdmMgbGlidnB4Z8ihRaOIRFVSQVRJT05Eh5MwMDowMDowMC41MDAwMDAwMDAAH0O2ddnngQCjvYEAAIDQAgCdASogACAAAEcIhYWIhYSIAgICdaoD+AIIIQg9AP7/TRL//FhX8WFfxYV/8WFf/PzO7cX85gCjlYEA+gCxAQAFEKwAGAAYWC/0AAhwABxTu2uRu4+zgQC3iveBAfGCAWjwgQM=', 'sha256': '86a63318c3e0fab9fdc0e3ac539eb24be7809ae44bc4e87a1022686a2d3438d8', 'bytes': 524}, 'poster.png': {'base64': 'iVBORw0KGgoAAAANSUhEUgAAACAAAAAgCAIAAAD8GO2jAAAAJklEQVR4nO3NsQkAAAjAsP7/tF7hIASyp5pjAoFAIBAIBAKB4EmwOkv8Lm7+zY4AAAAASUVORK5CYII=', 'sha256': '4f53aad3f14de29b6627045fd1da8db81ddb354fdeab573f675a77e350bc7c96', 'bytes': 95}, 'silence.mp3': {'base64': 'SUQzBAAAAAAACgAAAAAAAAAAAAD/4zjAAAAAAAAAAAAASW5mbwAAAA8AAAAGAAAEOABVVVVVVVVVVVVVVVVVVVVVd3d3d3d3d3d3d3d3d3d3d3eZmZmZmZmZmZmZmZmZmZmZu7u7u7u7u7u7u7u7u7u7u7vd3d3d3d3d3d3d3d3d3d3d3f////////////////////8AAAAATGF2ZiBsYW1lAAAAAAAAAAAAAAAAJANwAAAAAAAABDi9KNPSAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAD/4yjEAAAAA0gAAAAATEFNRVVVVUxBTUUzLjEwMFVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVX/4yjEfAAAA0gAAAAAVVVVVVVVVUxBTUUzLjEwMFVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVX/4yjEfAAAA0gAAAAAVVVVVVVVVUxBTUUzLjEwMFVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVX/4yjEfAAAA0gAAAAAVVVVVVVVVUxBTUUzLjEwMFVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVX/4yjEfAAAA0gAAAAAVVVVVVVVVUxBTUUzLjEwMFVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVX/4yjEfAAAA0gAAAAAVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVU=', 'sha256': '6d5ed7922bf6d42f0874aeecddfa28ed1d24b4a0516f0a3bcb5aeb92d900c4ce', 'bytes': 1100}}

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--destination', type=pathlib.Path, required=True)
    parser.add_argument('--owner', help='Owner for a root-created fixture directory, e.g. composr')
    parser.add_argument('--inspect', action='store_true', help='Validate embedded assets without writing files')
    args = parser.parse_args()
    for name, item in ASSETS.items():
        raw = base64.b64decode(item['base64'], validate=True)
        assert len(raw) == item['bytes'] and hashlib.sha256(raw).hexdigest() == item['sha256'], name
    if args.inspect:
        print(json.dumps({n: {k:v for k,v in item.items() if k != 'base64'} for n,item in ASSETS.items()}, indent=2))
        return
    target = args.destination
    if target.name != 'w15_mediaelement_1209':
        parser.error('Destination must be a dedicated directory named w15_mediaelement_1209')
    owner = pwd.getpwnam(args.owner) if args.owner else None
    target.mkdir(mode=0o755)  # No exist_ok: never overwrite existing files or retained fixtures.
    if owner:
        os.chown(target, owner.pw_uid, owner.pw_gid)
    for name, item in ASSETS.items():
        output = target / name
        with output.open('xb') as handle:
            handle.write(base64.b64decode(item['base64']))
        output.chmod(0o644)
        if owner:
            os.chown(output, owner.pw_uid, owner.pw_gid)
    print(json.dumps({'directory': str(target), 'files': list(ASSETS)}, indent=2))

if __name__ == '__main__':
    main()
