#!/usr/bin/env bash
# Disposable RC6.1 installation. A fresh, empty MariaDB test database is optional.
set -euo pipefail
umask 077
repo=$PWD
old=$(realpath "${1:?RC6.1 zip required}")
artifacts=$(realpath "${2:?RC6.2 signed artifact directory required}")
test "$(basename "$old")" = NEXVARY-ME-1.0.0-rc.6.1.zip
python3 scripts/verify-personal-signature.py "$(dirname "$old")" 1.0.0-rc.6.1 58a53f99250fbbc6b98d4aa9e249d169817e9c4da134478a2cb117d958858619
python3 scripts/verify-personal-signature.py "$artifacts" 1.0.0-rc.6.2 "${3:?Reviewed RC6.2 manifest SHA-256 required}"
root=$(mktemp -d "/tmp/personal-rc62.XXXXXXXX")
echo "$root"
unzip -q "$old" -d "$root"
mkdir "$root/me-releases" "$root/hook"
cp "$artifacts"/NEXVARY-ME-1.0.0-rc.6.2.{zip,json,files.json,sig} "$root/me-releases/"
python3 scripts/personal-manifest.py "$artifacts" "$(python3 -c 'import sys,json;print(json.load(open(sys.argv[1]))["source"])' "$artifacts/NEXVARY-ME-1.0.0-rc.6.2.json")" --verify
printf '%s' 1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7 > "$root/me-trust.pub"
cd "$root/nexvary_me"
cp .env.personal.example .env
if [[ ${DB_CONNECTION:-sqlite} == sqlite ]];then
 export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/fixture.sqlite"
 touch "$DB_DATABASE"
else
 [[ "$DB_DATABASE" == rc62_upgrade* ]]
 client=$(command -v mariadb || command -v mysql)
 [[ $("$client" --no-defaults -u "$DB_USERNAME" -S "$DB_SOCKET" "$DB_DATABASE" -NBe 'show tables' | wc -l) == 0 ]]
fi
php artisan key:generate --force
php artisan migrate --force >"$root/migrate"
php artisan personal:init
php <<'CHECK'
<?php
require 'vendor/autoload.php';
use App\Support\PersonalRelease;
$root = dirname(getcwd());
$version = '1.0.0-rc.6.2';
$catalog = PersonalRelease::catalog($root, $errors);
// RC6.1 also enumerates the adjacent .files.json as a version and rejects it.
// Require exactly one eligible update and reject any other error.
if (PersonalRelease::VERSION !== '1.0.0-rc.6.1'
    || array_keys(array_filter($catalog)) !== [$version]
    || $catalog[$version]['sha256'] !== 'f2611c1c365d738c87a79a7cb78a1cb4a327c3fa9653dda240f7f3e52cc1f6e4'
    || $errors !== [$version.'.files' => 'version']) exit(1);
$file = $root.'/me-releases/NEXVARY-ME-'.$version.'.zip';
$length = filesize($file);
file_put_contents($file, 'tamper', FILE_APPEND);
try {
    PersonalRelease::verify($root, $version, PersonalRelease::VERSION);
    throw new Exception('Tampered ZIP accepted');
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'checksum') throw $e;
} finally {
    $handle = fopen($file, 'r+b');
    if (!ftruncate($handle, $length)) throw new Exception('Fixture restore failed');
    fclose($handle);
}
echo "RC6.1 catalog and ZIP tamper rejection passed\n";
CHECK
php artisan config:cache
echo 'local-only-test' >storage/app/private/example.txt
mkdir -p storage/app/private/fixture-media
cp ../public_html/assets/personal/cx.png storage/app/private/fixture-media/owner.png
cat >"$root/test.php" <<'PHP'
<?php
require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if($argv[1]==='seed'){
 App\Support\PersonalCatalog::write('research.local-check', ['en'=>['title'=>'Test research'], 'ar'=>['title'=>'بحث اختباري']], 'draft', 2, false);
 App\Support\PersonalCatalog::write('me.projects.local-check', ['en'=>['title'=>'Test project','version'=>'0.1']], 'draft', 2, false);
 $user=App\Models\User::create(['email'=>'fixture@example.test','name'=>'Fixture','role'=>'owner','is_admin'=>true,'password'=>bin2hex(random_bytes(20))]);
 DB::table('passkeys')->insert(['user_id'=>$user->id,'name'=>'Fixture','credential_id'=>'test-only','credential'=>'{}']);
}
$state=[config('app.key'),file_get_contents('storage/app/private/example.txt'),hash_file('sha256','storage/app/private/fixture-media/owner.png'),hash_file('sha256','.env')];
foreach(['users','passkeys'] as $table) $state[]=DB::table($table)->orderBy('id')->get();
$blocks=DB::table('content_blocks')->orderBy('id')->get();
if($argv[1]==='installed'){
 $new=json_decode(file_get_contents('database/personal/collection.json'),true,16,JSON_THROW_ON_ERROR);
 $added=$blocks->whereIn('key',array_keys($new));
 if($added->count()!==2*count($new)) exit(1);
 $blocks=$blocks->whereNotIn('key',array_keys($new))->values();
 foreach($blocks->where('key','me.site.home') as $row){
  $data=json_decode($row->body,true);
  if($data['summary']!==($row->locale==='en'?'Founder of Nexvary Inc.':'مؤسس شركة Nexvary Inc.')) exit(1);
  $data['summary']=$row->locale==='en'?'Founder | Systems Engineer | Researcher':'مؤسس شركة | مهندس نظم | باحث';
  $row->body=json_encode($data);
 }
}
$state[]=$blocks;
echo hash('sha256',json_encode($state,JSON_THROW_ON_ERROR));
PHP
initial=$(php ../test.php seed)
cd "$root"
verify(){ [[ $(cd nexvary_me && php ../test.php "${1:-check}") == "$initial" ]]; }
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
if PATH="$root/hook:$PATH" update apply 1.0.0-rc.6.2 >failure 2>&1; then exit 1; fi
grep -q 'simulated offline failure' failure
grep -q '"failed"' me-history.jsonl
verify
echo "Failure rollback passed"
update rehearse 1.0.0-rc.6.2 >rehearsal
verify
echo "Rehearsal passed"
update apply 1.0.0-rc.6.2 >installation
verify installed
grep -q '"installed"' me-history.jsonl
grep -q '1.0.0-rc.6.2' nexvary_me/app/Support/PersonalRelease.php
test ! -f nexvary_me/storage/framework/down
echo 'after-update' >nexvary_me/storage/app/private/example.txt
update restore "$(head -1 installation)"
verify
grep -q '1.0.0-rc.6.1' nexvary_me/app/Support/PersonalRelease.php
test ! -f nexvary_me/storage/framework/down
echo "Upgrade and explicit rollback passed ($DB_CONNECTION)"
