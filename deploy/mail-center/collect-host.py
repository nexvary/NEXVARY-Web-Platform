#!/usr/bin/env python3
"""Collect a read-only host status snapshot for Standalone Settings."""
import argparse
from datetime import datetime, timezone
import json
from pathlib import Path
import shutil
import subprocess
import tempfile
import time


def cpu():
    fields = list(map(int, Path('/proc/stat').read_text().splitlines()[0].split()[1:9]))
    return sum(fields), fields[3] + fields[4]


def unit(name):
    try:
        result = subprocess.run(['systemctl', 'is-active', name], capture_output=True, text=True, timeout=5)
        state = result.stdout.strip()
        return state if state in {'active', 'inactive', 'failed'} else None
    except (OSError, subprocess.TimeoutExpired):
        return None


def expiration(path):
    try:
        result = subprocess.run(['openssl', 'x509', '-in', path, '-noout', '-enddate', '-dateopt', 'iso_8601'],
                                check=True, capture_output=True, text=True, timeout=5)
        date = result.stdout.strip().removeprefix('notAfter=').replace('Z', '+00:00')
        return datetime.fromisoformat(date).astimezone(timezone.utc).isoformat()
    except (OSError, ValueError, subprocess.SubprocessError):
        return None


parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('root', type=Path)
parser.add_argument('--certificate', required=True)
parser.add_argument('--scheduler-unit', default='nexvary-mail-standalone-scheduler.timer')
parser.add_argument('--renewal-unit', default='certbot.timer')
args = parser.parse_args()

total, idle = cpu()
time.sleep(1)
next_total, next_idle = cpu()
memory = {}
for line in Path('/proc/meminfo').read_text().splitlines():
    name, value = line.split(':', 1)
    memory[name] = int(value.split()[0])
space = shutil.disk_usage(args.root)
status = {
    'captured_at': int(time.time()),
    'cpu_percent': round(100 * (1 - (next_idle - idle) / (next_total - total)), 1),
    'ram_percent': round(100 * (1 - memory['MemAvailable'] / memory['MemTotal']), 1),
    'disk_percent': round(100 * space.used / space.total, 1),
    'uptime_seconds': int(float(Path('/proc/uptime').read_text().split()[0])),
    'nginx': unit('nginx.service'),
    'scheduler': unit(args.scheduler_unit),
    'renewal': unit(args.renewal_unit),
    'ssl_expires': expiration(args.certificate),
}
destination = args.root / 'metrics'
with tempfile.NamedTemporaryFile(mode='w', dir=destination, delete=False) as handle:
    temporary = Path(handle.name)
    json.dump({key: value for key, value in status.items() if value is not None}, handle)
    temporary.chmod(0o644)
temporary.replace(destination / 'host.json')
