# Acceptance matrix

The 28 sections are split into 84 equally weighted acceptance groups. Only VERIFIED counts in the conservative evidence score of **35/84 = 41.7%**. This is verified group coverage, not a percentage of hours or production readiness. Each group can include several related fields. IMPLEMENTED has code but incomplete test evidence. IN PROGRESS indicates partial scope. BLOCKED requires missing evidence, a service or authorization. NOT STARTED is reserved for untouched groups.

| Section | Requirement group | Status | Evidence or gap |
|---|---|---|---|
| 01 | Official existing checkout, nexvary identity, independent branch and draft PR, no merge or deployment | VERIFIED | git history and PR 86 |
| 01 | Base audit and default route comparison | VERIFIED | ARCHITECTURE and 112 tuples |
| 01 | Green remote workflows | BLOCKED | GitHub billing restriction and earlier artifact quota |
| 02 | Blade routing and base compatibility | VERIFIED | 90 corporate tests |
| 02 | Existing research, content, authentication, audit and contact persistence | VERIFIED | PortfolioTest and owner browser flow |
| 02 | Reconcile personal projects with corporate portfolio_apps | IMPLEMENTED | separation documented, no distribution synchronization |
| 03 | Opt-in mode disables corporate API and work routes | VERIFIED | private-by-default test |
| 03 | Fresh separate local database, production-like key generation and migrations | VERIFIED | extracted RC smoke test |
| 03 | Host cookie and environment defaults, file cache, storage, SMTP, logs and account isolation | IN PROGRESS | production cross-host test pending |
| 03 | Encrypted editorial backup and restore | VERIFIED | snapshot test |
| 04 | HTML, Blade and SVG implementation without browser chrome | VERIFIED | screens and browser tests |
| 04 | Exact pixel difference and original transparent file | BLOCKED | inline references only, derived cutout |
| 05 | Dark gold treatment, local Kufi and icons | VERIFIED | screens and license files |
| 05 | Local display typography and exact color sampling | IN PROGRESS | English system fonts, approximate palette |
| 06 | Sticky navigation, active section, language, search and mobile menu | VERIFIED | visual.cjs and screens |
| 06 | Exact gold mark and keyboard review | IN PROGRESS | corporate seal differs, manual keyboard audit pending |
| 07 | Hero, bilingual name and specialties, laboratory and technical SVG | VERIFIED | geometry and screens |
| 07 | Reactor alternative and editable hero settings | IMPLEMENTED | site editor, optional photo and public asset selectors |
| 07 | Full per-element order, lighting, visibility | IN PROGRESS | section order available |
| 08 | Linked glass biography and localized prose | VERIFIED | browser route checks |
| 08 | Experience, skills, interests, timeline, portrait, enterprise, vision and two download slots | IMPLEMENTED | about and timeline fields |
| 08 | Personal portrait, CV and supporting documents | BLOCKED | not supplied |
| 09 | Five equal research cards, linked area pages and publication listing | VERIFIED | browser and publication tests |
| 09 | Additional fields and ordering | IMPLEMENTED | areas editor |
| 10 | Bilingual research publish, search, year, area, export and escaped body | VERIFIED | publication test |
| 10 | Authors, abstracts, identifiers, methodology, results, limits, review, rights, version, citation, attachments and feature flags | IMPLEMENTED | portfolio config and Blade |
| 10 | Multiple language attachments, link sharing and bibliographic quality | IN PROGRESS | simple RIS and BibTeX, no external citation validation |
| 10 | Crossref review without publishing and arbitrary URL rejection | VERIFIED | fake HTTP test |
| 10 | Live DOI, Zenodo and ORCID import | IN PROGRESS | title and DOI only, first ORCID work, live APIs unverified |
| 11 | Add, edit, delete, restore private project | VERIFIED | lifecycle test |
| 11 | Ten draft names, stages, four-column feature grid, links and contribution metadata | IMPLEMENTED | catalog initializer and owner screenshot |
| 11 | Galleries, project relations, categorized downloads and proof of role | IN PROGRESS | basic fields only |
| 11 | Public project data and complete ownership validation | BLOCKED | review required |
| 12 | Publish achievement and reach record | VERIFIED | media and achievement test |
| 12 | Award, certificate, membership, issuer, dates, evidence and timeline | IMPLEMENTED | generic type field and timeline |
| 12 | Dedicated category management and document visibility controls | IN PROGRESS | partial editor controls |
| 13 | Unique reference and self-declaration display | VERIFIED | achievement test |
| 13 | Verification status, file digest, expiration, external links, review date and QR | IMPLEMENTED | Blade and field definitions |
| 13 | Independent verification and QR scan round trip | IN PROGRESS | code rendered, external verification not tested |
| 14 | Twelve profile drafts and metadata | IMPLEMENTED | initializer |
| 14 | Confirm identities, memberships, licensed marks and publish IDs | BLOCKED | documentation pending |
| 15 | Image and PDF upload, spoof rejection and private file denial | VERIFIED | upload test |
| 15 | Multiple selection, MP4, folders, alt text, SHA deduplication, search, usage lookup and WebP thumbnails | IMPLEMENTED | media endpoints and editor |
| 15 | Drag/drop, crops, resize, gallery ordering, revocation and deletion | IN PROGRESS | native file input and automatic square thumbnail only |
| 16 | Contact storage and honeypot | VERIFIED | contact test |
| 16 | Collaboration types, subject, throttling and owner mailbox | IMPLEMENTED | config and controller |
| 16 | SMTP delivery and reply verification | BLOCKED | credentials unavailable |
| 16 | Collaboration footer, CTA and waves | VERIFIED | screens |
| 17 | Real owner login, authenticated studio, database-backed counts and edit authorization | VERIFIED | TLS screenshots and role test |
| 17 | Sections 02–10 personal information, homepage, biography, timeline, research, publications, areas and projects | IMPLEMENTED | shared schema-driven editor |
| 17 | Sections 10–18 project categories, achievements, certificates, memberships, conferences, profiles, media, documents and verification | IN PROGRESS | grouped generic fields |
| 17 | Sections 19–24 messages, menus, translation, appearance, SEO and analytics | IN PROGRESS | mailbox and title counts, no full menu or analytics editor |
| 17 | Sections 25–30 users, security, audit, backups, updates, settings | IN PROGRESS | owner-only, CLI operations, no updater UI |
| 17 | Revision restore, bulk archive and order persistence | VERIFIED | batch and lifecycle tests |
| 17 | Duplicate, drag, search, draft, unpublish and filter | IMPLEMENTED | editor controls |
| 18 | Builder text, logo, cover, portrait, reactor, order, card counts, features, colors, links and downloads | IMPLEMENTED | site editor |
| 18 | Pre-save desktop, tablet, mobile, dark and light preview | IN PROGRESS | new windows, no continuous live synchronization |
| 19 | EN/AR direction and home navigation in both languages | VERIFIED | 20 viewport checks |
| 19 | Full localized admin, validation, statuses, SEO, language retention and translated data | IN PROGRESS | some strings English, coverage counts titles only |
| 20 | Private portfolio access and noindex | VERIFIED | access test |
| 20 | Five seeded variants, custom slugs and selection | IMPLEMENTED | portfolio fields |
| 20 | Browser PDFs in both languages with cover, contents, biography, date and rendered QR | VERIFIED | CHECK_FOLIO test and pdfinfo |
| 20 | Fully automated document generation and application-specific style | IN PROGRESS | print-to-PDF, no server renderer |
| 21 | Arabic and English combined text search and filters | VERIFIED | publication test |
| 21 | Personal sitemap host and private exclusion | VERIFIED | extracted smoke and privacy test |
| 21 | Dynamic robots, meta, OG, canonical, language links, profile and work schemas and breadcrumbs | IMPLEMENTED | templates |
| 21 | Search scale, full structured data and per-page social images | IN PROGRESS | generic image, schema review pending |
| 22 | Owner restrictions, private access, escaped text, malicious file and URL rejection | VERIFIED | personal suite |
| 22 | Fortify, verified role, CSP, CSRF, throttling, audit, password change and console recovery | IMPLEMENTED | existing middleware and new commands |
| 22 | MFA, passkeys, recovery, log redaction, rate limits and cross-host tests | IN PROGRESS | dedicated staging review required |
| 23 | All requested resolutions in both directions without horizontal overflow | VERIFIED | visual.cjs |
| 23 | Mobile Lighthouse targets on local home | VERIFIED | lighthouse.json |
| 23 | Touch, zoom, lazy images, reduced motion, assistive technologies and full WCAG review | IN PROGRESS | manual devices and independent audit pending |
| 24 | Actual screenshots and seven geometry comparisons | VERIFIED | screens/geometry.json and iteration.jpg |
| 24 | Pixel overlay against original and masked visual regression | BLOCKED | original source not on filesystem |
| 25 | Composer, npm ci, PHP suites, lint, types, security gate, manifest and build | VERIFIED | HANDOFF commands |
| 25 | Corporate browser scenarios including login, owner and redirects | VERIFIED | initial run and TLS follow-up |
| 25 | Clean repository-wide format check | BLOCKED | 46 unchanged files flagged |
| 25 | Full feature coverage, upgrades and restore on MySQL | IN PROGRESS | SQLite checks only |
| 26 | Independent ZIP, fresh installation smoke, repeated migration, health, cached views and SHA-256 download check | VERIFIED | release notes |
| 26 | Installation, cPanel split, Debian, update, backup and rollback instructions | IMPLEMENTED | DEPLOYMENT |
| 26 | Live host compatibility and launch | BLOCKED | no approval, no deployment |
| 27 | Eight named documents, acceptance ledger and handoff notes | IMPLEMENTED | docs/personal-site |
| 28 | Arabic delivery report with links, evidence, remaining work and readiness | IMPLEMENTED | PR and handoff |
