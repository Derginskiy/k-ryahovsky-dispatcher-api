<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404); exit;}
date_default_timezone_set('Europe/Moscow');
require __DIR__.'/vendor/autoload.php';
require __DIR__.'/vendor/yiisoft/yii2/Yii.php';
$cfg = require __DIR__.'/config/db.php';
$db = new PDO($cfg['dsn'], $cfg['username'], $cfg['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if ($db->query('SHOW TABLES')->fetchColumn()!==false) {
    throw new RuntimeException('Выберите пустую БД. Для версии 1.0 используйте sql/upgrade.sql.');
}
$admin=getenv('UK_ADMIN_PASSWORD');
$dispatcher=getenv('UK_DISPATCHER_PASSWORD');
foreach ([$admin,$dispatcher] as $pass) {
    if (!$pass || !preg_match('/^(?=.*[a-zA-Z])(?=.*\d).{12,72}$/D',$pass)) {
        throw new RuntimeException('Укажите UK_ADMIN_PASSWORD и UK_DISPATCHER_PASSWORD. От 12 до 72 байт, латинские буквы и цифры.');
    }
}
if ($admin===$dispatcher) throw new RuntimeException('Пароли должны различаться');
foreach (['schema','seed'] as $name) {
    foreach (explode(';',file_get_contents(__DIR__."/sql/$name.sql")) as $stmt) {
        if (trim($stmt)!=='') $db->exec($stmt);
    }
}
$db->beginTransaction();
$insert=$db->prepare('INSERT INTO users(first_name,last_name,phone,position,role,password_hash,is_blocked,created_at) VALUES(?,?,?,?,?,?,0,?)');
$security=new yii\base\Security();
foreach ([['+79990000001','admin',$admin],['+79990000002','dispatcher',$dispatcher]] as [$phone,$role,$pass]) {
    $insert->execute(['Учебный','Сотрудник',$phone,$role,$role,$security->generatePasswordHash($pass),date('Y-m-d H:i:s')]);
}
$db->commit();
echo "База подготовлена.\n";
