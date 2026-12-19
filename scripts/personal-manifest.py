"""Create an unsigned candidate or verify its exact archive and file inventory."""
import argparse
import hashlib
import json
import re
import stat
from pathlib import Path, PurePosixPath
from zipfile import ZipFile

PIN = '1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7'
VERSION = '1.0.0-rc.6.42'
parser = argparse.ArgumentParser()
parser.add_argument('directory', type=Path)
parser.add_argument('source')
parser.add_argument('--verify', action='store_true')
parser.add_argument('--historical-641', action='store_true')
args = parser.parse_args()
if args.historical_641:
    if not args.verify:
        parser.error("Historical packages are read-only")
    VERSION = '1.0.0-rc.6.41'
if not re.fullmatch('[0-9a-f]{40}', args.source):
    raise SystemExit('Full commit required')
base = args.directory / ('NEXVARY-ME-' + VERSION)
def path(ext):
    return Path(str(base) + ext)

def sha(data):
    return hashlib.sha256(data).hexdigest()

files = {}
seen = set()
with ZipFile(path('.zip')) as z:
    if sum(i.file_size for i in z.infolist()) > 512*1024*1024:
        raise SystemExit('Oversized archive')
    for info in z.infolist():
        name = info.filename
        p = PurePosixPath(name)
        if (not p.parts or name.rstrip('/') != str(p) or str(p) in seen or
                (p.parts[0] not in ('public_html','nexvary_me') and name != 'INSTALL.md')
                or '..' in p.parts or chr(92) in name or stat.S_ISLNK(info.external_attr>>16)
                or p.name == '.env' or p.suffix in {'.key','.pem','.sqlite','.log','.enc'}
                or name.startswith('nexvary_me/storage/app/private/') and not info.is_dir()):
            raise SystemExit('Unsafe package member')
        seen.add(str(p))
        if not info.is_dir():
            files[name] = sha(z.read(info))
    if not {'nexvary_me/artisan','nexvary_me/vendor/autoload.php','public_html/index.php','INSTALL.md'} <= files.keys():
        raise SystemExit('Incomplete runtime')
    if VERSION.encode() not in z.read('nexvary_me/app/Support/PersonalRelease.php'):
        raise SystemExit('Runtime version mismatch')

def encode(value):
    return (json.dumps(value,sort_keys=True,separators=(',',':'))+'\n').encode()

inventory = encode(files)
archive = sha(path('.zip').read_bytes())
metadata = {'from':['1.0.0-rc.6.4']} if args.historical_641 else {
    'from':['1.0.0-rc.6.41'],
    'notes':'Backup Manager, protected downloads, isolated recovery and signed update discovery. / إدارة النسخ الاحتياطي والتنزيل المحمي والاسترجاع المعزول والتحقق من التحديثات الموقعة.'
}
manifest = encode(dict(product='NEXVARY-ME',version=VERSION,source=args.source,
                       php='8.4.0',sha256=archive,files_sha256=sha(inventory),
                       signer_sha256=sha(bytes.fromhex(PIN)),**metadata))
outputs = {'.files.json':inventory,'.json':manifest,'.pub':PIN.encode(),
           '.zip.sha256':(archive+'  '+path('.zip').name+'\n').encode()}
for ext,data in outputs.items():
    if args.verify:
        if path(ext).read_bytes()!=data:
            raise SystemExit('Mismatch: '+ext)
    else:
        path(ext).write_bytes(data)
print('Manifest SHA-256',sha(manifest),'files',len(files))
