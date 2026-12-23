<?php

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', '0');

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'prod');

require dirname(__DIR__) . '/private/vendor/autoload.php';
require dirname(__DIR__) . '/private/vendor/yiisoft/yii2/Yii.php';

$config = require dirname(__DIR__) . '/private/config/web.php';

(new yii\web\Application($config))->run();
