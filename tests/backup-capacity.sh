#!/usr/bin/env bash
set -euo pipefail
umask 077
[[ "${GITHUB_ACTIONS:-}" == true && "${RUNNER_ENVIRONMENT:-}" == github-hosted ]]
root=$(mktemp -d "$RUNNER_TEMP/backup-capacity.XXXXXXXX")
mkdir "$root/disk"
trap 'if mountpoint -q "$root/disk"; then sudo umount "$root/disk"; fi' EXIT
for mode in bytes inodes quota; do
  image="$root/$mode.img"
  truncate -s 64M "$image"
  mkfs.ext4 -q -F -O quota -m 0 -N 1024 "$image"
  sudo mount -o loop,nodev,nosuid,noexec,usrquota "$image" "$root/disk"
  mountpoint -q "$root/disk"
  sudo mkdir "$root/disk/test"
  sudo chown "$(id -u):$(id -g)" "$root/disk/test"
  path="$root/disk/test"
  php -d zend.assertions=1 tests/backup-capacity.php "$path" seed
  if [[ "$mode" == quota ]]; then
    sudo setquota -u "$(id -u)" 0 4096 0 0 "$root/disk"
  fi
  python3 - "$path" "$mode" <<'PY'
import errno, os, pathlib, sys
root, mode = pathlib.Path(sys.argv[1]), sys.argv[2]
assert os.path.ismount(root.parent) and os.statvfs(root).f_blocks * os.statvfs(root).f_frsize <= 64*1024**2
try:
    if mode == 'inodes':
        for i in range(2048):
            (root / f'fill-{i}').touch(exist_ok=False)
    else:
        with (root/'fill').open('xb', buffering=0) as out:
            for _ in range(18000):
                out.write(bytes(4096))
            os.fsync(out.fileno())
except OSError as error:
    assert error.errno == (errno.EDQUOT if mode == 'quota' else errno.ENOSPC), error
    stats = os.statvfs(root)
    assert mode != 'inodes' or stats.f_favail == 0
    print(mode, error, stats.f_bavail, stats.f_favail)
else:
    raise AssertionError('Capacity limit not reached')
PY
  php -d zend.assertions=1 tests/backup-capacity.php "$path" blocked
  if [[ "$mode" == quota ]]; then sudo setquota -u "$(id -u)" 0 0 0 0 "$root/disk"; fi
  python3 - "$path" <<'PY'
import pathlib,sys
for entry in pathlib.Path(sys.argv[1]).glob('fill*'):
    if entry.name == 'fill' or (entry.name.startswith('fill-') and entry.name[5:].isdigit()):
        entry.unlink()
PY
  php -d zend.assertions=1 tests/backup-capacity.php "$path" recover
  sudo umount "$root/disk"
done
