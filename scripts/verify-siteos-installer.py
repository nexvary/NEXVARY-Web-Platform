"""
Verify a SiteOS cPanel ZIP for required structure and security invariants.
Usage: python3 scripts/verify-siteos-installer.py SiteOS-cPanel-v*.zip
"""
import sys
import zipfile
from pathlib import PurePosixPath

if len(sys.argv) != 2:
    raise SystemExit('Usage: verify-siteos-installer.py <zip-file>')

zip_path = sys.argv[1]
failures = []

with zipfile.ZipFile(zip_path) as zf:
    names = set(zf.namelist())

    def require(path, label):
        if path not in names and (path + '/') not in names:
            failures.append(f'MISSING: {label} ({path})')

    def forbid(path, label):
        if path in names:
            failures.append(f'FORBIDDEN: {label} ({path})')

    # Required structure
    require('site_app/vendor/autoload.php', 'production vendor')
    require('site_app/artisan', 'artisan')
    require('site_app/.env.example', '.env example')
    require('public_html/index.php', 'web entry point')
    require('public_html/installer/index.php', 'web installer')
    require('public_html/installer/.htaccess', 'installer .htaccess')
    require('INSTALL-SITEOS.md', 'installation guide')
    require('OPERATIONS.md', 'operations guide')

    # Forbidden files (security)
    forbid('site_app/.env', 'live .env must not be shipped')
    forbid('public_html/.env', 'live .env must not be in web root')

    # Inspect each entry for security invariants
    for name in names:
        p = PurePosixPath(name)

        # No path traversal
        if '..' in p.parts:
            failures.append(f'PATH TRAVERSAL: {name}')

        # No absolute paths
        if name.startswith('/'):
            failures.append(f'ABSOLUTE PATH: {name}')

        # No symlinks
        info = zf.getinfo(name)
        if (info.external_attr >> 16) & 0o170000 == 0o120000:
            failures.append(f'SYMLINK: {name}')

        # SQLite databases must not be in web root
        if name.startswith('public_html/') and name.endswith('.sqlite'):
            failures.append(f'SQLITE IN WEB ROOT: {name}')

        # .env must not appear anywhere
        if p.name == '.env':
            failures.append(f'LIVE .ENV: {name}')

        # No log files
        if name.endswith('.log') and p.name != '.gitkeep':
            failures.append(f'LOG FILE: {name}')

        # Site-specific files that must not be in public ZIP
        if name.startswith('public_html/assets/corporate/'):
            failures.append(f'CORPORATE ASSET IN ZIP: {name}')

    # Verify .htaccess does not contain hardcoded company domain
    htaccess_name = 'public_html/.htaccess'
    if htaccess_name in names:
        htaccess_text = zf.read(htaccess_name).decode('utf-8', errors='replace')
        if 'nexvary.com' in htaccess_text:
            failures.append('FAIL: nexvary.com hardcoded in public_html/.htaccess')

    # Verify installer is locked from non-index access
    htaccess_inst = 'public_html/installer/.htaccess'
    if htaccess_inst in names:
        inst_htaccess = zf.read(htaccess_inst).decode('utf-8', errors='replace')
        if 'index.php' not in inst_htaccess:
            failures.append('FAIL: installer/.htaccess does not restrict access to index.php')
    else:
        failures.append('MISSING: installer/.htaccess')

# Report
if failures:
    print('ZIP verification FAILED:')
    for f in failures:
        print('  ✗', f)
    sys.exit(1)
else:
    with zipfile.ZipFile(zip_path) as zf:
        count = len([n for n in zf.namelist() if not n.endswith('/')])
    print(f'ZIP verification PASSED — {count} files')
