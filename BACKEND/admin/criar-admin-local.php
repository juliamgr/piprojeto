
<?php
require __DIR__ . '/../app/bootstrap.php';

// Executar exclusivamente no localhost.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Acesso negado.');
}

$email = 'admin@agrolink.local';
$senha = 'AgrolinkLocal2026!';
$nome = 'Administrador Local';

$hash = password_hash($senha, PASSWORD_DEFAULT);

$admin = query(
    'SELECT id FROM admins WHERE email = ?',
    [$email]
)->fetch();

if ($admin) {
    query(
        'UPDATE admins SET name = ?, password_hash = ? WHERE id = ?',
        [$nome, $hash, $admin['id']]
    );
} else {
    query(
        'INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)',
        [$nome, $email, $hash]
    );
}

echo 'Administrador local configurado com sucesso!';
