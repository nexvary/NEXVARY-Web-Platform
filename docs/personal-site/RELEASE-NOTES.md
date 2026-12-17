# NEXVARY ME 1.0.0-rc.3

[Installation ZIP](dist/NEXVARY-ME-1.0.0-rc.3.zip) · [SHA-256](dist/NEXVARY-ME-1.0.0-rc.3.zip.sha256) · [Install, update and roll back](DEPLOYMENT.md)

Runtime source 19679b013025b79c1921c2a4f6d67534496462ce. The private feature branch contains the archive at 00226b5cf040450232fe8f1dd2c154a60d87b55c. A separate shallow Git fetch reproduced the original digest.

```
d450a5fba63163b89a67da6f3d4f72a4b15434b41734a96a5063bd8ac410957d  NEXVARY-ME-1.0.0-rc.3.zip
```

RC3 reduces Latin font transfer to about 79 KB. It includes the RC2 features of reviewed metadata imports, draft-only contributors, authenticator setup and recovery, passkeys, media derivatives, gallery ordering, bilingual verification checks, editable navigation, live preview, guest page totals and a production origin check. The desktop PDF exporter runs separately from a source checkout. No default user, test database, imported research records or local environment file is included.

A new MariaDB database, generated key, PHP 8.4.28, production settings, configuration and Blade caches and repeated migrations passed in an extracted copy. A loopback router supplied the HTTPS flag normally supplied by the web server. The test checked the configured origin, 421 on a corporate hostname, secure host-only session, both homepage languages, login, private portfolio redirect, sitemap and health. An independent RC1 SQLite copy upgraded without changing the content digest. A MariaDB dump restored into an empty database matched the sorted source data digest.

Use an isolated test installation. Hosting, real TLS termination, production SMTP and a live release remain outside these results. No merge or production change was performed.
