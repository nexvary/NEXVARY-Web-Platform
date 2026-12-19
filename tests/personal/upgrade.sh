#!/usr/bin/env bash
# Disposable RC6.2 installation. A fresh, empty MariaDB test database is optional.
set -euo pipefail
umask 077
repo=$PWD
old=$(realpath "${1:?RC6.2 zip required}")
artifacts=$(realpath "${2:?RC6.3 signed artifact directory required}")
test "$(basename "$old")" = NEXVARY-ME-1.0.0-rc.6.2.zip
python3 scripts/verify-personal-signature.py "$(dirname "$old")" 1.0.0-rc.6.2 c26e8bd47e37de7185601b52a0af9393f2c912466a30e0c1921b93c88a6bde73
python3 scripts/verify-personal-signature.py "$artifacts" 1.0.0-rc.6.3 "${3:?Reviewed RC6.3 manifest SHA-256 required}"
root=$(mktemp -d "/tmp/personal-rc63.XXXXXXXX")
echo "$root"
unzip -q "$old" -d "$root"
mkdir "$root/me-releases" "$root/hook"
cp "$artifacts"/NEXVARY-ME-1.0.0-rc.6.3.{zip,json,files.json,sig} "$root/me-releases/"
python3 scripts/personal-manifest.py "$artifacts" "$(python3 -c 'import sys,json;print(json.load(open(sys.argv[1]))["source"])' "$artifacts/NEXVARY-ME-1.0.0-rc.6.3.json")" --verify
printf '%s' 1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7 > "$root/me-trust.pub"
cd "$root/nexvary_me"
cp .env.personal.example .env
if [[ ${DB_CONNECTION:-sqlite} == sqlite ]];then
 export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/fixture.sqlite"
 touch "$DB_DATABASE"
else
 [[ "$DB_DATABASE" == rc63_upgrade* ]]
 client=$(command -v mariadb || command -v mysql)
 [[ $("$client" --no-defaults -u "$DB_USERNAME" -S "$DB_SOCKET" "$DB_DATABASE" -NBe 'show tables' | wc -l) == 0 ]]
fi
php artisan key:generate --force
php artisan migrate --force >"$root/migrate"
php artisan personal:init
php artisan personal:showcase
php <<'CHECK'
<?php
require 'vendor/autoload.php';
use App\Support\PersonalRelease;
$root = dirname(getcwd());
$version = '1.0.0-rc.6.3';
$catalog = PersonalRelease::catalog($root, $errors);
// RC6.2 also enumerates the adjacent .files.json as a version and rejects it.
// Require exactly one eligible update and reject any other error.
if (PersonalRelease::VERSION !== '1.0.0-rc.6.2'
    || array_keys(array_filter($catalog)) !== [$version]
    || $catalog[$version]['sha256'] !== 'e8e7f84fd08c65a2608a94dbaf6d77d7696aa13b161214fd19ef3096b3c92fc5'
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
echo "RC6.2 catalog and ZIP tamper rejection passed\n";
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
 $password=bin2hex(random_bytes(20));
 $user=App\Models\User::create(['email'=>'fixture@example.test','name'=>'Fixture','role'=>'owner','is_admin'=>true,'password'=>$password]);
 DB::table('passkeys')->insert(['user_id'=>$user->id,'name'=>'Fixture','credential_id'=>'test-only','credential'=>'{}']);
 $version='1.0.0-rc.6.3';
 $html=view('personal.updates',['prefix'=>'/secure-control','ar'=>false,'t'=>fn($en,$ar)=>$en])->render();
 if(substr_count($html,'value="update"')!==1 || !str_contains($html,'value="'.$version.'"') || !str_contains($html,'e8e7f84fd08c65a2608a94dbaf6d77d7696aa13b161214fd19ef3096b3c92fc5')) exit(1);
 auth('web')->setUser($user);
 $request=Illuminate\Http\Request::create('/secure-control/security','POST',['current_password'=>$password,'action'=>'update','version'=>$version]);
 $request->setLaravelSession(app('session')->driver());
 $request->setUserResolver(fn()=>$user);
 app(App\Http\Controllers\PersonalSecurityController::class)->security($request);
 $pending=Illuminate\Support\Facades\Storage::disk('local')->json('update-request.json');
 if($pending!==['version'=>$version,'sha256'=>'e8e7f84fd08c65a2608a94dbaf6d77d7696aa13b161214fd19ef3096b3c92fc5','owner'=>$user->id]) exit(1);
}
$state=[config('app.key'),file_get_contents('storage/app/private/example.txt'),hash_file('sha256','storage/app/private/fixture-media/owner.png'),hash_file('sha256','.env')];
foreach(['users','passkeys'] as $table) $state[]=DB::table($table)->orderBy('id')->get();
$blocks=DB::table('content_blocks')->orderBy('id')->get();
if($argv[1]==='installed'){
 $new=json_decode(file_get_contents('database/personal/rc63.json'),true,16,JSON_THROW_ON_ERROR);
 // The RC6.2 showcase already includes fusion. Preserve both original rows in the comparison.
 $previous=json_decode(file_get_contents('database/personal/collection.json'),true,16,JSON_THROW_ON_ERROR);
 if(array_keys(array_intersect_key($new,$previous))!==['me.areas.fusion']) exit(1);
 $new=array_diff_key($new,$previous);
 $added=$blocks->whereIn('key',array_keys($new));
 if($added->count()!==2*count($new)) exit(1);
 if($added->pluck('key')->unique()->count()!==count($new)) exit(1);
 $blocks=$blocks->whereNotIn('key',array_keys($new))->values();
 $details=json_decode(file_get_contents('database/personal/project-details.json'),true,16,JSON_THROW_ON_ERROR);
 $details['research.zenodo-24525493']=array_fill_keys(['en','ar'],['secondary'=>'fusion']);
 foreach($blocks->whereIn('key',array_keys($details)) as $row){
  $data=json_decode($row->body,true,16,JSON_THROW_ON_ERROR);
  foreach($details[$row->key][$row->locale] as $field=>$expected){
    if(($data[$field]??null)!==$expected) exit(1);
    unset($data[$field]);
  }
  $row->body=json_encode($data,JSON_THROW_ON_ERROR);
 }
 $catalog=App\Support\PersonalRelease::catalog(dirname(getcwd()),$errors);
 if(array_keys($catalog)!==['1.0.0-rc.6.3'] || $errors!==['1.0.0-rc.6.3'=>'version']) exit(1);
 $public=App\Support\PersonalCatalog::localized(App\Support\PersonalCatalog::records());
 foreach(['research'=>17,'news'=>5,'memberships'=>1,'projects'=>6] as $kind=>$count){
   if($public->where('kind',$kind)->count()!==$count) exit(1);
 }
}
foreach($blocks as $row) $row->body=json_decode($row->body,true,16,JSON_THROW_ON_ERROR);
$state[]=$blocks;
echo hash('sha256',json_encode($state,JSON_THROW_ON_ERROR));
PHP
initial=$(php ../test.php seed)
[[ "$initial" =~ ^[a-f0-9]{64}$ ]]
echo "RC6.2 rendered one eligible release and verified the password-gated request"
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
if PATH="$root/hook:$PATH" update apply 1.0.0-rc.6.3 >failure 2>&1; then exit 1; fi
grep -q 'simulated offline failure' failure
grep -q '"failed"' me-history.jsonl
verify
echo "Failure rollback passed"
update rehearse 1.0.0-rc.6.3 >rehearsal
verify
echo "Rehearsal passed"
update apply requested >installation
test ! -e nexvary_me/storage/app/private/update-request.json
verify installed
grep -q '"installed"' me-history.jsonl
grep -q '1.0.0-rc.6.3' nexvary_me/app/Support/PersonalRelease.php
test ! -f nexvary_me/storage/framework/down
echo 'after-update' >nexvary_me/storage/app/private/example.txt
update restore "$(head -1 installation)"
verify
grep -q '1.0.0-rc.6.2' nexvary_me/app/Support/PersonalRelease.php
test ! -f nexvary_me/storage/framework/down
echo "Upgrade and explicit rollback passed ($DB_CONNECTION)"
