#!/usr/bin/env python3
"""Build a standalone release from a clean checkout with built assets and production vendor."""
import argparse
import base64
import hashlib
import json
from pathlib import Path
import re
import subprocess
import tempfile
import zipfile

ALLOWED = re.compile(
    r'(?:artisan|composer\.(?:json|lock)|public/index\.php|'
    r'(?:app|bootstrap|config|lang|resources|routes|vendor|database/migrations|public/(?:build|assets))/'
    r'(?:[A-Za-z0-9_@-][A-Za-z0-9_@.-]*/)*[A-Za-z0-9_@-][A-Za-z0-9_@.-]*)'
)
REQUIRED = {'artisan', 'bootstrap/app.php', 'vendor/autoload.php', 'public/index.php', 'public/build/manifest.json'}
MIGRATIONS = ('database/migrations/', 'app/MailCenter/Database/Migrations/')
VERSION = re.compile(r'[0-9]{1,6}\.[0-9]{1,6}\.[0-9]{1,6}')

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('output', type=Path)
parser.add_argument('--version', required=True)
parser.add_argument('--minimum-version', required=True)
parser.add_argument('--php-minimum', default='8.4.1')
parser.add_argument('--php-before', default='8.5.0')
parser.add_argument('--from-schema')
parser.add_argument('--additive-migrations', action='store_true')
parser.add_argument('--notes', required=True, type=Path)
signing = parser.add_mutually_exclusive_group(required=True)
signing.add_argument('--signing-key', type=Path)
signing.add_argument('--prepare-signing', action='store_true')
args = parser.parse_args()
if any(not VERSION.fullmatch(v) for v in (args.version, args.minimum_version, args.php_minimum, args.php_before)):
    parser.error('Versions must use major.minor.patch')
if args.additive_migrations and not args.from_schema:
    parser.error('Additive migrations require the predecessor schema fingerprint')
if args.from_schema and not re.fullmatch(r'[0-9a-f]{64}', args.from_schema):
    parser.error('Invalid predecessor schema fingerprint')

root = Path(subprocess.check_output(['git', 'rev-parse', '--show-toplevel'], text=True).strip())
subprocess.run(['git', 'diff', '--quiet', 'HEAD', '--'], cwd=root, check=True)
commit = subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=root, text=True).strip()
tracked = subprocess.check_output(['git', 'ls-files', '-z'], cwd=root).decode().split('\0')
paths = set(tracked)
for tree in ('vendor', 'public/build'):
    paths.update(str(path.relative_to(root)) for path in (root / tree).rglob('*') if not path.is_dir())
paths = sorted(name for name in paths if ALLOWED.fullmatch(name) and not name.startswith('bootstrap/cache/'))
if not REQUIRED.issubset(paths):
    parser.error('Install production Composer dependencies and build Vite assets first')
vendor = json.loads((root / 'vendor/composer/installed.json').read_text())
if vendor.get('dev') is not False:
    parser.error('Use composer install --no-dev in the release build')

notes = args.notes.read_text()
if len(notes.encode()) > 8000:
    parser.error('Release notes exceed 8000 bytes')
args.output.mkdir(parents=True, exist_ok=True)
with tempfile.TemporaryDirectory(dir=args.output) as temporary:
    work = Path(temporary)
    package = work / 'NEXVARY-Mail-update.zip'
    entries = {}
    bytes_total = 0
    with zipfile.ZipFile(package, 'w', zipfile.ZIP_DEFLATED, compresslevel=6) as archive:
        for name in paths:
            file = root / name
            if not file.is_file() or file.resolve() != file:
                raise ValueError(f'Invalid build path: {name}')
            size = file.stat().st_size
            bytes_total += size
            if size > 50 * 1024**2 or bytes_total > 512 * 1024**2 or len(entries) >= 20000:
                raise ValueError('Release exceeds extraction limits')
            data = file.read_bytes()
            entries[name] = hashlib.sha256(data).hexdigest()
            archive.writestr(name, data)
    schema = hashlib.sha256(''.join(
        f'{name} {digest}\n' for name, digest in entries.items()
        if name.startswith(MIGRATIONS) and name.endswith('.php')
    ).encode()).hexdigest()
    from_schema = args.from_schema or schema
    if not args.additive_migrations and from_schema != schema:
        parser.error('Changed schema requires explicit additive migration approval')
    with package.open('rb') as stream:
        package_sha = hashlib.file_digest(stream, 'sha256').hexdigest()
    payload = json.dumps(dict(
        format='nexvary-mail-update-v1', product='nexvary-mail-center', edition='mail-center',
        package=package.name, version=args.version, minimum_version=args.minimum_version, commit=commit,
        package_sha256=package_sha, php_minimum=args.php_minimum, php_before=args.php_before,
        schema=schema, from_schema=from_schema, migrations='additive' if args.additive_migrations else 'none',
        notes=notes, entries=entries,
    ), ensure_ascii=False, separators=(',', ':')).encode()
    if args.prepare_signing:
        manifest = work / 'mail-update-manifest.unsigned.json'
        manifest.write_bytes(payload)
    else:
        signature = subprocess.run(
            ['openssl', 'dgst', '-sha256', '-sign', str(args.signing_key)],
            input=payload, check=True, capture_output=True,
        ).stdout
        manifest = work / 'mail-update-manifest.json'
        manifest.write_text(json.dumps({
            'manifest': base64.b64encode(payload).decode(), 'signature': base64.b64encode(signature).decode(),
        }, separators=(',', ':')) + '\n')
    package.replace(args.output / package.name)
    manifest.replace(args.output / manifest.name)
    print(json.dumps({'version': args.version, 'commit': commit, 'schema': schema, 'sha256': package_sha}))
