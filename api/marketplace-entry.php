<?php
declare(strict_types=1);

// Ponto de entrada protegido para as duas APIs públicas do marketplace.
// Mesmo se o bootstrap falhar, a resposta permanece em JSON.
ini_set('display_errors', '0');
try {
    require_once __DIR__ . '/../BACKEND/app/bootstrap.php';
} catch (Throwable $error) {
    error_log('[AgroLink API bootstrap] ' . (string)$error);
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'success' => false,
        'code' => 'PHP_BOOTSTRAP_ERROR',
        'message' => 'O PHP não conseguiu iniciar a API. Confira os arquivos em BACKEND/app, a versão do PHP e os logs do servidor.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Verifica se o site aponta para o banco principal e se a migracao foi aplicada.
 * Nunca revela host, usuario, senha ou consultas de banco no retorno publico.
 */
function marketplace_require_schema(): void {
    try {
        $found = query("SELECT TABLE_NAME FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME IN ('products','agro_regions','agro_cities','agro_farmer_profiles','agro_delivery_areas')")
            ->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $error) {
        error_log('[AgroLink API conexao] ' . (string)$error);
        json_out([
            'success' => false,
            'code' => 'DATABASE_CONNECTION_ERROR',
            'message' => 'Não foi possível consultar o MySQL. Confira se o servidor está ativo e se BACKEND/app/config.local.php aponta para o banco principal do AgroLink.'
        ], 503);
    }

    if (!in_array('products', $found, true)) {
        json_out([
            'success' => false,
            'code' => 'BASE_SCHEMA_MISSING',
            'message' => 'O banco conectado não tem a tabela products. Selecione o banco PRINCIPAL do AgroLink e importe BACKEND/database/schema.sql antes da migração.'
        ], 503);
    }

    $required = ['agro_regions', 'agro_cities', 'agro_farmer_profiles', 'agro_delivery_areas'];
    if (count(array_diff($required, $found)) > 0) {
        json_out([
            'success' => false,
            'code' => 'MARKETPLACE_MIGRATION_MISSING',
            'message' => 'O marketplace ainda não foi instalado neste banco. No phpMyAdmin, selecione o banco PRINCIPAL do AgroLink e importe BACKEND/database/agricultores-marketplace.sql.'
        ], 503);
    }

    try {
        $hasColumn = (int)query("SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products'
              AND COLUMN_NAME = 'agro_profile_id'")->fetchColumn();
    } catch (PDOException $error) {
        error_log('[AgroLink API estrutura] ' . (string)$error);
        json_out([
            'success' => false,
            'code' => 'DATABASE_SCHEMA_ERROR',
            'message' => 'Não foi possível verificar a estrutura do banco. Consulte os logs PHP/MySQL.'
        ], 503);
    }

    if (!$hasColumn) {
        json_out([
            'success' => false,
            'code' => 'MARKETPLACE_MIGRATION_INCOMPLETE',
            'message' => 'A migração do marketplace está incompleta: falta o vínculo dos produtos. Execute novamente BACKEND/database/agricultores-marketplace.sql no banco principal.'
        ], 503);
    }
}
