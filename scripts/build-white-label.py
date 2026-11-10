"""Build an independent, neutral cPanel package. Never modifies the company ZIP."""
import json
import re
import shutil
import sys
import tempfile
import zipfile
from pathlib import Path
from urllib.parse import urlsplit

origin = sys.argv[1] if len(sys.argv) == 2 else ''
p = urlsplit(origin)
assert p.scheme == 'https' and p.hostname and not p.username and not p.password and not p.query and not p.fragment and p.path in ('', '/'), 'Pass the new company HTTPS origin (no path/query/credentials)'
assert re.fullmatch(r'[A-Za-z0-9.-]+', p.hostname), 'Invalid hostname'
origin = origin.rstrip('/')
assert json.loads(Path('vendor/composer/installed.json').read_text()).get('dev') is False, 'Install Composer production dependencies first'
assert Path('public/build/manifest.json').is_file(), 'Run npm run build first'

with tempfile.TemporaryDirectory(prefix='white-label-') as temp:
    root = Path(temp)
    app = root / 'site_app'
    web = root / 'public_html'
    app.mkdir()
    for name in ['app', 'bootstrap', 'config', 'database', 'lang', 'resources', 'routes', 'vendor']:
        shutil.copytree(name, app / name, ignore=shutil.ignore_patterns('*.sqlite*', '*.log'))
    for name in ['artisan', 'composer.json', 'composer.lock']:
        shutil.copy2(name, app / name)
    for file in (app / 'bootstrap/cache').glob('*.php'):
        file.unlink()
    for path in ['storage/framework/sessions', 'storage/framework/views', 'storage/framework/cache/data', 'storage/logs', 'storage/app/private/branding', 'public']:
        (app / path).mkdir(parents=True, exist_ok=True)
    shutil.copytree('public/build', app / 'public/build')
    shutil.copytree('public/build', web / 'build')
    shutil.copytree('public/assets/admin', web / 'assets/admin')
    shutil.copytree('public/assets/white-label', web / 'assets/white-label')
    index = Path('public/index.php').read_text().replace("__DIR__.'/../vendor/autoload.php'", "__DIR__.'/../site_app/vendor/autoload.php'").replace("__DIR__.'/../bootstrap/app.php'", "__DIR__.'/../site_app/bootstrap/app.php'")
    (web / 'index.php').write_text(index)
    htaccess = Path('public/.htaccess').read_text()
    start = htaccess.index('    # Combine slash and origin normalization')
    end = htaccess.index('    # Preserve Authorization header')
    # A validated installation-specific host replaces company redirect rules.
    host = re.escape(p.hostname).replace('\\-', '-')
    host_port = f':{p.port}' if p.port else ''
    rules = f'''    # Canonical origin for this independent installation only.
    RewriteCond %{{HTTP_HOST}} ^www\\.{host}(?::[0-9]+)?$ [NC]
    RewriteRule ^ {origin}%{{REQUEST_URI}} [R=301,L,NE]
    RewriteCond %{{HTTP_HOST}} ^{host}(?::[0-9]+)?$ [NC]
    RewriteCond %{{HTTPS}} !=on
    RewriteRule ^ {origin}%{{REQUEST_URI}} [R=301,L,NE]

'''
    (web / '.htaccess').write_text(htaccess[:start] + rules + htaccess[end:])
    env = '\n'.join(['APP_NAME="Your Company"', 'APP_ENV=production', 'APP_KEY=', 'APP_DEBUG=false', f'APP_URL={origin}', 'WHITE_LABEL_ENABLED=true', f'WHITE_LABEL_ORIGIN={origin}', 'WHITE_LABEL_NAME="Your Company"', 'DB_CONNECTION=sqlite', 'DB_DATABASE=/REPLACE_WITH_CPANEL_HOME/site_app/database/database.sqlite', 'SESSION_DRIVER=file', 'SESSION_ENCRYPT=true', 'SESSION_SECURE_COOKIE=true', 'CACHE_STORE=file', 'QUEUE_CONNECTION=sync', 'NEXVARY_UPDATE_MANIFEST_URL=']) + '\n'
    (app / '.env.example').write_text(env)
    (root / 'INSTALL-WHITE-LABEL.txt').write_text('''Independent company template — installation
1. Back up any existing website. Extract in a NEW cPanel account/directory with public_html and site_app as siblings. Do not install over the company site.
2. In site_app copy .env.example to .env. Replace DB_DATABASE with your absolute account path. Do not reuse any company database, APP_KEY, session, user, SMTP or API credentials.
3. Create an empty database/database.sqlite. Grant only your PHP user write access to storage, bootstrap/cache and the database.
4. Using PHP 8.4 CLI in site_app run: php artisan key:generate; php artisan migrate --force.
5. Run: php artisan white-label:install owner@YOUR-DOMAIN. For manual recovery of an already migrated fresh database, use white-label:owner. You will be prompted privately for a new password (minimum 12 characters). Existing owners are never overwritten.
6. Run: php artisan optimize. Open /secure-access/login and then /secure-control/branding. Set the company identity, images and page content in each language. Review privacy and terms before allowing search indexing.
7. Configure this account's SMTP and test delivery. Contact requests are saved locally. No other company's settings or contacts are included.
8. The company update channel is disabled. A separate validated release channel and signed upgrade policy must be established before enabling automatic updates for this product. Keep database, .env and storage backups; retain the previous code package for rollback.
''')
    shutil.copy2('docs/WHITE-LABEL-OPERATIONS.md', root / 'OPERATIONS.md')
    files = [x for x in root.rglob('*') if x.is_file()]
    assert not any(x.name == '.env' or x.suffix in ('.sqlite', '.log') for x in files)
    assert 'nexvary.com' not in (web / '.htaccess').read_text()
    assert not (web / 'assets/corporate').exists()
    with zipfile.ZipFile('WhiteLabel-cPanel-Ready.zip', 'w', zipfile.ZIP_DEFLATED) as bundle:
        # ZIP must retain empty writable runtime directories on a fresh installation.
        # Otherwise view compilation fails before the first HTML page can render.
        for directory in sorted(x for x in root.rglob('*') if x.is_dir()):
            bundle.write(directory, directory.relative_to(root))
        for file in sorted(files):
            bundle.write(file, file.relative_to(root))
print('Built WhiteLabel-cPanel-Ready.zip; neutral public assets, isolated installer configuration, no runtime data')
