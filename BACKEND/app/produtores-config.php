<?php
// Herda host, porta, usuário e senha de app/config.php.
// Nome completo do banco separado de produtores conferido no painel do InfinityFree.
// Opcionalmente, defina AGROLINK_PRODUTORES_DSN/USER/PASSWORD no servidor.
return [
    'database' => getenv('AGROLINK_PRODUTORES_DB_NAME') ?: 'agrolink_produtores',
    'dsn' => getenv('AGROLINK_PRODUTORES_DSN') ?: null,
    'user' => getenv('AGROLINK_PRODUTORES_USER') !== false ? getenv('AGROLINK_PRODUTORES_USER') : null,
    'password' => getenv('AGROLINK_PRODUTORES_PASSWORD') !== false ? getenv('AGROLINK_PRODUTORES_PASSWORD') : null,
];
