<?php

declare(strict_types=1);

use App\Support\BackupDatabase;
use App\Support\FullBackup;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';

[$script, $driver, $socket, $user, $directory] = $argv;
if (! in_array($driver, ['mysql', 'mariadb'], true) || ! is_dir($directory) || ! str_starts_with($socket, $directory.'/')) {
    throw new RuntimeException('Require a private local database fixture');
}
$prefix = 'nexvary_drill_'.bin2hex(random_bytes(5));
$server = new PDO("mysql:unix_socket=$socket;charset=utf8mb4", $user, '');
foreach (['source', 'copy'] as $role) {
    $name = $prefix.'_'.$role;
    $server->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
    $pdo[$role] = new PDO("mysql:unix_socket=$socket;dbname=$name;charset=utf8mb4", $user, '');
    $tools[$role] = new BackupDatabase(['database' => $name, 'driver' => $driver, 'unix_socket' => $socket, 'username' => $user]);
}
$db = $pdo['source'];
$db->query('CREATE TABLE groups_fixture(id INT PRIMARY KEY) ENGINE=InnoDB');
$db->query('INSERT INTO groups_fixture VALUES(1)');
$db->query('CREATE TABLE articles(id INT PRIMARY KEY, parent INT, title VARCHAR(200), INDEX by_title(title), FOREIGN KEY(parent) REFERENCES groups_fixture(id)) ENGINE=InnoDB');
$db->beginTransaction();
$insert = $db->prepare('INSERT INTO articles VALUES (?,1,?)');
for ($i = 0; $i < 25000; $i++) {
    $insert->execute([$i, 'مقالة تجريبية رقم '.$i]);
}
$db->commit();
$file = $directory.'/'.$prefix.'.sql';
$meta = $tools['source']->export($db, $file);
$tools['copy']->rehearse($file, $meta, $pdo['copy']);
assert($pdo['copy']->query('SELECT COUNT(*) FROM articles')->fetchColumn() === 25000);
assert($pdo['copy']->query('SELECT title FROM articles WHERE id=100')->fetchColumn() === 'مقالة تجريبية رقم 100');
assert(count($pdo['copy']->query('SHOW INDEX FROM articles')->fetchAll()) >= 3);
try {
    $pdo['copy']->query("INSERT INTO articles VALUES(25001,2,'bad')");
    throw new LogicException('Lost foreign key');
} catch (PDOException $e) {
    assert((string) $e->getCode() === '23000');
}
echo json_encode($meta)." verified\n";

if (getenv('APP_ENV') === 'testing' && ini_get('zend.assertions') === '1') {
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $root = $directory.'/'.$prefix;
    $base = $root.'/app';
    foreach (['storage/app', 'public', 'vendor'] as $folder) {
        mkdir($base.'/'.$folder, 0700, true);
    }
    $app->setBasePath($base);
    $app->useStoragePath($base.'/storage');
    $app->usePublicPath($base.'/public');
    file_put_contents($root.'/key', random_bytes(48));
    chmod($root.'/key', 0600);
    file_put_contents($base.'/public/index.php', 'fixture');
    file_put_contents($base.'/artisan', 'fixture');
    file_put_contents($base.'/.env', 'FIXTURE=1');
    file_put_contents($base.'/vendor/autoload.php', 'fixture');
    $config = ['driver' => $driver, 'unix_socket' => $socket, 'username' => $user,
        'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'];
    $site = config('nexvary.personal') ? 'me' : 'main';
    $control = 'nexvary_drill_'.$site.'_'.bin2hex(random_bytes(8));
    $server->query("CREATE DATABASE `{$control}` CHARACTER SET utf8mb4");
    config(['database.default' => 'fixture', 'database.connections.fixture' => $config + ['database' => $prefix.'_source'],
        'database.connections.drill' => $config + ['database' => $control], 'backup.drill_connection' => 'drill',
        'backup.key_file' => $root.'/key', 'backup.public_root' => $base.'/public', 'backup.uapi' => null,
        'backup.account.used' => null, 'backup.account.disk_bytes' => null]);
    config(['backup.ephemeral_drill' => true]);
    $manager = new FullBackup;
    $schemas = $server->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
    for ($cycle = 1; $cycle <= 12; $cycle++) {
        $manager->run('create');
        $id = array_key_last($manager->rows());
        $restored = $manager->run('restore', $id);
        assert($restored['database']['sha256'] === $meta['sha256']);
        $manager->run('close-stage', $id);
        $manager->run('unpin', $id);
        assert(count($manager->rows()) === min(2, $cycle));
        assert($server->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN) === $schemas);
    }
    // Cut only this test process's fixture connection on its private socket.
    $prior = $manager->rows();
    $source = $app['db']->connection('fixture')->getPdo();
    assert($source->query('SELECT DATABASE()')->fetchColumn() === $prefix.'_source');
    $connectionId = (int) $source->query('SELECT CONNECTION_ID()')->fetchColumn();
    $server->query("KILL CONNECTION $connectionId");
    try {
        $manager->run('create');
        throw new LogicException('Disconnected source was accepted');
    } catch (PDOException $failure) {
        assert(in_array((int) $failure->errorInfo[1], [2006, 2013, 4031], true));
    }
    $app['db']->purge('fixture');
    assert($manager->rows() === $prior);
    foreach ($prior as $id => $row) {
        $manager->run('verify', $id);
        $restored = $manager->run('restore', $id);
        assert($restored['database']['sha256'] === $meta['sha256']);
        $manager->run('close-stage', $id);
    }
    echo "Source connection loss preserved and restored both archives\n";
    $server->query("CREATE TABLE `$control`.unknown_data(id INT)");
    try {
        $manager->run('create');
        throw new LogicException('Nonempty schema reused');
    } catch (RuntimeException $e) {
        assert(str_contains($e->getMessage(), 'empty isolated'));
    }
    assert(count($manager->rows()) === 2);
    assert($server->query("SHOW TABLES FROM `$control`")->fetchColumn() === 'unknown_data');
    echo "$site $driver: 12 independent trials and recoveries passed\n";
    echo "Full SQL archive, recovery and nonempty schema refusal passed\n";
}
