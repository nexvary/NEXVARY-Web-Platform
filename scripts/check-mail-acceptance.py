#!/usr/bin/env python3
"""Validate the Mail Center matrix against its engineering reference."""

import argparse
from collections import Counter
from functools import lru_cache
from pathlib import Path
import re
import sys
from urllib.parse import unquote, urlsplit


ROOT = Path(__file__).resolve().parents[1]
MATRIX = ROOT / "docs/mail-center/ACCEPTANCE-MATRIX.md"
MISSION = MATRIX.with_name("ENGINEERING-MISSION.md")
ID = re.compile(r"MC-(\d{2})-(\d{2})")
LINK = re.compile(r"\[[^\]]+\]\(([^)]+)\)")
STATUSES = ("VERIFIED", "IN PROGRESS", "NOT STARTED", "BLOCKED", "IMPLEMENTED", "FAILED")


@lru_cache
def lines(path):
    return path.read_text(encoding="utf-8").splitlines()


def expected_rows():
    section = None
    numbers = Counter()
    for lineno, line in enumerate(lines(MISSION), 1):
        heading = re.fullmatch(r"# (\d{2})\. .+", line)
        if heading:
            section = heading[1]
            continue
        if not section or not line.strip() or line.startswith(("#", "---")):
            continue
        requirement = re.sub(r"^(?:- |\d+\. )", "", line.strip())
        if requirement.endswith((":", "：")):
            continue
        numbers[section] += 1
        yield f"MC-{section}-{numbers[section]:02}", (
            requirement.replace("|", r"\|") + f" [§](ENGINEERING-MISSION.md#L{lineno})"
        )


def check_link(target):
    try:
        uri = urlsplit(target)
        if uri.scheme or uri.netloc:
            if uri.scheme != "https" or not uri.hostname or uri.username or uri.password:
                return "invalid external evidence URL"
            return None  # Syntax only. Remote access and evidence require separate verification.
        path = (MATRIX.parent / unquote(uri.path)).resolve() if uri.path else MATRIX
        if not path.is_relative_to(ROOT) or not path.exists():
            return "missing or out-of-repository target"
        if uri.fragment:
            if not path.is_file():
                return "fragment points to a directory"
            anchor = unquote(uri.fragment)
            match = re.fullmatch(r"L([1-9]\d*)(?:-L([1-9]\d*))?", anchor)
            if match:
                start = int(match[1])
                end = int(match[2] or match[1])
                if not 1 <= start <= end <= len(lines(path)):
                    return "line anchor outside the file"
            else:
                headings = (
                    re.sub(r"[^\w -]", "", m[1].lower()).replace(" ", "-")
                    for line in lines(path)
                    if (m := re.match(r"^#{1,6}\s+(.+?)\s*#*\s*$", line))
                )
                if anchor not in headings:
                    return "heading anchor not found"
    except (OSError, UnicodeError, ValueError):
        return "unreadable evidence target"
    return None


def check_matrix(text):
    expected = dict(expected_rows())
    errors = []
    seen = set()
    overall = Counter()
    functional = Counter()
    for line_number, line in enumerate(text.splitlines(), 1):
        if not re.match(r"^\|\s*MC-", line):
            continue
        columns = [value.strip() for value in re.split(r"(?<!\\)\|", line.strip("|"))]
        if len(columns) != 8 or not (match := ID.fullmatch(columns[0])):
            errors.append(f"line {line_number}: malformed criterion")
            continue
        key, requirement, priority, status, source, tests, proof, _ = columns
        if key in seen:
            errors.append(f"{key}: duplicate criterion")
        seen.add(key)
        if expected.get(key) != requirement:
            errors.append(f"{key}: requirement or source line differs from the mission")
        if priority != "Required" or status not in STATUSES:
            errors.append(f"{key}: unsupported priority or status")
        if status in ("VERIFIED", "IN PROGRESS", "BLOCKED", "FAILED") and proof in ("", "—"):
            errors.append(f"{key}: missing verification evidence, failure, or blocker")
        if status == "IMPLEMENTED" and source in ("", "—"):
            errors.append(f"{key}: implemented requirement needs a source reference")
        if status == "VERIFIED" and source in ("", "—") and tests in ("", "—") and match[1] != "39":
            errors.append(f"{key}: verified requirement needs a source or test reference")
        for column in columns[1:]:
            for target in LINK.findall(column):
                if error := check_link(target):
                    errors.append(f"{key}: {target}: {error}")
        overall[status] += 1
        if 7 <= int(match[1]) <= 24:
            functional[status] += 1
    for key in sorted(expected.keys() - seen):
        errors.append(f"{key}: missing criterion")
    if len(expected) != 913 or sum(overall.values()) != 913:
        errors.append("the mission and the matrix must each contain 913 criteria")
    return errors, overall, functional


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--write-rates", action="store_true", help="refresh the published rate rows")
    args = parser.parse_args()
    text = MATRIX.read_text(encoding="utf-8")
    errors, overall, functional = check_matrix(text)
    if not errors:
        for label, counts in (("Functional product", functional), ("Overall", overall)):
            count = counts["VERIFIED"]
            total = sum(counts.values())
            expected = f"| {label} | {count} | {total} | {100 * count / total:.2f}% |"
            pattern = r"^\| " + label + r" \|.*$"
            matches = re.findall(pattern, text, re.M)
            if len(matches) != 1 or (not args.write_rates and matches[0] != expected):
                errors.append(f"{label}: expected one rate row reading {expected}")
            elif args.write_rates:
                text = re.sub(pattern, expected, text, flags=re.M)
    if errors:
        print("\n".join(errors), file=sys.stderr)
        return 1
    if args.write_rates:
        MATRIX.write_text(text, encoding="utf-8")
    print("913 criteria verified against their source lines. Evidence links and acceptance rates are consistent.")
    print(", ".join(f"{status}: {overall[status]}" for status in STATUSES))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
