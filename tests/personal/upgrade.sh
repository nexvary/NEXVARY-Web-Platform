#!/usr/bin/env bash
# Disposable RC5 installation. A fresh, empty MariaDB test database is optional.
set -euo pipefail
umask 077
repo=$PWD
old=$(realpath "${1:?RC5 zip required}")
artifacts=$(realpath "${2:?RC6 artifact directory required}")
root=$(mktemp -d "/tmp/personal-rc6.XXXXXXXX")
echo "$root"
unzip -q "$old" -d "$root"
mkdir "$root/me-releases" "$root/hook"
cp "$artifacts"/NEXVARY-ME-1.0.0-rc.6.{zip,json,files.json} "$root/me-releases/"
python3 scripts/personal-manifest.py "$artifacts" "$(python3 -c 'import sys,json;print(json.load(open(sys.argv[1]))["source"])' "$artifacts/NEXVARY-ME-1.0.0-rc.6.json")" --verify
php tests/personal/fixture-sign.php "$root"
cd "$root/nexvary_me"
cp .env.personal.example .env
if [[ ${DB_CONNECTION:-sqlite} == sqlite ]];then
 export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/fixture.sqlite"
 touch "$DB_DATABASE"
else
 [[ "$DB_DATABASE" == rc6_upgrade* ]]
 [[ $(mariadb --no-defaults -u "$DB_USERNAME" -S "$DB_SOCKET" "$DB_DATABASE" -NBe 'show tables' | wc -l) == 0 ]]
fi
php artisan key:generate --force
php artisan migrate --force >"$root/migrate"
php artisan personal:init
php artisan config:cache
echo 'local-only-test' >storage/app/private/example.txt
cat >"$root/test.php" <<'PHP'
<?php
require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if($argv[1]==='seed'){
 $user=App\Models\User::create(['email'=>'fixture@example.test','name'=>'Fixture','role'=>'owner','is_admin'=>true,'password'=>bin2hex(random_bytes(20))]);
 DB::table('passkeys')->insert(['user_id'=>$user->id,'name'=>'Fixture','credential_id'=>'test-only','credential'=>'{}']);
}
$state=[config('app.key'),file_get_contents('storage/app/private/example.txt')];
foreach(['users','content_blocks','passkeys'] as $table) $state[]=DB::table($table)->orderBy('id')->get();
echo hash('sha256',json_encode($state,JSON_THROW_ON_ERROR));
PHP
initial=$(php ../test.php seed)
cd "$root"
verify(){ [[ $(cd nexvary_me && php ../test.php check) == "$initial" ]]; }
update(){ python3 "$repo/scripts/me-update.py" "$root" "$@" --offline; }
export REAL_PHP=$(command -v php)
cat >hook/php <<'EOF'
#!/bin/sh
if [ "$1" = artisan ] && [ "$2" = view:cache ];then
 test -s storage/framework/down || exit 42
 echo 'simulated offline failure' >&2
 exit 41
fi
exec "$REAL_PHP" "$@"
EOF
chmod +x hook/php
if PATH="$root/hook:$PATH" update apply 1.0.0-rc.6 >failure 2>&1; then exit 1; fi
grep -q 'simulated offline failure' failure
grep -q '"failed"' me-history.jsonl
verify
echo "Failure rollback passed"
update rehearse 1.0.0-rc.6 >rehearsal
verify
echo "Rehearsal passed"
update apply 1.0.0-rc.6 >installation
verify
grep -q '"installed"' me-history.jsonl
grep -q '1.0.0-rc.6' nexvary_me/app/Support/PersonalRelease.php
test ! -f nexvary_me/storage/framework/down
echo 'after-update' >nexvary_me/storage/app/private/example.txt
update restore "$(head -1 installation)"
verify
grep -q '1.0.0-rc.5' nexvary_me/app/Support/PersonalRelease.php
test ! -f nexvary_me/storage/framework/down
echo "Upgrade and explicit rollback passed ($DB_CONNECTION)"
