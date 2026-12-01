#!/usr/bin/env python3
"""Verify a prepared Standalone candidate and sign its exact manifest with the existing pin."""
import argparse
import base64
import hashlib
import json
from pathlib import Path
import re
import stat
import subprocess
import tempfile
import zipfile


def verify_candidate(directory, commit, version):
    manifest = directory / 'mail-update-manifest.unsigned.json'
    if manifest.stat().st_size > 4 * 1024**2:
        raise ValueError('Manifest exceeds the signing limit')
    payload = manifest.read_bytes()
    release = json.loads(payload)
    if (release['commit'] != commit or release['version'] != version
            or release['product'] != 'nexvary-mail-center' or release['edition'] != 'mail-center'
            or release['format'] != 'nexvary-mail-update-v1' or release['package'] != 'NEXVARY-Mail-update.zip'):
        raise ValueError('Candidate differs from the approved source, version or edition')

    archive = directory / 'NEXVARY-Mail-update.zip'
    if archive.stat().st_size > 220 * 1024**2:
        raise ValueError('Package exceeds the update limit')
    with archive.open('rb') as stream:
        if hashlib.file_digest(stream, 'sha256').hexdigest() != release['package_sha256']:
            raise ValueError('Invalid package SHA-256')

    entries = release['entries']
    with zipfile.ZipFile(archive) as package:
        if (len(entries) > 20000 or len(package.infolist()) != len(entries)
                or set(package.namelist()) != set(entries)):
            raise ValueError('Package inventory differs from the manifest')
        if sum(item.file_size for item in package.infolist()) > 512 * 1024**2:
            raise ValueError('Unpacked package exceeds the update limit')
        for item in package.infolist():
            if (item.file_size > 50 * 1024**2 or item.is_dir() or stat.S_ISLNK(item.external_attr >> 16)
                    or not re.fullmatch(r'[A-Za-z0-9_@.-]+(?:/[A-Za-z0-9_@.-]+)*', item.filename)
                    or any(part.startswith('.') for part in item.filename.split('/'))):
                raise ValueError('Unsafe entry in package inventory')
            with package.open(item) as stream:
                if hashlib.file_digest(stream, 'sha256').hexdigest() != entries[item.filename]:
                    raise ValueError('Invalid file SHA-256 in package inventory')

    return payload


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('candidate', type=Path)
    parser.add_argument('--commit', required=True)
    parser.add_argument('--version', required=True)
    parser.add_argument('--signing-key', required=True, type=Path)
    parser.add_argument('--trusted-public-key', required=True, type=Path)
    args = parser.parse_args()
    payload = verify_candidate(args.candidate, args.commit, args.version)
    destination = args.candidate / 'mail-update-manifest.json'
    if destination.exists():
        raise FileExistsError('Remove the existing signed manifest before signing a new candidate')
    with tempfile.TemporaryDirectory(dir=args.candidate) as temporary:
        work = Path(temporary)
        signature = work / 'signature.bin'
        subprocess.run(['openssl', 'dgst', '-sha256', '-sign', str(args.signing_key), '-out', str(signature)],
                       input=payload, check=True)
        subprocess.run(['openssl', 'dgst', '-sha256', '-verify', str(args.trusted_public_key), '-signature', str(signature)],
                       input=payload, check=True)
        signed = work / destination.name
        signed.write_text(json.dumps({
            'manifest': base64.b64encode(payload).decode(),
            'signature': base64.b64encode(signature.read_bytes()).decode(),
        }, separators=(',', ':')) + '\n')
        signed.replace(destination)


if __name__ == '__main__':
    main()
