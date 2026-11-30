<?php

$localFile = __DIR__ . '/config.local.php';
$local = is_file($localFile) ? require $localFile : [];

if (!is_array($local)) {
    $local = [];
}

$dbHost = getenv('AGROLINK_DB_HOST') ?: ($local['host'] ?? '127.0.0.1');
$dbName = getenv('AGROLINK_DB_NAME') ?: ($local['database'] ?? 'agrolink');

return [
    'dsn' => getenv('AGROLINK_DSN')
        ?: ($local['dsn'] ?? "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4"),

    'user' => getenv('AGROLINK_DB_USER') !== false
        ? getenv('AGROLINK_DB_USER')
        : ($local['user'] ?? 'root'),

    'password' => getenv('AGROLINK_DB_PASSWORD') !== false
        ? getenv('AGROLINK_DB_PASSWORD')
        : ($local['password'] ?? ''),

    'shipping_cents' => 990,
    'free_shipping_from_cents' => 12000,

    'regions' => [
        'Porto Alegre',
        'Canoas',
        'Viamão',
        'Guaíba'
    ],
];