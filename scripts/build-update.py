#!/usr/bin/env python3
"""Derive a protected v2 update from the tested, split-root cPanel artifact."""
import argparse
import hashlib
import json
import re
import zipfile

parser = argparse.ArgumentParser()
parser.add_argument('cpanel_zip')
parser.add_argument('output_zip')
parser.add_argument('--version', required=True)
parser.add_argument('--commit', required=True)
args = parser.parse_args()
assert re.fullmatch(r'\d+\.\d+\.\d+', args.version), 'Invalid release version'
assert re.fullmatch(r'[0-9a-f]{40}', args.commit), 'Invalid commit'
allowed = re.compile(r'(nexvary_app/(app|bootstrap|config|lang|resources|routes|vendor)/[A-Za-z0-9_./-]+|nexvary_app/(artisan|composer.json|composer.lock)|nexvary_app/public/build/[A-Za-z0-9_./-]+|public_html/(assets/|build/)[A-Za-z0-9_./-]+|public_html/(favicon.ico|apple-touch-icon.png|site.webmanifest|\.htaccess))')
entries = {}
with zipfile.ZipFile(args.cpanel_zip) as source, zipfile.ZipFile(args.output_zip, 'w', zipfile.ZIP_DEFLATED, compresslevel=6) as output:
    for item in source.infolist():
        name = item.filename
        if item.is_dir() or not allowed.fullmatch(name) or name.startswith('nexvary_app/bootstrap/cache/'):
            continue
        assert '..' not in name.split('/') and '.' not in name.split('/') and name not in entries, 'Unsafe path'
        assert ((item.external_attr >> 16) & 0o170000) != 0o120000, 'Symlink payload'
        data = source.read(item)
        entries[name] = hashlib.sha256(data).hexdigest()
        output.writestr(name, data)
    # Legacy v2 installers allow app/ code, but never database/ payloads.
    # Ship only this additive module's migrations as protected application resources.
    migrations = [item for item in source.infolist() if item.filename.startswith('nexvary_app/database/migrations/2026_11_1') and item.filename.endswith('.php')]
    assert len(migrations) == 6, 'Incomplete corporate module migration resources'
    for item in migrations:
        name = 'nexvary_app/app/Support/SiteToolsMigrations/' + item.filename.rsplit('/', 1)[1]
        data = source.read(item)
        entries[name] = hashlib.sha256(data).hexdigest()
        output.writestr(name, data)
    assert 'nexvary_app/vendor/autoload.php' in entries, 'Missing complete vendor'
    assert 'nexvary_app/public/build/manifest.json' in entries, 'Missing app Vite manifest'
    assert 'public_html/build/manifest.json' in entries, 'Missing public Vite manifest'
    output.writestr('NEXVARY-UPDATE.json', json.dumps(dict(
        format='nexvary-cpanel-v2', project='nexvary/NEXVARY-Web-Platform',
        version=args.version, commit=args.commit, migrations=False, entries=entries,
    ), separators=(',', ':')))
print(json.dumps({'files': len(entries), 'sha256': hashlib.sha256(open(args.output_zip, 'rb').read()).hexdigest()}))
