<?php

return [
    'class' => 'yii\db\Connection',
    'dsn' => 'mysql:host=localhost;dbname=ryahovsky_uk;charset=utf8mb4',
    'username' => 'ryahovsky_uk',
    'password' => getenv('DISPATCHER_DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
];
