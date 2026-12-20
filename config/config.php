<?php

declare(strict_types=1);

return [
    'app_name' => 'Comercial & NF-e Tocantins',
    'timezone' => 'America/Araguaina', // Horário oficial do Tocantins (BRT -03:00 sem horário de verão)
    'db' => [
        'host' => getenv('NF_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('NF_DB_PORT') ?: '3306',
        'name' => getenv('NF_DB_NAME') ?: 'comercio_nfe',
        'user' => getenv('NF_DB_USER') ?: 'root',
        'pass' => getenv('NF_DB_PASS') !== false ? getenv('NF_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'paths' => [
        'root' => dirname(__DIR__),
        'storage' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage',
        'certs' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'certs',
        'xml' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'xml',
        'schema' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema.sql',
    ],
];
