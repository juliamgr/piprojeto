<?php
declare(strict_types=1);
// Diagnóstico local sem expor credenciais, SQL, dados pessoais ou stack trace.
function agro_local_diagnostics(): bool {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    return in_array($remote, ['127.0.0.1', '::1'], true)
        && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?$/D', $host) === 1
        && empty($_SERVER['HTTP_X_FORWARDED_FOR']) && empty($_SERVER['HTTP_FORWARDED']);
}
function agro_stage(string $stage): void { $GLOBALS['agro_stage'] = $stage; }
function agro_error_summary(Throwable $error): string {
    $parts = [get_class($error)];
    if ($error instanceof PDOException) {
        $info = $error->errorInfo ?? [];
        $state = (string)($info[0] ?? $error->getCode());
        if (preg_match('/^[A-Z0-9]{5}$/D', $state)) $parts[] = 'SQLSTATE '.$state;
        $driver = (int)($info[1] ?? 0);
        if ($driver) $parts[] = 'MySQL '.$driver;
        if (in_array($driver, [1054,1146], true)) {
            $pattern = $driver === 1054 ? "/Unknown column '([A-Za-z0-9_.]+)'/i" : "/Table '([A-Za-z0-9_.]+)' doesn't exist/i";
            if (preg_match($pattern, $error->getMessage(), $m)) {
                $parts[] = ($driver === 1054 ? 'Coluna ausente: ' : 'Tabela ausente: ').$m[1];
            }
        }
    } elseif (preg_match('/Call to undefined function ([A-Za-z0-9_]+)\(/', $error->getMessage(), $m)) {
        $parts[] = 'Função ausente: '.$m[1];
    }
    $parts[] = basename($error->getFile()).':'.$error->getLine();
    return implode(' | ', $parts);
}
function agro_log_error(Throwable $error): void {
    error_log('[AgroLink portal] '.($GLOBALS['agro_stage'] ?? 'portal').' | '.agro_error_summary($error));
}
function agro_page_error(Throwable $error): void {
    agro_log_error($error);
    if (!headers_sent()) { http_response_code(503); header('Content-Type: text/html; charset=utf-8'); }
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Portal AgroLink</title><link rel="stylesheet" href="agricultor.css"><main class="agro-public"><section class="agro-panel"><h1>Portal temporariamente indisponível</h1><p>Não foi possível carregar os dados. Tente novamente ou contate a equipe AgroLink.</p>';
    if (agro_local_diagnostics()) {
        echo '<p><strong>Diagnóstico local:</strong></p><pre style="white-space:pre-wrap">'.htmlspecialchars(($GLOBALS['agro_stage'] ?? 'portal').' | '.agro_error_summary($error), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</pre>';
    }
    echo '<a class="agro-btn" href="agricultor.php">Tentar novamente</a><a class="agro-btn agro-secondary" href="index.html">Voltar à feira</a></section></main></html>';
    exit;
}
set_exception_handler('agro_page_error');
agro_stage('Carregar bootstrap.php');
require_once __DIR__.'/bootstrap.php';
agro_stage('Carregar agricultores.php e profile.php');
require_once __DIR__.'/agricultores.php';
agro_stage('Carregar layout do portal');
require_once __DIR__.'/agro-layout.php';
agro_stage('Consultar conta e propriedade');
