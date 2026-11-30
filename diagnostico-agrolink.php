<?php
/**
 * AgroLink - Diagnostico TEMPORARIO apenas no computador local.
 * Coloque na raiz do site e remova apos o teste.
 * Nao exibe dados de configuracao, usuarios, senhas ou traces.
 */
ini_set('display_errors', '0');
error_reporting(E_ALL);

$remote = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
if (PHP_SAPI !== 'cli' && !in_array($remote, array('127.0.0.1', '::1'), true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Diagnostico permitido somente em localhost. Remova este arquivo apos o teste.';
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$base = __DIR__;
$bootstrap = $base . '/BACKEND/app/bootstrap.php';
$config = $base . '/BACKEND/app/config.php';
$configLocal = $base . '/BACKEND/app/config.local.php';

$relpath = function ($path) use ($base) {
    $path = str_replace('\\', '/', (string)$path);
    $root = rtrim(str_replace('\\', '/', $base), '/');
    return strpos($path, $root . '/') === 0 ? substr($path, strlen($root) + 1) : basename($path);
};

$report = array(
    'diagnostico' => 'AgroLink / inicializacao local',
    'php_version' => PHP_VERSION,
    'versao_suportada' => version_compare(PHP_VERSION, '7.4.0', '>='),
    'bootstrap_existe' => is_file($bootstrap),
    'config_existe' => is_file($config),
    'config_local_existe' => is_file($configLocal),
    'pdo_disponivel' => class_exists('PDO'),
    'pdo_mysql_disponivel' => extension_loaded('pdo_mysql'),
    'bootstrap' => 'nao_testado',
    'banco' => 'nao_testado',
);

$oldHandler = set_error_handler(function ($level, $message, $file, $line) {
    if (error_reporting() & $level) {
        throw new ErrorException($message, 0, $level, $file, $line);
    }
    return false;
});

try {
    if (!is_file($bootstrap)) {
        $report['bootstrap'] = 'ARQUIVO_AUSENTE';
        $report['orientacao'] = 'Copie a pasta BACKEND/app completa do ZIP para a mesma raiz do index.html.';
    } else {
        ob_start();
        try {
            require_once $bootstrap;
        } finally {
            ob_end_clean();
        }
        $report['bootstrap'] = 'OK';
        if (!function_exists('db')) {
            $report['banco'] = 'FUNCAO_DB_AUSENTE';
        } elseif (!$report['pdo_mysql_disponivel']) {
            $report['banco'] = 'PDO_MYSQL_DESATIVADO';
            $report['orientacao'] = 'Ative extension=pdo_mysql no php.ini do Apache do XAMPP, reinicie o Apache.';
        } else {
            try {
                $connection = db();
                $report['banco'] = 'OK';
                $tables = array();
                $stmt = $connection->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('products','agro_regions','agro_cities','agro_farmer_profiles','agro_delivery_areas')");
                if ($stmt) {
                    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                }
                $report['tabela_products'] = in_array('products', $tables, true);
                $report['tabelas_marketplace_presentes'] = count(array_intersect(array('agro_regions','agro_cities','agro_farmer_profiles','agro_delivery_areas'), $tables));
                if (!$report['tabela_products']) {
                    $report['orientacao'] = 'Verifique se config.local.php aponta para o banco PRINCIPAL do AgroLink.';
                } elseif ($report['tabelas_marketplace_presentes'] < 4) {
                    $report['orientacao'] = 'Importe BACKEND/database/agricultores-marketplace.sql no banco PRINCIPAL.';
                }
            } catch (Throwable $e) {
                $report['banco'] = 'ERRO_CONEXAO';
                $report['tipo_erro_banco'] = get_class($e);
                $report['codigo_erro_banco'] = (string)$e->getCode();
                $report['orientacao'] = 'Confira host, nome do banco, usuario e senha em BACKEND/app/config.local.php e se o MySQL esta ligado.';
                // Nao devolver a mensagem SQL integral: pode conter informacoes de acesso.
            }
        }
    }
} catch (Throwable $e) {
    $report['bootstrap'] = 'ERRO';
    $report['tipo_erro'] = get_class($e);
    $report['arquivo_erro'] = $relpath($e->getFile());
    $report['linha_erro'] = (int)$e->getLine();
    // Mostrar apenas a classificacao do erro, sem expor caminhos absolutos, configs ou segredos.
    $msg = (string)$e->getMessage();
    if ($e instanceof ParseError) {
        $report['detalhe'] = 'Erro de sintaxe no PHP; confira o arquivo e a linha indicados.';
    } elseif (strpos($msg, 'Failed opening required') !== false || strpos($msg, 'failed to open stream') !== false) {
        $report['detalhe'] = 'Arquivo PHP necessario nao encontrado.';
    } elseif (strpos($msg, 'undefined function') !== false || strpos($msg, 'undefined method') !== false) {
        $report['detalhe'] = 'Funcao ou metodo PHP indisponivel.';
    } elseif (strpos($msg, 'Cannot redeclare') !== false) {
        $report['detalhe'] = 'Funcao PHP declarada mais de uma vez.';
    } else {
        $report['detalhe'] = 'Excecao durante a inicializacao do bootstrap (detalhes completos no log do PHP).';
    }
    $report['orientacao'] = 'Veja o arquivo e a linha indicados; confira tambem C:\\xampp\\php\\logs\\php_error_log e C:\\xampp\\apache\\logs\\error.log.';
} finally {
    restore_error_handler();
}
echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
