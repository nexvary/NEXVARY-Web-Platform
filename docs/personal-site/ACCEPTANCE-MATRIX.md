## RC6.3 · actual-host deployment evidence, 2026-12-18

| Scope | Observed result |
|---|---|
| Signed input and trust | All six exact signed release files matched host hashes; installed version RC6.3 and existing raw key pin verified. |
| Isolation | 503 on personal home, health and achievements at origin and publicly during maintenance; company 200. Original personal document root restored. |
| Backup | Full encrypted off-host archive with 17 DB tables, private/public data, trust/releases/history; decryption, SHA and scoped extraction verified. Profile-bound DPAPI, full independent disaster-recovery restoration not performed. |
| Actual-host rollback rehearsal | RC6.2 restored, 17 table hashes and environment/pin matched exactly. |
| Actual signed apply | Retained pre-apply snapshot, migration completed, auth tables unchanged; prior tables retained, expected content/migration changes, existing media/storage sample preserved, env and pin unchanged. |
| Live smoke | 15 HTTP checks passed: seven bilingual pages and health; proper language direction; nuclear tree branch expanded with three links; guest control redirect 302; .env 403; corporate home 200. Catalog inventory alias absent. |
| Hosting incident | Initial rewritten routes 404 after vhost restored, due to public file mode 0600. Public-only modes corrected without content changes; repeated route checks passed. |
| Cleanup | SSH disabled; temp key deauthorized and removed on host and owner PC; transient plaintext and maintenance root removed. |
| Open | Authenticated owner session / passkeys, production SMTP, full independent off-host DR restore, missing external proofs and exhaustive acceptance. No revised overall score. |

---

## RC6.3 · signed candidate evidence

The historical 69/84 score describes an earlier matrix. No new overall acceptance percentage is asserted. Passing automated tests does not establish live deployment, external account eligibility, complete archive coverage or physical-device acceptance.

| Scope | Observed evidence |
|---|---|
| Runtime and independence | PHP 8.4.29, 34 personal tests with 977 assertions including loopback SMTP, 90 corporate tests with 21,407 assertions. Both suites ran again after the security lock updates. |
| Build and dependencies | Vite production build, TypeScript, lint, PHP style on changed PHP, project secret gate. The local ESLint run excluded generated storage with unreadable test directories. Protected CI ran the standard lint command. Existing debug marker in ci.yml remains a warning. npm audit and Composer locked audit returned zero findings after remediation. |
| Public UI | Chromium desktop, tablet and mobile emulation at 1440, 768 and 390, English and Arabic, both themes. Home, achievements, projects, FoodGuard viewer, publications, publication detail, news, APS story, memberships and about. Checked horizontal overflow, dialog navigation, zoom and clipboard. Axe WCAG A/AA desktop sample in Arabic light and English dark found a dark inline link problem, corrected with underline and retested. [Ten screenshots](screens/rc63). |
| Owner UI | Local test owner used the browser to create, edit, link and delete a branch, preview, schedule, verify 404, publish and delete a story, and save ORCID. No production credentials or customer data. The live metadata review form returned DOI 10.5281/zenodo.25317551, the public GitHub selector imported FoodGuard as a draft, and dragging two menu items changed the form ordering. |
| Research | DataCite returned 34 records for Mahmoud, Ahmed with Nexvary affiliation. 17 IsVersionOf links matched 17 groups. All ten DOI values from the public ORCID results belong to these groups. See [relationships](../../config/personal-dois.php). Zenodo direct access was restricted, so completeness outside these sources and full texts remain unverified. |
| Projects | Public FoodGuard 25218f2, NetScan cc2dd89, Tower dadbab4, CX Cloud and HifzAI reviewed. NetScan v0.2.9 and Tower v0.7.0 releases are public. HifzAI dev/foundation 6ba5290 lacked usable screenshots. Private project detail limited to approved public material. |
| Release | [Protected rebuild and signing](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50229559137), independent OpenSSL check, modified manifest rejection, archive SHA-256 and inventory recheck. [Signed qualification](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50230124579) passed on SQLite, MariaDB 11.4 and MySQL 8.4. It covers clean installs, RC6.2 catalog, tampered ZIP, password-gated request, injected failure, rehearsal, requested apply and restore. |
| Preservation | The upgrade fixture compares prior users and passkeys, application key, environment and private file digests, a media sample, prior content and draft translations after accounting for the reviewed additions. It checks the inventory alias disappears, 17 works, six projects, five stories and one identity. These are disposable database results. |
| Open at qualification | The subsequent actual-host deployment evidence is recorded above. No new live SMTP, external identity, physical hardware or exhaustive accessibility certification. |

The first local preservation comparison accidentally excluded both existing fusion translations. Comparing by key against the RC6.2 collection corrected the test and kept those rows in the baseline. All 128 original content rows then matched after excluding verified additive fields. The local explicit restore returned to the original fixture state. The test-only correction at 3a6bcba did not change a signed file or runtime code.

---

## RC6.2 live host acceptance — 2026-12-18

Actual production MariaDB rehearsal restored RC6.1 and verified owner authentication/environment fingerprint; subsequent exact signed RC6.2 upgrade succeeded. Encrypted off-host backup verified by decryption and SHA-256, pre-apply snapshot retained. Public domain and original hosting root restored. HTTPS bilingual smoke passed eight routes with RTL/LTR, public health + four routes 200, corporate homepage 200, guest studio 302, .env 403; confirmed 17 published research works, six published projects and expansion of the nuclear research branch in the local browser. The private HTTP IP gate did not block non-operator traffic after original root restoration: public smoke was conducted immediately; do not credit a private-only HTTP acceptance. Authenticated studio login on this release and production mail were not newly tested. No new aggregate acceptance score. See AGENTS.md and HANDOFF.md.

---

## Signed RC6.2 · evidence

[Signed qualification 50200331630](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50200331630) passed on SQLite, MariaDB 11.4 and MySQL 8.4. The checks covered fresh installation, discovery by the actual RC6.1 catalog, altered ZIP rejection, simulated failure rollback, rehearsal, upgrade and explicit restore. Fixture checks included login records, passkeys, settings, media and editorial content. [Website audit 50199153341](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50199153341) passed. No new percentage is assigned.

Known catalog issue in RC6.1 and this build: the adjacent .files.json may appear as a rejected extra version. [First run 50200073077](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50200073077) failed because the test required an empty error list. The corrected assertion requires exactly one eligible signed target with the reviewed ZIP digest in the isolated fixture, and only the rejected inventory alias. No runtime or signed bytes changed. On a real installation keep previous releases and investigate unrelated errors. Filter inventory filenames before enumerating versions in the next release.

---

## Historical records · earlier checkpoints

## RC6.2 · catalog and release review

Four focused tests passed with 97 assertions including ten additional localized report pages, project release labels, tree editing, draft visibility and cycle rejection. Retain prior evidence separately. No signed qualification or percentage claimed.

## RC6.2 · development checkpoint

32 personal tests passed including loopback SMTP and tree administration. Corporate suite passed 90 tests. Chromium exercised Arabic and English at 390, 768 and 1440 pixels in both themes. No new signed acceptance score until the full signed matrix passes.

---

# RC6.1 · signed acceptance checkpoint — 2026-12-18

The immutable RC5 and RC6.1 ZIPs downloaded through Git on the owner device matched their reviewed SHA-256 values (`07fa8239f62bf908a6838252573ee24dc91496edd5e8ebdbb6821f1396a26a08` and `50ba1ee0e6705f708bd717c9acca075548e19ce5c113187b50bbb767e58bc039`) and ZIP CRC checks passed. [Signed offline qualification 50173517930](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930) at workflow commit `ad87b7ad69e5a3439cfbb105b87ccd6e2cc4715d` checked the original packages, publisher, tampered-manifest rejection, exact reviewed scripts and RC6.1 inventory of 8,479 files. All three jobs succeeded: [SQLite](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930/job/154727528769), [MariaDB 11.4.14](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930/job/154727528146) and [MySQL 8.4.13](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930/job/154727528749). Fresh signed installation, injected-failure restoration, offline rehearsal, signed RC5→RC6.1 application and explicit rollback succeeded, with fixture users, passkeys, content, private sample file and app key preserved by the reviewed harness. SQL services were disposable, socket-only, no network; the MySQL fixture had the PROCESS privilege solely for dump metadata. No production credential or signing secret was used. The first test workflow run failed after sparse checkout omitted the pinned PHP verifier; the second passed SQLite/MariaDB but MySQL hit its initialization-daemon socket restart. Both workflow issues were corrected; no runtime or ZIP change. Final run succeeded on each engine.

On 2026-12-18 Cairo time the owner selected the independent cPanel account option, not the shared-account exception. Existing company cPanel contains the empty HTTPS me.nexvary.com vhost, PHP 8.4, MariaDB 11.4.14, and SSH disabled. Keep corporate account and DNS unchanged. Do not enable SSH or create a key in that shared account. Await a separate cPanel account with a private command runner, separate DB and controlled private runtime; obtain its authorized session (not passwords or keys in chat). Stage privately and verify actual host runtime, HTTPS, health, bilingual rendering, auth, site-mode isolation, backup restore, mail and content review. Obtain explicit approval before opening public traffic or changing vhost/DNS. No purchase authorized; no new signing action required. PR #86 remains draft and main unchanged. Aggregate acceptance was not recalculated; last audited matrix is 69/84. Earlier pending-signature/three-engine statements below are historical.

---

# RC6.1 · signing checkpoint — 2026-12-18

**69/84 (82.1%) cumulative — unchanged.** Protected run [50169203552](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552), dispatch `3ca4895989cdcbbed4612f541c69fa4d3ce02f38`, completed both jobs successfully. On 2026-12-18 Cairo time the owner explicitly delegated this signing-only approval; it was entered through the owner's authenticated GitHub session. The detached-signature artifact 17170321010 SHA-256 `bec2990b6d7b4e79a9db572aff8dd713d1a90c7f0e2c215405687e8adf4371cb` was downloaded and independently verified against the permanent Ed25519 pin from the recorded custody ledger (OpenSSL), and a modified manifest was rejected. Reviewed manifest SHA-256 `58a53f99250fbbc6b98d4aa9e249d169817e9c4da134478a2cb117d958858619`. Detached signature SHA-256 `193b22675348215e0558eb9a0b671b1551637d7b8375edcb1153a832857a2670`; committed at `e7262074db84d8e2e0537084705b7d7c5aaf44f2` and fetched back byte-identically. No key replacement or ZIP modification.

The complete signed-package ZIP/inventory verification and signed clean install, upgrade, failure recovery and explicit rollback on SQLite, MariaDB and MySQL are still outstanding at this checkpoint. cPanel hostname/TLS and empty document root inspected only; hosting isolation and private command runner not yet qualified. No live deployment, DNS change, key rotation or PR #86 merge. Do not credit additional groups.

---

# RC6.1 · protected qualification

**69/84 (82.1%) cumulative.** No group promoted. [Verified Website Audit](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50165928949/job/154707075414) passed on attempt 2 at unchanged 7d6bfc5. Attempt 1 logged a 404 from the live corporate comparison in WebKit. [Update artifact](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50165928754) passed. #89 merged only the signing file. Branch copies match.

[Protected qualification](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552/job/154712404632) passed environment access, source and candidate lineage, manifest, PHP tests in both modes, build, lint, types, security and reproduced inventory comparison. The [sign job](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552/job/154713108609) awaited owner approval at this checkpoint. Independent RC6.1 signature verification, signed clean installs and complete updater rollback remain uncredited. Previous three-engine results below cover unsigned preflight only.

---

# RC6.1 evidence · production hold

**69 of 84 groups previously verified (82.1%).** No additional group credited. This is a cumulative baseline, not a fresh run of 84 groups. [Review #89](https://github.com/nexvary/NEXVARY-Web-Platform/pull/89) awaits the owner. No signed RC6.1 result is claimed.

| Scope | Evidence |
|---|---|
| Focused tests | 8 tests with 186 assertions plus one catalog privacy case with 49 assertions. Targeted ESLint passed. Security gate passed with the existing CI debug marker warning. |
| Studio | Live public GitHub selection and CX Cloud draft creation on isolated local studio. Edited two summaries, stage, version and screenshot, saved and reopened, anonymous access 404. The local HTTP login redirected to HTTPS so the authenticated studio route was opened directly. No live private repo credentials used. Mock tests cover private metadata, owner gate, uploads, edits and publication. |
| Research | Three bilingual records matched cached DataCite DOI, title, abstract and Zenodo URLs. Verified rendered summaries, methodology, findings, conclusions and DOI links. External Zenodo returned 403. Full bibliography and PDF review remain open. |
| Browser | tests/personal/rc61.cjs in Chromium with AR and EN at widths 1518, 768 and 390. 12 home captures with zero selected axe violations, 18 project zoom/close checks and 18 report visits. Extra multi-image keyboard and wrap checks in both directions. [18 captures](screens/rc61). Emulated viewports only. |
| Candidate | Local inventory verification for 8,479 files and byte-identical ZIP fetched from GitHub. Independent OpenSSL verification and tampered-manifest rejection passed for historical RC5 only. The signed upgrade harness refused RC6.1 without its detached signature. |
| Database preflight | Exact unsigned ZIP in disposable local instances. Fresh migration, initialization, showcase, configuration and view cache, six bilingual kernel checks on each engine. Separately ran RC6.1 migrations on isolated RC5 fixture data, compared SHA-256 over users, passkeys, all content blocks including research, projects and settings, app key and a private sample file. Injected a changed research title and restored the database snapshot. |
| SQLite 3.46.1 | Clean, unchanged migration state and database recovery passed. |
| MariaDB 11.8.9 | Clean, unchanged migration state and database recovery passed. |
| MySQL 8.4.13 | Clean, unchanged migration state and database recovery passed. |
| Required after approval | Protected signature, independent RC6.1 verification, signed clean installs and full updater failure recovery, rehearsal, install and explicit rollback on all three engines. External acceptance and production authorization remain open. |

---

# RC6 local qualification · hold

The 84 historical groups below remain the RC5 baseline. No new aggregate percentage or production approval is claimed. This delta records the RC6 cycle on Debian, PHP 8.4.27, Node 24 and disposable SQLite.

| Check | Result and scope |
|---|---|
| Focused tests | 7 tests and 360 assertions passed before the final cycle. Follow-up detail layout fixes passed 6 targeted tests and 315 assertions. |
| Personal | 28 passed with 736 assertions, one local SMTP test skipped then run separately with 5 assertions and one captured message. 29 distinct tests passed. |
| Corporate | 90 passed with 21,407 assertions in corporate mode. |
| Build | Composer, npm ci, Vite, ESLint, TypeScript, project manifest and security gate passed. Existing debug marker warning in ci.yml and bundle size warnings remain. |
| UI | Chromium at 10 widths from 360 to 1920 in both languages, no horizontal overflow. 12 axe checks on home at 1518, 768 and 390 across both locales and themes with no detected WCAG A/AA violations in the selected rules. Tested navigation to details and Zenodo href. [18 screenshots](screens/rc6). Rechecked updated detail layouts at 360 and 1280. Browser emulation only. |
| Catalog | Owner access, private metadata exclusion, unpublished imports, bilingual content, six-slot limit and repeatable starter tested. GitHub import uses mocked HTTP in tests. No live private token configured on a website. |
| Package | Verified SHA-256 and manifest for 8,476 files. Exact unsigned ZIP isolated extraction, migration, initialization, showcase, config and Blade caches, AR and EN kernel requests with 200 and six tiles. Unsigned update rejected. |
| RC5 upgrade | Existing RC5 ZIP to isolated fixture with only INSTALL.md changed. Passed injected failure recovery, rehearsal, install and explicit rollback. Preserved checksums over app key, private sample file, users, passkeys and content blocks. Test trust confined to fixture. |
| Pending | Protected RC6 signature, independent verification, exact signed installation and upgrade, MySQL and MariaDB requalification, external services, physical devices, owner content and visual review. Production remains blocked. |

Reproduce the browser pass on an isolated showcase fixture with `PERSONAL_TEST_URL=http://127.0.0.1:8123 CHROMIUM=/usr/bin/chromium node tests/personal/visual.cjs`. Use the upgrade command in tests/personal/upgrade.sh with the RC5 ZIP and RC6 dist directory only in a disposable workspace.

---

# RC5 acceptance matrix

**69/84 = 82.1%** of the original equally weighted groups have local verification evidence. RC4 and RC5 both verify 69. RC5 publisher identity and signature are now verified; the production release gate remains blocked pending exact signed offline install/upgrade/rollback and external acceptance. Historical signed upgrade results apply to RC4 only. 7 remain partial and 8 blocked. Only VERIFIED counts. Live launch, external credentials and third-party evidence are separate from local software checks.

[Protected run 50098888876](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50098888876) passed qualification, reproduction, environment checks and signature. Recovery challenge and separate OpenSSL verification passed; modified manifest and final RC4 key rejected. Full signed installation/upgrade/rollback and external qualification remain open. No group changed.

**Permanent publisher signing completed; production gate remains closed.** Owner statement, available-source inventory, vault recovery, protected environment, owner-only workflow and detached signature are recorded. No independent second human reviewer or off-site recovery verification claimed. No migration credit.

[Handoff](HANDOFF.md) · [Tests](../../tests/personal) · [Screens](DESIGN-SPECIFICATION.md) · [Package](RELEASE-NOTES.md)

| Section | Requirement group | Status | Evidence or gap |
|---|---|---|---|
| 01 | Official existing checkout, nexvary identity, independent branch and draft PR, no merge or deployment | VERIFIED | git history and PR 86 |
| 01 | Base audit and default route comparison | VERIFIED | ARCHITECTURE and 112 tuples |
| 01 | Green remote workflows | BLOCKED | RC5 candidate builder run 50097395872 and protected signing run 50098888876 passed. Broader remote workflow suite and full signed offline qualification not yet verified; no group credit. |
| 02 | Blade routing and base compatibility | VERIFIED | 90 corporate tests |
| 02 | Existing research, content, authentication, audit and contact persistence | VERIFIED | PortfolioTest and owner browser flow |
| 02 | Reconcile personal projects with corporate portfolio_apps | VERIFIED | ARCHITECTURE documents separate datasets. Project lifecycle and corporate suite run independently without app distribution writes |
| 03 | Opt-in mode disables corporate API and work routes | VERIFIED | private-by-default test |
| 03 | Fresh separate local database, production-like key generation and migrations | VERIFIED | extracted RC smoke test |
| 03 | Host cookie and environment defaults, file cache, storage, SMTP, logs and account isolation | VERIFIED | Production-configured installation, cookie and foreign-host checks, loopback SMTP, contributor isolation, protected media and audit redaction. Live hosting excluded. |
| 03 | Encrypted editorial backup and restore | VERIFIED | snapshot test |
| 04 | HTML, Blade and SVG implementation without browser chrome | VERIFIED | screens and browser tests |
| 04 | Exact pixel difference and original transparent file | BLOCKED | inline references only, derived cutout |
| 05 | Dark gold treatment, local Kufi and icons | VERIFIED | screens and license files |
| 05 | Local display typography and exact color sampling | IN PROGRESS | Local fonts verified. Exact color sampling awaits the original file. |
| 06 | Sticky navigation, active section, language, search and mobile menu | VERIFIED | visual.cjs and screens |
| 06 | Exact gold mark and keyboard review | IN PROGRESS | Keyboard and touch paths tested. Original gold artwork unavailable. |
| 07 | Hero, bilingual name and specialties, laboratory and technical SVG | VERIFIED | geometry and screens |
| 07 | Reactor alternative and editable hero settings | VERIFIED | Localized documents and home asset test covers photo reactor, lab, lighting, custom imagery and portrait |
| 07 | Full per-element order, lighting, visibility | VERIFIED | Hero component order and visibility, lab and reactor toggles, page and menu order, lighting and preview checks in PortfolioTest and builder.cjs. |
| 08 | Linked glass biography and localized prose | VERIFIED | browser route checks |
| 08 | Experience, skills, interests, timeline, portrait, enterprise, vision and two download slots | VERIFIED | Expanded editorial fields test and home asset test verify biography, timeline, portrait and both downloads |
| 08 | Personal portrait, CV and supporting documents | BLOCKED | not supplied |
| 09 | Five equal research cards, linked area pages and publication listing | VERIFIED | browser and publication tests |
| 09 | Additional fields and ordering | VERIFIED | Expanded editorial fields, batch order and related publication tests |
| 10 | Bilingual research publish, search, year, area, export and escaped body | VERIFIED | publication test |
| 10 | Authors, abstracts, identifiers, methodology, results, limits, review, rights, version, citation, attachments and feature flags | VERIFIED | Publication filters, expanded editorial fields and localized documents tests cover research metadata, two attachments, version, citations and review |
| 10 | Multiple language attachments, link sharing and bibliographic quality | VERIFIED | Localized files, link controls and citation tests. Independent bibtexparser 2.1 and rispy 0.10 parsed the two-author DOI fixture. |
| 10 | Crossref review without publishing and arbitrary URL rejection | VERIFIED | fake HTTP test |
| 10 | Live DOI, Zenodo and ORCID import | IN PROGRESS | Live Crossref, ORCID and DataCite fallback for ten Zenodo DOI drafts. Direct Zenodo returned 403 |
| 11 | Add, edit, delete, restore private project | VERIFIED | lifecycle test |
| 11 | Ten draft names, stages, four-column feature grid, links and contribution metadata | VERIFIED | Seed privacy and stage tests plus four distinct synthetic featured cards on one desktop row in rc4.cjs. |
| 11 | Galleries, project relations, categorized downloads and proof of role | VERIFIED | Gallery reorder, related links, categorized project file and role-evidence download tested. The record owner must still establish authenticity. |
| 11 | Public project data and complete ownership validation | BLOCKED | review required |
| 12 | Publish achievement and reach record | VERIFIED | media and achievement test |
| 12 | Award, certificate, membership, issuer, dates, evidence and timeline | VERIFIED | All four credential types, date, issuer, certificate, role and venue tests plus timeline and verification lifecycle. |
| 12 | Dedicated category management and document visibility controls | VERIFIED | Credential taxonomy editor and listing filters, guarded public evidence selection, private media access and revocation tests. |
| 13 | Unique reference and self-declaration display | VERIFIED | achievement test |
| 13 | Verification status, file digest, expiration, external links, review date and QR | VERIFIED | Expired, revoked and self-declared records, bilingual consistency, issuer link, digest, QR markup and review date tested |
| 13 | Independent verification and QR scan round trip | IN PROGRESS | A synthetic self-declared credential QR decoded and opened its Arabic verification page. Independent credential authority unavailable. |
| 14 | Twelve profile drafts and metadata | VERIFIED | Catalog defaults test confirms twelve private profiles, two supplied identifiers and no disclosure on profiles page |
| 14 | Confirm identities, memberships, licensed marks and publish IDs | BLOCKED | documentation pending |
| 15 | Image and PDF upload, spoof rejection and private file denial | VERIFIED | upload test |
| 15 | Multiple selection, MP4, folders, alt text, SHA deduplication, search, usage lookup and WebP thumbnails | VERIFIED | Upload, deduplication, folders, usage, metadata and thumbnail tests plus filtered MP4 playback in rc4.cjs. |
| 15 | Drag/drop, crops, resize, gallery ordering, revocation and deletion | VERIFIED | Gallery and record drag interactions, keyboard reorder, metadata, crop output dimensions, revocation and guarded deletion. |
| 16 | Contact storage and honeypot | VERIFIED | contact test |
| 16 | Collaboration types, subject, throttling and owner mailbox | VERIFIED | Inbox, contact category, subject, stored message and sixth-request rejection plus SMTP reply tests |
| 16 | SMTP delivery and reply verification | IN PROGRESS | Local SMTP sink received recipient and body and reply status changed. Production mailbox delivery unverified |
| 16 | Collaboration footer, CTA and waves | VERIFIED | screens |
| 17 | Real owner login, authenticated studio, database-backed counts and edit authorization | VERIFIED | TLS screenshots and role test |
| 17 | Sections 02–10 personal information, homepage, biography, timeline, research, publications, areas and projects | VERIFIED | All editor kinds opened in Arabic and active records exercised in content tests |
| 17 | Sections 10–18 project categories, achievements, certificates, memberships, conferences, profiles, media, documents and verification | VERIFIED | Arabic editor navigation, category and profile drafts, all four credential paths, media, download and verification integration tests. |
| 17 | Sections 19–24 messages, menus, translation, appearance, SEO and analytics | VERIFIED | Inbox, preview, custom navigation and SEO, translation report and anonymous view count tests |
| 17 | Sections 25–30 users, security, audit, backups, updates, settings | VERIFIED | Owner security, contributor controls, password-gated release request, displayed version, recorded backups and rollback tests. RC5 rejects unsigned input. Signed fixture only for maintenance. |
| 17 | Revision restore, bulk archive and order persistence | VERIFIED | batch and lifecycle tests |
| 17 | Duplicate, drag, search, draft, unpublish and filter | VERIFIED | rc4.cjs verifies duplicate as draft, filtering and reorder. PortfolioTest checks batch unpublish, archive and restoration. |
| 18 | Builder text, logo, cover, portrait, reactor, order, card counts, features, colors, links and downloads | VERIFIED | Home asset selection, labels, limits, links, downloads, ordering and color tests. Browser previews on three sizes. |
| 18 | Pre-save desktop, tablet, mobile, dark and light preview | VERIFIED | builder.cjs previews at 1536, 768 and 390 with dark and light themes. Edits update previews without persisting |
| 19 | EN/AR direction and home navigation in both languages | VERIFIED | 20 viewport checks |
| 19 | Full localized admin, validation, statuses, SEO, language retention and translated data | IN PROGRESS | Added 13 localized HTTP states, update failure reasons, MFA and password confirmation. Language persistence tested. No exhaustive linguistic review of every system path or all draft translations. |
| 20 | Private portfolio access and noindex | VERIFIED | access test |
| 20 | Five seeded variants, custom slugs and selection | VERIFIED | Five default portfolio drafts, custom private slug, published-only selection and noindex tests |
| 20 | Browser PDFs in both languages with cover, contents, biography, date and rendered QR | VERIFIED | CHECK_FOLIO test and pdfinfo |
| 20 | Fully automated document generation and application-specific style | VERIFIED | Five purpose-specific templates in both languages, ten A4 exports, selected public references and verified QR targets. Owner login required. |
| 21 | Arabic and English combined text search and filters | VERIFIED | publication test |
| 21 | Personal sitemap host and private exclusion | VERIFIED | extracted smoke and privacy test |
| 21 | Dynamic robots, meta, OG, canonical, language links, profile and work schemas and breadcrumbs | VERIFIED | robots, canonical and hreflang, Open Graph, ProfilePage and ScholarlyArticle templates checked against test records |
| 21 | Search scale, full structured data and per-page social images | VERIFIED | Bounded SQL search over 2,000 fixtures on all three engines, both ends of pagination. Article authors, DOI, breadcrumb, cover and profile schema checked. |
| 22 | Owner restrictions, private access, escaped text, malicious file and URL rejection | VERIFIED | personal suite |
| 22 | Fortify, verified role, CSP, CSRF, throttling, audit, password change and console recovery | VERIFIED | Fortify challenge, role, password change and CLI recovery tests. HTTP 419 on a tokenless POST, CSP, throttling and audit checks. |
| 22 | MFA, passkeys, recovery, log redaction, rate limits and cross-host tests | VERIFIED | TOTP recovery code rotation, virtual WebAuthn registration and login, request throttling, secret-free audit metadata, HTTPS and foreign-host rejection. |
| 23 | All requested resolutions in both directions without horizontal overflow | VERIFIED | visual.cjs |
| 23 | Mobile Lighthouse targets on local home | VERIFIED | lighthouse.json |
| 23 | Touch, zoom, lazy images, reduced motion, assistive technologies and full WCAG review | IN PROGRESS | axe checks on both themes, directions and two widths plus keyboard skip, touch menu and zoom passed. Eight accessibility-tree checks. No full WCAG audit or physical assistive-device testing. |
| 24 | Actual screenshots and seven geometry comparisons | VERIFIED | screens/geometry.json and iteration.jpg |
| 24 | Pixel overlay against original and masked visual regression | BLOCKED | compare-personal.sh passed a zero-difference control including masking. Source screenshot file unavailable |
| 25 | Composer, npm ci, PHP suites, lint, types, security gate, manifest and build | VERIFIED | HANDOFF qualification summary |
| 25 | Corporate browser scenarios including login, owner and redirects | VERIFIED | Corporate 82 browser cases exercised in RC3 with two reruns. RC4 and RC5 repeated the upstream PHP suite and targeted affected personal browser flows only. |
| 25 | Clean repository-wide format check | BLOCKED | Prettier reports 45 untouched resources files compared with 7cbe9b7. Personal files pass separately |
| 25 | Full feature coverage, upgrades and restore on MySQL | VERIFIED | 27 tests per engine. MariaDB clean install. RC4 to altered RC5 test fixture, injected failure and rollback on SQLite, MariaDB and Oracle MySQL 8.4.13. No publisher-signed RC5 upgrade. |
| 26 | Independent ZIP, fresh installation smoke, repeated migration, health, cached views and SHA-256 download check | VERIFIED | release notes |
| 26 | Installation, cPanel split, Debian, update, backup and rollback instructions | VERIFIED | DEPLOYMENT describes both hosts, scoped installation, updates, recovery and rollback. Local package and upgrade exercised |
| 26 | Live host compatibility and launch | BLOCKED | no approval, no deployment |
| 27 | Eight named documents, acceptance ledger and handoff notes | VERIFIED | Required documents and current acceptance groups in docs/personal-site |
| 28 | Arabic delivery report with links, evidence, remaining work and readiness | VERIFIED | Arabic HANDOFF, screenshots, release, test counts and readiness decision |
