"""Build an unsigned, code-only independent update; publisher signing is deliberately external."""
import hashlib
import json
import re
import sys
import zipfile
from pathlib import Path

if len(sys.argv) != 4:
    raise SystemExit('Usage: build-white-label-update.py CLEAN_INSTALL_ZIP VERSION COMMIT')
archive, version, commit = sys.argv[1:]
if not re.fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+(?:-[A-Za-z0-9.-]+)?', version) or not re.fullmatch(r'[a-f0-9]{40}', commit):
    raise SystemExit('Valid semantic version and full commit SHA required')
with zipfile.ZipFile(archive) as source:
    migration_files = sorted(n for n in source.namelist() if n.startswith('site_app/database/migrations/') and n.endswith('.php'))
    if not migration_files:
        raise SystemExit('Clean installation archive with migrations required')
    digest = hashlib.sha256()
    for name in migration_files:
        digest.update((Path(name).name+'\0'+hashlib.sha256(source.read(name)).hexdigest()+'\n').encode())
    payload = {}
    pattern = re.compile(r'^(site_app/(app|bootstrap|config|lang|resources|routes|vendor)/[A-Za-z0-9_./-]+|site_app/(artisan|composer.json|composer.lock)|site_app/public/build/[A-Za-z0-9_./-]+|public_html/(assets/(admin|white-label)/|build/)[A-Za-z0-9_./-]+)$')
    for name in sorted(source.namelist()):
        if not name.endswith('/') and pattern.fullmatch(name) and not name.startswith('site_app/bootstrap/cache/'):
            payload[name] = source.read(name)
    if 'site_app/vendor/autoload.php' not in payload:
        raise SystemExit('Complete production dependencies required')
    manifest = {'format': 'corporate-white-label-v1', 'project': 'corporate-white-label', 'version': version, 'commit': commit, 'migrations': False,
                'entries': {name: hashlib.sha256(data).hexdigest() for name, data in payload.items()}}
    with zipfile.ZipFile('WhiteLabel-Code-Update.zip', 'w', zipfile.ZIP_DEFLATED) as output:
        output.writestr('PLATFORM-UPDATE.json', json.dumps(manifest, separators=(',', ':')))
        for name, data in payload.items():
            output.writestr(name, data)
release = {'format': 'corporate-white-label-v1', 'project': 'corporate-white-label', 'available_version': version, 'commit': commit,
           'sha256': hashlib.sha256(Path('WhiteLabel-Code-Update.zip').read_bytes()).hexdigest(), 'migration_fingerprint': digest.hexdigest()}
Path('WhiteLabel-Code-Update.unsigned.json').write_text(json.dumps(release, indent=2)+'\n')
print('Built unsigned independent code update. A trusted offline publisher must sign the exact descriptor bytes before installation.')
