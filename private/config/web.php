<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

return [
    'id' => 'arm-dispatcher-uk',
    'name' => 'АРМ диспетчера жилищной управляющей компании',
    'basePath' => dirname(__DIR__),
    'runtimePath' => dirname(__DIR__) . '/runtime',
    'vendorPath' => dirname(__DIR__) . '/vendor',
    'timeZone' => 'Europe/Moscow',
    'language' => 'ru-RU',
    'bootstrap' => ['log'],
    'aliases' => [
        '@webroot' => dirname(__DIR__, 2) . '/public_html',
        '@web' => '',
        '@vendor' => dirname(__DIR__) . '/vendor',
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            'enableCookieValidation' => false,
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'response' => [
            'format' => 'json',
            'charset' => 'UTF-8',
            'formatters' => [
                'json' => [
                    'class' => 'yii\web\JsonResponseFormatter',
                    'encodeOptions' => JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                ],
            ],
        ],
        'errorHandler' => [
            'class' => 'app\components\ApiErrorHandler',
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'log' => [
            'traceLevel' => 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    'logVars' => [],
                    'logFile' => '@runtime/logs/app.log',
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                '' => 'site/index',

                'POST register' => 'auth/register',
                'POST login' => 'auth/login',
                'POST logout' => 'auth/logout',
                'GET appeals/summary' => 'appeals/summary',
                'GET appeals/<id:\d+>/history' => 'appeals/history',

                'GET houses' => 'houses/index',
                'POST houses' => 'houses/create',
                'GET houses/<id:\d+>' => 'houses/view',
                'PUT,PATCH houses/<id:\d+>' => 'houses/update',
                'DELETE houses/<id:\d+>' => 'houses/delete',

                'GET appeal-types' => 'appeal-types/index',

                'GET executors' => 'executors/index',
                'GET executors/<id:\d+>' => 'executors/view',
                'POST executors' => 'executors/create',
                'PUT,PATCH executors/<id:\d+>' => 'executors/update',
                'DELETE executors/<id:\d+>' => 'executors/delete',

                'GET appeals' => 'appeals/index',
                'POST appeals' => 'appeals/create',
                'PATCH appeals/<id:\d+>/confirm' => 'appeals/confirm',
                'PATCH appeals/<id:\d+>/return' => 'appeals/return',
                'PATCH appeals/<id:\d+>/status' => 'appeals/status',
                'PATCH appeals/<id:\d+>/assign' => 'appeals/assign',
                'GET appeals/<id:\d+>' => 'appeals/view',
                'PUT,PATCH appeals/<id:\d+>' => 'appeals/update',
                'DELETE appeals/<id:\d+>' => 'appeals/delete',

                'GET admin/appeals' => 'admin-appeals/index',
                'PATCH admin/appeals/<id:\d+>' => 'admin-appeals/update',

                'POST users' => 'auth/staff',
                'GET users' => 'users/index',
                'GET users/<id:\d+>' => 'users/view',
                'PATCH users/<id:\d+>' => 'users/update',
                'DELETE users/<id:\d+>' => 'users/delete',

                'OPTIONS <path:.+>' => 'site/options',
            ],
        ],
    ],
    'params' => $params,
];
