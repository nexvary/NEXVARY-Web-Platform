# QA-04 evidence and security review

**19 December 2026 · OPEN · NO-GO · No deployment authorization**

Baseline `f6a38d31f365758b555ff6f7cdc71ae29185383d`. Review [draft #99](https://github.com/nexvary/NEXVARY-Web-Platform/pull/99) against `qa/me-rc642-hosting`. Existing drafts #98 and #86 are separate. See [design, decision table and official sources](NAMECHEAP-SHARED-HOSTING.md).

## Evidence boundaries

| Layer | Evidence | Decision |
|---|---|---|
| Repository | Starting branch matched reference. Candidate f68a09520085cfe00b1562889ba47242af66c5aa, signing head 6e64a0df5f82608cd4bdc3081a6fd795627953b0 and protected run [50529205606](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50529205606) identified. | External change only |
| Cryptographic evidence | Private artifact 17326605750 matched the recorded SHA-256. Independently verified Ed25519 over the original manifest with its pinned public identity. Changed signature and changed payload both rejected. The inventory matched 8,583 records and the manifest bound the expected ZIP digest. | PASS within this scope |
| CI at a2269ba0 | [Update](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50537497780) passed on PHP 8.4.29, 96 tests and 21,422 assertions. Five isolated external checks ran, including both ZIP hashes, restricted public extraction and disposable MySQL. [Fast UI](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50537497720) passed. [Release](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50537497718) skipped. | Historical commit-specific evidence. Consult the PR checks for the final head. |
| Local lab | Unprivileged Python 3.12 and 3.13. No local Docker, PHP, MySQL, Python 3.11 or complete ZIP transfer. The public archive test stopped locally before extraction. The MySQL probe returned 77 locally. CI ran both. | Partial |
| Previous signed rehearsal | See existing RC642-QUALIFICATION and BACKUP-ACCEPTANCE phase V. Apache/FPM, SQLite and MariaDB results are historical. Authenticated rollback to 6.41 required the external history conversion. | Preserve, no new signed cycle claimed |
| Current hosting | Read-only cPanel UI confirmed selector PHP 8.4, required selector modules surveyed, expected personal public root, unmetered display, inode headroom and dated backup points. No SSH, probe upload, settings change, maintenance, application request or database operation. | Actual web SAPI, enforced headroom and recoverability remain unverified |
| Previous account API | Missing MultiPHP feature, domain metadata without worker fields, null byte maximum and numeric inode data were reported by an earlier operator session. | Replayed as synthetic tests only |

ZIP hashes (RC6.41 then RC6.42):

```text
f0d48be0efb6a8de55690e201877fcaa846c100aa03177746dcd103e8f703c85
78c9224b01131c49b73b2ac30659c9cfd8c9da4ed6a885a5201f139765932b51
```

RC6.42 manifest SHA-256 is `26e0fb21a3318a1585b5aff215db9463e20deb7cb558e6a4dc6d8e1fd96c5774`. Its inventory SHA-256 is `284a1f0a9415beb2dc66d57ec9984c522402870c86217bdbb2a91361b954c67c`. Compare the complete branch diff with the baseline. Distribution, signer workflow, embedded updater and issuer references must remain unchanged. No private signature or credential belongs in this repository.

## Test matrix

The numeric suffixes in tests/personal/hosting-policy.py follow the requested matrix. The policy tests use synthetic inputs and temporary trees. They do not sign packages, grant access or claim a real provider lease.

| IDs | Cases | Method and limits |
|---|---|---|
| 01–08 | FPM, LSAPI, wrong major/minor, CLI disagreement, missing MultiPHP or domain fields, alternate source | Synthetic mappings and fresh binding. LSAPI classification passes and its production qualification fails. |
| 09–16 | Wrong domain/root, duplicate hosts, conflict, unknown SAPI, modules, UID and untrusted source | Reject invalid bindings, non-operator socket and stale challenge |
| 17–23 | Fixed limits, account guarantee, null, unmetered without proof, shared-only and short filesystem | Simulated entitlement, real filesystem boundary. No production reservation. |
| 24–31 | Inodes, invalid units and values, conflicting sources, drift, split devices | Independent counters, simulated device mismatch and changed second pass |
| 32–33 | ENOSPC and EDQUOT | Injected OS exceptions in the observer. No filesystem flood. |
| 34–40 | Ownership, modes, links, vault, backup key and database identity | Disposable files, mocked identity errors, isolated MySQL identity and read-only table checks in CI |
| 41–46 | Incomplete backup, altered payload, invalid verifier, wrong digest, operation marker and missing rollback proof | Synthetic ZIP and verifier decisions. Independent original signature tamper check described above. |
| 47–49 | Concurrent lock, private exposure and audit history | Real advisory lock, negative attestation, byte comparison plus existing history regression |
| 50–56 | Duplicate JSON, timeout, missing or unsafe tool, duplicate metric, original failure and read-only behavior | Mock clients and an isolated failure path with no delegate |
| Additional | Sparse or tiny writes, unpinned dependencies, partial inventory, snapshot backlog, synthetic full assessment, reserve floor | No simulated proof is connected to production |

The original host-gate suite includes 13 response fixtures and 11 unit tests. The additional suite contains 62 tests. Keep the same tests on every supported interpreter. A passing decision test for a refusal means the operation was refused for the expected reason.

## Reproduction in a disposable, non-root Linux checkout

```sh
export NEXVARY_SITE_MODE=personal
python3 -IB tests/personal/host-gate.py
python3 -IB tests/personal/hosting-policy.py
python3 -IB tests/personal/restore-history.py
(cd docs/personal-site/dist && sha256sum -c NEXVARY-ME-1.0.0-rc.6.41.zip.sha256 && sha256sum -c NEXVARY-ME-1.0.0-rc.6.42.zip.sha256)
python3 -IB tests/personal/public-modes.py
python3 -IB tests/personal/qa04-mysql.py
php artisan test --filter=PersonalHostGateTest
```

The archive regression deliberately adjusts modes inside temporary roots only. MySQL uses an empty, private data directory, no default client configuration, networking disabled and a unique local socket. It tests the installed CLI probe against the predecessor dependencies. It never targets a pre-existing server. Exit 77 means missing tools. Full signed rehearsal remains separate. Use the existing tests/personal/upgrade-rc642.sh in a disposable lab with the approved private inputs only. No signed upgrade or rollback ran in this review.

Optional isolated worker probes require two pre-reviewed local Linux image IDs. Images must run as the supplied UID with a read-only root, tmpfs runtime directories, curl and PHP POSIX. Configure Apache/FPM or OpenLiteSpeed/LSPHP to serve /srv/qa04 on loopback port 8080 for qa04.invalid. Use a disposable Docker lab with no production credentials. No image pull, network route, host port or site mount is requested.

```sh
python3 -IB tests/personal/qa04-web-lab.py apache-fpm "$FPM_IMAGE_ID"
python3 -IB tests/personal/qa04-web-lab.py openlitespeed "$OLS_IMAGE_ID"
```

Neither image was available in this workspace. A successful worker probe alone does not qualify application rendering, login, Arabic and English routes, research pages, preserved media, database contents or rollback. Require those checks against the signed candidate before promoting a new stack. OpenLiteSpeed results would still need independent equivalence evidence for a commercial CloudLinux host.

## Security review and remaining work

The implementing engineer reviewed the diff and negative tests. No separate human security approval is claimed. The primary trust boundaries are protected external tools, the issuer pin, a verified dependency tree, the host operator and a dedicated non-root process. Timeouts guard observer subprocesses. Diagnostics omit raw UAPI replies, file paths, database values and stderr. A complete command can read private data internally and must run only in an approved environment. Never publish its inputs. Do not interpret JSON status as deployment authorization.

Remaining hazards include writer races between the second pass and lock acquisition, changing disk commitments, non-transactional filesystem switches, restores under load, dynamic caches, provider policy changes and host-specific PHP overrides. Keep traffic and workers isolated for a future approved rehearsal. Verify an independent restore, capacity guard and 6.41 authenticated history compatibility before reopening. If signed code must change to coordinate a reservation through failure recovery, propose a new candidate and separate review. Never patch this archive.

**Minimum external evidence.** Obtain authenticated per-site execution identity, worker version, SAPI, serving stack, extensions and limits. Obtain a numeric account allowance or enforced recovery entitlement, policy and volume constraints. Obtain independently verifiable recovery and isolation evidence. A provider reply is useful to locate the evidence source. It is not an automatic pass. A provider adapter and the full host gate still require live verification. No production change has been authorized.

### Draft to hosting support — unsent

Subject — Read-only verification of PHP worker and recovery capacity on shared hosting

Hello Namecheap Support,

Could you identify an authenticated read-only interface for the exact virtual host me.nexvary.com that reports its effective PHP major/minor, SAPI (PHP-FPM or LSAPI), web server, canonical document root, account execution isolation, loaded extensions and effective limits, including directory overrides? MultiPHP was unavailable and the domain response did not expose the handler. Is an equivalent CloudLinux account interface available?

The control panel shows unmetered disk and a numeric inode limit. Is there a supported machine-readable account-specific byte allowance or enforceable capacity commitment covering simultaneous staging, database dump, encrypted backup, extraction and rollback? Please clarify applicable archive and database limits, temporary volume constraints, retention, and whether isolation from concurrent usage can be guaranteed. Shared filesystem free space alone cannot establish this.

Please provide documentation and read-only options only. Do not change settings, enable shell access, create files or perform an upgrade. No credentials or private data are needed.

Thank you.
