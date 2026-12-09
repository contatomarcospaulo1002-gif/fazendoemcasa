<?php
declare(strict_types=1);

/**
 * Guarda de execução direta (mesmo padrão de admin/cms/_deny-direct.php).
 *
 * Arquivos internos de app/lib/ só correm depois do bootstrap do app.
 * Acesso direto pela web responde 404.
 */

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Not Found\n";
    exit;
}
