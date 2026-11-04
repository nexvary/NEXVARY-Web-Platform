"""Create an allowlisted cPanel update overlay, never a fresh installer."""
from pathlib import Path
import subprocess,hashlib,json,zipfile
root=Path(__file__).resolve().parent.parent
base='031f7c952b8da2aeb7f60c027ddcb7082634fb22'
files=subprocess.check_output(['git','diff','--name-only',base,'HEAD'],cwd=root,text=True).splitlines()
entries={}
for name in files:
    path=root/name
    if not path.is_file():continue
    if name.startswith(('app/','resources/','routes/','config/','lang/')):
        entries['nexvary_app/'+name]=path
    elif name=='public/.htaccess':entries['public_html/.htaccess']=path
# Composer dependencies are prepared in CI without dev packages. Package the
# complete production vendor tree so cPanel does not need Composer/network access.
assert (root/'vendor/autoload.php').is_file(), 'Prepare production Composer vendor before packaging'
installed=json.loads((root/'vendor/composer/installed.json').read_text())
assert installed.get('dev') is False, 'Refuse to package development Composer dependencies'
for name in ['composer.json', 'composer.lock']:
    entries['nexvary_app/'+name]=root/name
for path in (root/'vendor').rglob('*'):
    if path.is_file():entries['nexvary_app/'+path.relative_to(root).as_posix()]=path
# Vite output must exist and is shared between Laravel's manifest lookup and web root.
assert (root/'public/build/manifest.json').is_file(), 'Run npm run build first'
for path in (root/'public/build').rglob('*'):
    if path.is_file():
        suffix=path.relative_to(root/'public').as_posix()
        entries['public_html/'+suffix]=path
        entries['nexvary_app/public/'+suffix]=path
manifest={'base':base,'head':subprocess.check_output(['git','rev-parse','HEAD'],cwd=root,text=True).strip(),
          'entries':{key:hashlib.sha256(p.read_bytes()).hexdigest() for key,p in entries.items()}}
notes='''NEXVARY cPanel update overlay — NOT A FRESH INSTALL
Do not deploy until reviewed and explicitly authorized.
1. Back up affected files and cached routes/config outside public_html.
2. Verify production still matches the audited design branch; compare affected files.
3. Extract in account HOME, where nexvary_app and public_html are siblings.
4. Preserve .env, APP_KEY, database, uploads, public/index.php and existing build assets. Back up the old vendor outside the web root and replace it with the included production-only vendor; do not mix vendor versions. PHP 8.4+ is required by the existing Symfony runtime.
5. From nexvary_app run php artisan optimize:clear then php artisan view:cache and php artisan route:cache.
6. Check all four origins, English/Arabic, sitemap, robots, contact and login. Run scripts/audit-public-site.py against production.
7. Verify .htaccess 301 on www HTTPS, static assets and query strings before approving completion.
Rollback: restore only affected files/caches from backup. Keep current DB/env/uploads.
No migrations, seeders, setup endpoint or credentials are included. Updated Composer runtime dependencies are included; no online installation on cPanel is needed.
Apache rules must be tested on staging with the same cPanel/LiteSpeed configuration before production.
'''
out=root/'artifacts/NEXVARY-cPanel-Audit-Overlay.zip';out.parent.mkdir(exist_ok=True)
with zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as z:
    for key,path in entries.items():
        info=zipfile.ZipInfo(key);info.external_attr=0o100644<<16;info.compress_type=zipfile.ZIP_DEFLATED;z.writestr(info,path.read_bytes())
    z.writestr('AUDIT-OVERLAY-MANIFEST.json',json.dumps(manifest,indent=2))
    z.writestr('DEPLOY-AUDIT-OVERLAY.txt',notes)
print(out)
