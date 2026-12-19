#!/usr/bin/env bash
# Disposable RC6.4.1 installation. A fresh, empty MariaDB test database is optional.
set -euo pipefail
umask 077
repo=$PWD
old=$(realpath "${1:?RC6.4.1 zip required}")
artifacts=$(realpath "${2:?RC6.4.2 signed artifact directory required}")
test "$(basename "$old")" = NEXVARY-ME-1.0.0-rc.6.41.zip
python3 scripts/verify-personal-signature.py "$(dirname "$old")" 1.0.0-rc.6.41 dcacfd6d5408b226c94dcb08a482045cf8bd25edab0f5124b952081ceb44e079
python3 scripts/verify-personal-signature.py "$artifacts" 1.0.0-rc.6.42 "${3:?Reviewed RC6.4.2 manifest SHA-256 required}"
export RC642_ZIP_SHA=$(sha256sum "$artifacts/NEXVARY-ME-1.0.0-rc.6.42.zip" | cut -d' ' -f1)
root=$(mktemp -d "/tmp/personal-rc642.XXXXXXXX")
echo "$root"
unzip -q "$old" -d "$root"
mkdir "$root/me-releases" "$root/hook"
# Ephemeral backup encryption only. Publisher verification uses the permanent pin below.
openssl rand 48 >"$root/me-backup.key"
cp "$artifacts"/NEXVARY-ME-1.0.0-rc.6.42.{zip,json,files.json,sig} "$root/me-releases/"
python3 scripts/personal-manifest.py "$artifacts" "$(python3 -c 'import sys,json;print(json.load(open(sys.argv[1]))["source"])' "$artifacts/NEXVARY-ME-1.0.0-rc.6.42.json")" --verify
printf '%s' 1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7 > "$root/me-trust.pub"
cd "$root/nexvary_me"
cp .env.personal.example .env
if [[ ${DB_CONNECTION:-sqlite} == sqlite ]];then
 export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/fixture.sqlite"
 touch "$DB_DATABASE"
else
 [[ "$DB_DATABASE" == rc642_upgrade* ]]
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
$version = '1.0.0-rc.6.42';
$errors = [];
$catalog = PersonalRelease::catalog($root, $errors);
// RC6.4.1 correctly ignores inventory aliases; require one eligible update.
if (PersonalRelease::VERSION !== '1.0.0-rc.6.41'
    || array_keys(array_filter($catalog)) !== [$version]
    || $catalog[$version]['sha256'] !== getenv('RC642_ZIP_SHA')
    || $errors !== []) throw new RuntimeException('Catalog expectation failed: '.json_encode(['keys'=>array_keys($catalog),'errors'=>$errors]));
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
echo "RC6.4.1 catalog and ZIP tamper rejection passed\n";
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
 $custom=DB::table('content_blocks')->where('key','me.memberships.region')->where('locale','en')->first();
 $body=json_decode($custom->body,true,16,JSON_THROW_ON_ERROR);
 $body['summary']='Custom editorial summary preserved.';
 DB::table('content_blocks')->where('id',$custom->id)->update(['body'=>json_encode($body,JSON_THROW_ON_ERROR)]);
 $password=bin2hex(random_bytes(20));
 $user=App\Models\User::create(['email'=>'fixture@example.test','name'=>'Fixture','role'=>'owner','is_admin'=>true,'password'=>$password]);
 DB::table('passkeys')->insert(['user_id'=>$user->id,'name'=>'Fixture','credential_id'=>'test-only','credential'=>'{}']);
 $version='1.0.0-rc.6.42';
 $html=view('personal.updates',['prefix'=>'/secure-control','ar'=>false,'t'=>fn($en,$ar)=>$en])->render();
 if(substr_count($html,'value="update"')!==1 || !str_contains($html,'value="'.$version.'"') || !str_contains($html,getenv('RC642_ZIP_SHA'))) exit(1);
 auth('web')->setUser($user);
 $request=Illuminate\Http\Request::create('/secure-control/security','POST',['current_password'=>$password,'action'=>'update','version'=>$version]);
 $request->setLaravelSession(app('session')->driver());
 $request->setUserResolver(fn()=>$user);
 app(App\Http\Controllers\PersonalSecurityController::class)->security($request);
 $pending=Illuminate\Support\Facades\Storage::disk('local')->json('update-request.json');
 if($pending!==['version'=>$version,'sha256'=>getenv('RC642_ZIP_SHA'),'owner'=>$user->id]) exit(1);
}
$state=[config('app.key'),file_get_contents('storage/app/private/example.txt'),hash_file('sha256','storage/app/private/fixture-media/owner.png'),hash_file('sha256','.env')];
foreach(['users','passkeys','personal_revisions'] as $table) $state[]=DB::table($table)->orderBy('id')->get();
$blocks=DB::table('content_blocks')->orderBy('id')->get();
$state[]=DB::table('migrations')->orderBy('id')->get();
if($argv[1]==='installed'){
 if(!class_exists(App\Support\FullBackup::class) || !app('router')->has('backup.index')) exit(1);
 $errors=[];
 $catalog=App\Support\PersonalRelease::catalog(dirname(getcwd()),$errors);
 if(array_keys($catalog)!==['1.0.0-rc.6.42'] || $errors!==['1.0.0-rc.6.42'=>'version']) exit(1);
}
$state[]=$blocks;
echo hash('sha256',json_encode($state,JSON_THROW_ON_ERROR));
PHP
initial=$(php ../test.php seed)
[[ "$initial" =~ ^[a-f0-9]{64}$ ]]
echo "RC6.4.1 rendered one eligible release and verified the password-gated request"
cd "$root"
verify(){ [[ $(cd nexvary_me && php ../test.php "${1:-check}") == "$initial" ]]; }
update(){ python3 "$repo/scripts/me-update.py" "$root" "$@" --offline; }
export REAL_PHP=$(command -v php)
cat >hook/php <<'EOF'
#!/bin/sh
if [ "$1" = artisan ] && [ "$2" = migrate ];then
 "$REAL_PHP" "$@" || exit 43
 test -s storage/framework/down || exit 42
  "$REAL_PHP" -r 'require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();Illuminate\Support\Facades\DB::table("content_blocks")->where("key","me.memberships.region")->update(["body"=>"{}"]);' || exit 44
 echo 'simulated offline failure' >&2
 exit 41
fi
exec "$REAL_PHP" "$@"
EOF
chmod +x hook/php
if PATH="$root/hook:$PATH" update apply 1.0.0-rc.6.42 >failure 2>&1; then exit 1; fi
grep -q 'simulated offline failure' failure
grep -q '"failed"' me-history.jsonl
verify
echo "Failure rollback passed"
update rehearse 1.0.0-rc.6.42 >rehearsal
verify
echo "Rehearsal passed"
update apply requested >installation
test ! -e nexvary_me/storage/app/private/update-request.json
verify installed
grep -q '"installed"' me-history.jsonl
grep -q '1.0.0-rc.6.42' nexvary_me/app/Support/PersonalRelease.php
test ! -f nexvary_me/storage/framework/down
echo 'after-update' >nexvary_me/storage/app/private/example.txt
update restore "$(head -1 installation)"
verify
grep -q '1.0.0-rc.6.41' nexvary_me/app/Support/PersonalRelease.php
test ! -f nexvary_me/storage/framework/down
echo "Upgrade and explicit rollback passed ($DB_CONNECTION)"
