# Personal release candidate · deployment runbook

No live deployment is authorized. Use an isolated staging account first. This package does not install through a web setup script.

## Build and verify

Use Linux with PHP 8.3+ (tested locally with 8.4), Composer 2, Node 24, zip, git, Python 3, PHP extensions mbstring, fileinfo, PDO MySQL, OpenSSL, XML, cURL, ZIP and GD. Use a clean checkout of this branch. Run `npm ci && npm run build && bash scripts/build-personal.sh`. Verify with `sha256sum -c NEXVARY-ME-1.0.0-rc.2.zip.sha256`. The script stages only tracked runtime sources, compiled assets and production dependencies. Its temporary stage contains another copy of the runtime.

## cPanel

Use a separate account and database user with access only to a new personal database. Extract outside every public root. Set only the personal vhost document root to the extracted public_html directory, with nexvary_me as its sibling. Never combine this public_html with the corporate account. Require HTTPS. Deny alternate hostnames. Use PHP-FPM and enable Apache rewrite. Ensure only the personal PHP user can write storage and bootstrap/cache, no world-writable paths. PHP CLI must match the web version.

Inside nexvary_me, copy .env.personal.example to .env (permissions 0600), set a fresh DB name, user and password, confirm APP_URL and personal mode. Mail is disabled by default. Configure a separate SMTP identity before enabling replies. Never reuse any other application's secrets. On an approved new installation only run

```sh
php artisan key:generate --force
php artisan migrate --force
php artisan personal:init
php artisan personal:owner
php artisan config:cache
php artisan view:cache
```

Visit /health and check mode=personal, /?lang=en, /?lang=ar, /secure-access/login and /secure-control. Check /portfolio/bahrain redirects guests and /api/deployments/publish is absent. Validate CSP, host-only session cookie, mailbox, DNS and TLS independently before opening traffic. A fresh installation requires shell access or an equivalent private command runner.

## Debian with Nginx

Use a dedicated Unix user, a dedicated FPM pool and a separate directory such as /srv/me/current. Extract the same archive. Use the commands above. Configure the HTTPS vhost with its own certificate and the following locations. Substitute the actual pool socket. Keep the default vhost closed.

```nginx
server_name me.nexvary.com;
root /srv/me/current/public_html;
index index.php;
client_max_body_size 22m;
location / { try_files $uri $uri/ /index.php?$query_string; }
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
    fastcgi_param HTTPS on;
    fastcgi_pass unix:/run/php/me.sock;
}
location ~ \.php { return 404; }
location ~ /\. { deny all; }
```

## Backup, updates and rollback

Daily and before upgrades, capture an encrypted full MySQL dump in a consistent transaction, private storage, release hash and separately escrowed .env. Store outside the web root on a different account. Test restoration on an isolated host. For small libraries, `php artisan personal:backup` additionally writes an authenticated encrypted snapshot to storage/app/private/archives. Restore that file with the same personal APP_KEY into a fresh migrated instance **before** personal:init using `php artisan personal:restore archives/<name>.enc`. It restores content, revisions, contacts and media only. It holds media in memory. Use full backups for large libraries, users, passkeys and audit records.

Reconcile upstream commits in a separate review branch. Run both suites. Build a new release in a sibling directory, preserve the existing personal environment, key and private storage, test migrations on a restored copy, then use maintenance mode and an atomic release switch after approval. Do not run key:generate or personal:init on updates. Rebuild config and view caches, restart the dedicated pool and repeat health checks. For rollback, restore the matching previous code, database and media snapshot together before reopening traffic. Never run migrate:fresh on an existing installation.

Owner recovery from a trusted shell uses `php artisan personal:recover owner@example.org` with a hidden password prompt. It revokes database sessions and remember tokens and preserves MFA. Keep recovery codes offline.

## Review and portfolio export

The production app requires an exact HTTPS origin matching APP_URL even for dynamic health checks. Pass HTTPS from the trusted vhost to PHP. Never trust client-supplied forwarded headers. After installation review private profile identifiers, translations, verification evidence and image rights. Run `php artisan help personal:research-drafts` to review optional import syntax. Check each DOI and author before publication.

For automated bilingual A4 export, use the source checkout on a trusted workstation with Node and Playwright Chromium installed. Select published entries in the private portfolio editor first. Run `node scripts/export-personal.cjs bahrain` after an authorized deployment. Complete login and MFA in the browser. The script saves en.pdf and ar.pdf under a new private subdirectory of artifacts. Review every link and page before sharing. The separate --local-test option is restricted to a disposable localhost fixture. Never supply production credentials to that fixture.
