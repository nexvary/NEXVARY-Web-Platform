"""
Build the SiteOS production cPanel ZIP with the browser-based installation wizard.

Usage:
    python3 scripts/build-siteos-cpanel.py VERSION

Produces:
    SiteOS-cPanel-v{VERSION}.zip
    SiteOS-cPanel-v{VERSION}.zip.sha256

ZIP layout (extract into cPanel home — parent of public_html):
    site_app/           <- Laravel application + production vendor
    public_html/        <- Web entry-point + compiled assets + installer wizard
    INSTALL-SITEOS.md   <- Quick-start installation guide
    OPERATIONS.md       <- Operational reference
"""

import hashlib
import json
import re
import shutil
import sys
import tempfile
import zipfile
from pathlib import Path

# ─── Argument validation ──────────────────────────────────────────────────────

if len(sys.argv) != 2:
    raise SystemExit('Usage: build-siteos-cpanel.py VERSION')

version = sys.argv[1]
if not re.fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+(?:-[A-Za-z0-9.-]+)?', version):
    raise SystemExit('VERSION must be a semantic version, e.g. 0.3.0 or 1.0.0-rc1')

# ─── Pre-build assertions ─────────────────────────────────────────────────────

installed_json = Path('vendor/composer/installed.json')
assert installed_json.is_file(), 'vendor/ not found — run: composer install --no-dev --prefer-dist'
assert json.loads(installed_json.read_text()).get('dev') is False, \
    'Production vendor must not include dev packages — run: composer install --no-dev'

assert Path('public/build/manifest.json').is_file(), \
    'Compiled assets not found — run: npm ci && npm run build'

installer_entry = Path('installer/index.php')
assert installer_entry.is_file(), 'installer/index.php not found'

# ─── Build ────────────────────────────────────────────────────────────────────

output_name = f'SiteOS-cPanel-v{version}.zip'

with tempfile.TemporaryDirectory(prefix='siteos-build-') as tmp:
    root     = Path(tmp)
    app_dir  = root / 'site_app'
    web_dir  = root / 'public_html'

    # ── 1. Application (site_app) ─────────────────────────────────────────────
    app_dir.mkdir()

    # Core application directories
    for name in ['app', 'bootstrap', 'config', 'database', 'lang', 'resources', 'routes', 'vendor']:
        shutil.copytree(
            name, app_dir / name,
            ignore=shutil.ignore_patterns(
                '*.sqlite*', '*.sqlite-wal', '*.sqlite-shm',
                '*.log', '*.lock',
            ),
        )
    for name in ['artisan', 'composer.json', 'composer.lock']:
        shutil.copy2(name, app_dir / name)

    # Clear bootstrap cache (do not ship compiled routes/config)
    for f in (app_dir / 'bootstrap' / 'cache').glob('*.php'):
        f.unlink()

    # Include .env.example with SiteOS white-label defaults
    env_example = '\n'.join([
        'APP_NAME="Your Company"',
        'APP_ENV=production',
        'APP_KEY=',
        'APP_DEBUG=false',
        'APP_URL=https://REPLACE-WITH-YOUR-DOMAIN.com',
        'APP_LOCALE=en',
        'APP_FALLBACK_LOCALE=en',
        'LOG_CHANNEL=stack',
        'LOG_LEVEL=warning',
        'DB_CONNECTION=sqlite',
        'DB_DATABASE=/REPLACE_WITH_CPANEL_HOME/site_app/database/database.sqlite',
        'SESSION_DRIVER=database',
        'SESSION_LIFETIME=120',
        'SESSION_EXPIRE_ON_CLOSE=false',
        'SESSION_ENCRYPT=true',
        'SESSION_COOKIE=siteos_session',
        'SESSION_PATH=/',
        'SESSION_DOMAIN=',
        'SESSION_SECURE_COOKIE=true',
        'SESSION_HTTP_ONLY=true',
        'SESSION_SAME_SITE=lax',
        'SESSION_PARTITIONED_COOKIE=false',
        'CACHE_STORE=database',
        'QUEUE_CONNECTION=database',
        'NEXVARY_ADMIN_PREFIX=secure-control',
        'NEXVARY_AUTH_PREFIX=secure-access',
        'NEXVARY_CSP_REPORT_ONLY=false',
        'NEXVARY_SITE_TOOLS=true',
        'WHITE_LABEL_ENABLED=true',
        'WHITE_LABEL_NAME="Your Company"',
        'WHITE_LABEL_ORIGIN=https://REPLACE-WITH-YOUR-DOMAIN.com',
        'WHITE_LABEL_COUNTRY_PROXIES=',
        'WHITE_LABEL_RELEASE_PUBLIC_KEY=',
        'WHITE_LABEL_LICENSE_PUBLIC_KEY=',
        'WHITE_LABEL_SITEOS_MANIFEST_URL=',
        'WHITE_LABEL_PUBLIC_ROOT=',
    ]) + '\n'
    (app_dir / '.env.example').write_text(env_example)

    # Ensure runtime directories exist (cPanel extraction may strip them)
    for path in [
        'storage/framework/sessions',
        'storage/framework/views',
        'storage/framework/cache/data',
        'storage/logs',
        'storage/app',
        'storage/app/private',
        'public',
        'bootstrap/cache',
    ]:
        (app_dir / path).mkdir(parents=True, exist_ok=True)

    # Include compiled build output under site_app/public/build (Laravel asset helper)
    shutil.copytree('public/build', app_dir / 'public' / 'build')

    # ── 2. Web root (public_html) ─────────────────────────────────────────────
    web_dir.mkdir()

    # Compiled assets
    shutil.copytree('public/build',          web_dir / 'build')
    shutil.copytree('public/assets/admin',   web_dir / 'assets' / 'admin')
    shutil.copytree('public/assets/white-label', web_dir / 'assets' / 'white-label')

    # Static root files
    for static in ['favicon.ico', 'apple-touch-icon.png', 'site.webmanifest']:
        src = Path('public') / static
        if src.is_file():
            shutil.copy2(src, web_dir / static)

    # Patch index.php to point at site_app instead of local vendor/bootstrap
    index_text = Path('public/index.php').read_text()
    index_text = index_text.replace(
        "__DIR__.'/../vendor/autoload.php'",
        "__DIR__.'/../site_app/vendor/autoload.php'",
    ).replace(
        "__DIR__.'/../bootstrap/app.php'",
        "__DIR__.'/../site_app/bootstrap/app.php'",
    )
    (web_dir / 'index.php').write_text(index_text)

    # Patch .htaccess: replace company-specific redirects with generic installation rules
    htaccess_src = Path('public/.htaccess').read_text()
    start_marker = '    # Combine slash and origin normalization'
    end_marker   = '    # Preserve Authorization header'
    if start_marker in htaccess_src and end_marker in htaccess_src:
        start = htaccess_src.index(start_marker)
        end   = htaccess_src.index(end_marker)
        generic_rules = '''\
    # Independent installation origin — customise this after setup.
    # The web installer will configure canonical HTTPS redirects.
    RewriteCond %{HTTPS} !=on
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L,NE]

'''
        htaccess_text = htaccess_src[:start] + generic_rules + htaccess_src[end:]
    else:
        htaccess_text = htaccess_src
    (web_dir / '.htaccess').write_text(htaccess_text)

    # ── 3. Web installer ──────────────────────────────────────────────────────
    installer_dest = web_dir / 'installer'
    shutil.copytree('installer', installer_dest)

    # ── 4. Installation guide ─────────────────────────────────────────────────
    install_guide = f'''\
# SiteOS cPanel Installation Guide — v{version}

## Quick Start (5 steps, no SSH required)

### Step 1 — Download
Download `{output_name}` from your Nexvary customer account.

### Step 2 — Upload to cPanel
1. Log in to cPanel → **File Manager**.
2. Navigate to your **home directory** (the folder that *contains* `public_html`, not inside it).
3. Click **Upload** and upload `{output_name}`.
4. Once uploaded, right-click the ZIP and choose **Extract**.
   The extraction should create `site_app/` and add files to `public_html/` as siblings.

### Step 3 — Run the Installer
Open a browser and navigate to:

    https://yourdomain.com/installer/

The browser-based wizard will guide you through:
- System requirements check
- Database configuration (SQLite or MySQL)
- Site name and domain setup
- License file upload (optional — can be done later)
- Automated installation (migrations, secrets, owner account)

### Step 4 — Configure Scheduled Tasks
In cPanel → **Cron Jobs**, add this job (run once per minute):

    * * * * * /usr/local/bin/php /home/YOUR_USERNAME/site_app/artisan schedule:run >> /home/YOUR_USERNAME/scheduler.log 2>&1

Replace `/home/YOUR_USERNAME` with your actual cPanel home path.

### Step 5 — Sign In
After the wizard completes, sign in at:

    https://yourdomain.com/secure-access/login

---

## Security Notes

- **Keep `site_app/` outside `public_html`**: the ZIP is designed for this layout.
- **Never upload the ZIP inside `public_html`**: that would expose your source code.
- **Enable HTTPS before launch**: the installer warns if HTTPS is not active.
- **The installer locks itself** after completion — `site_app/storage/app/.siteos-installed`.
- **Back up before any update**: see `OPERATIONS.md` for upgrade procedures.

## Support

- Documentation: https://nexvary.com/siteos/docs
- Support: https://nexvary.com/support

SiteOS v{version} · Nexvary · https://nexvary.com
'''
    (root / 'INSTALL-SITEOS.md').write_text(install_guide)
    shutil.copy2('docs/WHITE-LABEL-OPERATIONS.md', root / 'OPERATIONS.md')

    # ── 5. Safety assertions before packaging ─────────────────────────────────
    all_files = list(root.rglob('*'))
    file_names = [f.name for f in all_files if f.is_file()]

    # Must not ship: .env, any *.sqlite, .log files, dev packages
    assert '.env' not in file_names, 'Must not ship .env file'
    assert not any(n.endswith('.sqlite') for n in file_names), 'Must not ship SQLite database'
    assert not any(n.endswith('.log') for n in file_names), 'Must not ship log files'

    # Must have installer
    assert (web_dir / 'installer' / 'index.php').is_file(), 'Installer missing from public_html/installer/'

    # Must have vendor autoload
    assert (app_dir / 'vendor' / 'autoload.php').is_file(), 'Missing vendor/autoload.php'

    # Must not have nexvary.com hardcoded in public .htaccess
    htaccess_final = (web_dir / '.htaccess').read_text()
    assert 'nexvary.com' not in htaccess_final, 'Company domain must not be in distributed .htaccess'

    # Must not ship corporate-only assets
    assert not (web_dir / 'assets' / 'corporate').exists(), 'Corporate assets must not be shipped'

    # ── 6. Build ZIP ──────────────────────────────────────────────────────────
    with zipfile.ZipFile(output_name, 'w', zipfile.ZIP_DEFLATED, compresslevel=6) as zf:
        # Directories first (preserves empty runtime dirs on extraction)
        for d in sorted(x for x in root.rglob('*') if x.is_dir()):
            zf.write(d, d.relative_to(root))
        for f in sorted(x for x in root.rglob('*') if x.is_file()):
            zf.write(f, f.relative_to(root))

# ─── SHA-256 checksum ─────────────────────────────────────────────────────────

sha256 = hashlib.sha256(Path(output_name).read_bytes()).hexdigest()
checksum_file = f'{output_name}.sha256'
Path(checksum_file).write_text(f'{sha256}  {output_name}\n')

size_mb = Path(output_name).stat().st_size / 1024 / 1024
print(f'Built: {output_name}  ({size_mb:.1f} MB)')
print(f'SHA-256: {sha256}')
print(f'Checksum file: {checksum_file}')
print()
print('Customer instructions:')
print('  1. Upload ZIP to cPanel home directory (parent of public_html)')
print('  2. Extract it in cPanel File Manager')
print('  3. Open https://yourdomain.com/installer/')
