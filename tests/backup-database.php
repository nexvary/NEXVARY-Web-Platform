<?php

declare(strict_types=1);

use App\Support\BackupDatabase;

require __DIR__.'/../vendor/autoload.php';

[$script, $driver, $socket, $user, $directory] = $argv;
if (! in_array($driver, ['mysql', 'mariadb'], true) || ! is_dir($directory) || ! str_starts_with($socket, $directory.'/')) {
    throw new RuntimeException('Require a private local database fixture');
}
$prefix = 'nexvary_drill_'.bin2hex(random_bytes(5));
$server = new PDO("mysql:unix_socket=$socket;charset=utf8mb4", $user, '');
foreach (['source', 'copy'] as $role) {
    $name = $prefix.'_'.$role;
    $server->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
    $pdo[$role] = new PDO("mysql:unix_socket=$socket;dbname=$name;charset=utf8mb4", $user, '');
    $tools[$role] = new BackupDatabase(['database' => $name, 'driver' => $driver, 'unix_socket' => $socket, 'username' => $user]);
}
$db = $pdo['source'];
$db->exec('CREATE TABLE groups_fixture(id INT PRIMARY KEY) ENGINE=InnoDB');
$db->exec('INSERT INTO groups_fixture VALUES(1)');
$db->exec('CREATE TABLE articles(id INT PRIMARY KEY, parent INT, title VARCHAR(200), INDEX by_title(title), FOREIGN KEY(parent) REFERENCES groups_fixture(id)) ENGINE=InnoDB');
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
    $pdo['copy']->exec("INSERT INTO articles VALUES(25001,2,'bad')");
    throw new LogicException('Lost foreign key');
} catch (PDOException $e) {
    assert((string) $e->getCode() === '23000');
}
echo json_encode($meta)." verified\n";
