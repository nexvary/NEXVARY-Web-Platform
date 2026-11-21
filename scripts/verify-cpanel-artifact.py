"""Validate the actual release ZIP, including required design/runtime inputs."""
import hashlib
import json
import sys
import zipfile
from pathlib import Path

archive = Path(sys.argv[1])
with zipfile.ZipFile(archive) as bundle:
    assert bundle.testzip() is None, 'Corrupt ZIP entry'
    names = set(bundle.namelist())
    required = ['public_html/index.php', 'public_html/.htaccess',
                'public_html/assets/corporate/hero-approved-r4-1536.avif',
                'public_html/assets/corporate/seal-nav.webp',
                'nexvary_app/resources/views/public/layout.blade.php',
                'nexvary_app/routes/public-seo.php', 'nexvary_app/vendor/autoload.php']
    assert all(name in names for name in required), 'Missing runtime/design inputs'
    for name in names:
        parts = Path(name).parts
        assert not name.startswith('/') and '..' not in parts, name
        assert '.env' not in parts and '.git' not in parts and 'node_modules' not in parts, name
        assert not name.endswith(('.sqlite', '.sqlite-wal', '.sqlite-shm', '.log', '.zip')), name
        assert not name.startswith(('nexvary_app/evidence/', 'nexvary_app/artifacts/', 'nexvary_app/docs/')), name
    installed = json.loads(bundle.read('nexvary_app/vendor/composer/installed.json'))
    assert installed.get('dev') is False, 'Development vendor must not ship'
    manifest = json.loads(bundle.read('public_html/build/manifest.json'))
    for entry in manifest.values():
        for asset in [entry['file'], *entry.get('css', []), *entry.get('assets', [])]:
            assert 'public_html/build/' + asset in names, asset
    assert bundle.read('public_html/build/manifest.json') == bundle.read('nexvary_app/public/build/manifest.json')
    # CSS and approved building images must retain their reviewed source bytes.
    for path in [Path('resources/css/corporate.css'), *(path for path in Path('public/assets/corporate').rglob('*') if path.is_file())]:
        name = ('nexvary_app/' + str(path)) if path.parts[0] != 'public' else 'public_html/' + str(path.relative_to('public'))
        assert bundle.read(name) == path.read_bytes(), 'Design bytes differ: ' + name
    hashes = {name: hashlib.sha256(bundle.read(name)).hexdigest() for name in sorted(names) if not name.endswith('/')}
output = Path('artifacts/cpanel-manifest.json')
output.parent.mkdir(exist_ok=True)
output.write_text(json.dumps({'archive': archive.name, 'sha256': hashlib.sha256(archive.read_bytes()).hexdigest(), 'entries': hashes}, indent=2))
print(f'PASS: {len(hashes)} packaged files verified; approved design bytes preserved')
