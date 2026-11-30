#!/bin/sh
# One-time provisioning of an empty deployment root, outside the public document root.
set -eu
test "$#" -eq 2
root="$1"
environment_file="$2"
case "$root" in /*) ;; *) exit 1 ;; esac
test -d "$root"
test -z "$(ls -A "$root")"
umask 027

chown 12001:12000 "$root"
chmod 0750 "$root"
install -d -o 12001 -g 12000 -m 0750 "$root/control" "$root/releases"
install -d -o 12001 -g 12000 -m 0700 "$root/backups"
install -d -o 12001 -g 12000 -m 0770 "$root/requests"
install -d -o 0 -g 12000 -m 0750 "$root/shared" "$root/metrics"
for directory in data storage storage/app storage/app/private storage/app/public storage/framework storage/framework/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs; do
  install -d -o 12001 -g 12000 -m 2770 "$root/shared/$directory"
done
install -o 0 -g 12000 -m 0640 "$environment_file" "$root/shared/.env"
install -o 12001 -g 12000 -m 0660 /dev/null "$root/shared/data/mail.sqlite"
install -o 12001 -g 12000 -m 0640 /dev/null "$root/control/runtime.lock"
install -o 12001 -g 12000 -m 0600 /dev/null "$root/control/worker.lock"
