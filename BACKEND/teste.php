<?php
declare(strict_types=1);

// Diagnóstico somente de leitura. Usa a mesma conexão do site e não exibe credenciais.
require __DIR__ . '/app/bootstrap.php';

api_run('GET', function () {
    global $config;

    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
        json_out(['success' => false, 'message' => 'A extensão PDO MySQL não está disponível no servidor.'], 503);
    }

    if (strpos($config['dsn'], 'PREENCHA_') !== false) {
        json_out(['success' => false, 'message' => 'Preencha $databaseName em BACKEND/app/config.php com o nome completo do banco exibido no painel do InfinityFree.'], 422);
    }

    try {
        db();
        $required = ['admins', 'login_attempts', 'products', 'orders', 'order_items',
            'stock_movements', 'order_history', 'newsletter', 'users',
            'user_login_attempts', 'order_delivery'];
        $tables = query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $missing = array_values(array_diff($required, $tables));
        if ($missing) {
            json_out([
                'success' => false,
                'message' => 'Conexão funcionando, mas faltam tabelas. Confira a importação do banco principal ou de BACKEND/database/schema.sql no phpMyAdmin.',
                'missing_tables' => $missing,
            ], 503);
        }
        json_out(['success' => true, 'message' => 'Conexão MySQL funcionando e tabelas principais encontradas.']);
    } catch (PDOException $err) {
        $code = (int)($err->errorInfo[1] ?? 0);
        $messages = [
            1044 => 'O usuário não tem acesso ao banco informado. Confira o nome completo do banco no painel.',
            1045 => 'O MySQL recusou o acesso. Confira o usuário e a senha da hospedagem em BACKEND/app/config.php.',
            1049 => 'O banco informado não existe nesse servidor. Confira o nome completo no painel.',
            2002 => 'Não foi possível conectar ao servidor MySQL. Confira o hostname do painel e o formato mysql:host= em BACKEND/app/config.php.',
            2005 => 'O endereço do servidor MySQL não foi encontrado. Confira o hostname no painel.',
        ];
        json_out(['success' => false, 'message' => $messages[$code] ?? 'Falha no acesso ao MySQL. Confira a configuração da hospedagem e a importação das tabelas.'], 503);
    }
});
