"""Independent OpenSSL check against the permanent pin recorded in AGENTS.md."""
import argparse
import hashlib
import json
from pathlib import Path
import subprocess
import tempfile

PIN = bytes.fromhex('1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7')
parser = argparse.ArgumentParser()
parser.add_argument('directory', type=Path)
parser.add_argument('version', choices=['1.0.0-rc.5', '1.0.0-rc.6.1', '1.0.0-rc.6.2', '1.0.0-rc.6.3', '1.0.0-rc.6.4', '1.0.0-rc.6.41', '1.0.0-rc.6.42'])
parser.add_argument('manifest_sha256', help='Reviewed SHA-256 obtained independently')
args = parser.parse_args()
base = args.directory / ('NEXVARY-ME-' + args.version)
manifest = Path(str(base) + '.json').read_bytes()
if hashlib.sha256(manifest).hexdigest() != args.manifest_sha256:
    raise SystemExit('Unexpected manifest digest')
signature = Path(str(base) + '.sig')
if not signature.is_file():
    raise SystemExit('Missing detached signature')
with tempfile.TemporaryDirectory() as name:
    folder = Path(name)
    # RFC 8410 Ed25519 SubjectPublicKeyInfo
    (folder / 'key.der').write_bytes(bytes.fromhex('302a300506032b6570032100') + PIN)
    (folder / 'signature').write_bytes(bytes.fromhex(signature.read_text().strip()))
    for payload, expected in [(manifest, True), (manifest + b' ', False)]:
        (folder / 'manifest').write_bytes(payload)
        result = subprocess.run(['openssl', 'pkeyutl', '-verify', '-rawin', '-pubin',
                                 '-inkey', 'key.der', '-keyform', 'DER', '-in', 'manifest',
                                 '-sigfile', 'signature'], cwd=folder, capture_output=True)
        if (result.returncode == 0) != expected:
            raise SystemExit('Invalid signature or tamper check')
data = json.loads(manifest)
if (data['version'] != args.version or data['product'] != 'NEXVARY-ME'
        or data['signer_sha256'] != hashlib.sha256(PIN).hexdigest()):
    raise SystemExit('Release identity mismatch')
for suffix, field in [('.zip', 'sha256'), ('.files.json', 'files_sha256')]:
    with Path(str(base) + suffix).open('rb') as stream:
        if hashlib.file_digest(stream, 'sha256').hexdigest() != data[field]:
            raise SystemExit('Integrity failure: ' + suffix)
print('Verified publisher, manifest, tamper rejection, inventory and archive for', args.version)
