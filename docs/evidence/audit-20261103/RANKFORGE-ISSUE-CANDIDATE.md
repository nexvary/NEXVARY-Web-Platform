# RankForge report traceability and canonical/language grouping

Status: UI limitation observed; engine defect NOT established. RankForge source was not reviewed or changed.

Evidence: user video `فحص.mp4`, SHA-256 `3fcd35847986e3b40a1da895323d8b378a3a5e9c83278c3656ea5e13d2cf9d13`, duration 8.40 seconds. First frame shows 50 pages, 50 indexable, 29 issues, 50 schema, crawl limit 50 and depth 5. Later frames repeat `duplicate_title` / `duplicate_description` cards with generic messages; affected URLs are not visible on those cards.

Independent raw HTTP crawl found 42 canonical EN/AR documents, 10 repeated title pairs and 4 repeated description pairs across languages. No repeated titles/descriptions within English-only or Arabic-only groups were found. English aliases `?lang=en` also exist with canonical pointing at the bare English URL. The observed internal graph has 63 distinct path/query destinations (21 paths × bare English, explicit English and Arabic). Discovery reaching the configured 50-entry limit can therefore be legitimate; the video alone does not prove duplicate crawling or an incorrect engine count.

Proposed issue: expose the affected URL group, final URL, canonical URL, language, redirect chain and observed metadata on each duplicate finding. Count unique canonical documents separately from fetched URL aliases. Keep both raw URL duplication and canonical-group findings visible. Explain repeated brand names across valid hreflang siblings, without suppressing real missing translations.

Reproduction fixture for a future RankForge test: `/`, `/?lang=en` canonicalizing to `/`, `/?lang=ar` self-canonical with reciprocal alternates; www redirecting permanently; unrelated pages with identical title as a true-positive control. Expected: aliases, translation metadata gaps and unrelated-page duplication are separate findings, each with actionable URLs.

Do not claim a confirmed RankForge false positive without the exported crawl JSON/CSV and the engine's grouping implementation. No issue was posted and no RankForge code changed.
