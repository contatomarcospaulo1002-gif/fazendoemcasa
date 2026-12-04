<?php
declare(strict_types=1);

/**
 * Aplica as migrations do CMS a partir do painel (sem SSH).
 *
 * POST /admin/api/cms-migrate.php → aplica as pendentes e devolve a lista.
 * GET  /admin/api/cms-migrate.php → estado (aplicadas / pendentes).
 *
 * Exige sessão de admin + token CSRF no POST. É o equivalente, via web,
 * a `php admin/cms/bin/migrate.php` no servidor. Sem ele, a página de
 * Produtos ficava presa em "Configuração pendente" e o product-config
 * devolvia "Configuração temporariamente indisponível".
 */

require dirname(__DIR__) . '/cms/bootstrap.php';

use FazendoEmCasa\Cms\Core\Auth;
use FazendoEmCasa\Cms\Core\Csrf;
use FazendoEmCasa\Cms\Core\Db;
use FazendoEmCasa\Cms\Core\Http;
use FazendoEmCasa\Cms\Core\Migrator;

Auth::startSession();

if (!Auth::check()) {
    Http::json(['ok' => false, 'error' => 'Não autenticado.', 'authenticated' => false], 401);
}
if (!Db::connected()) {
    Http::error('Base de dados indisponível.', 503);
}

$method = Http::requireMethod('GET', 'POST');
$migrator = new Migrator(dirname(__DIR__) . '/cms/Migrations');

try {
    if ($method === 'GET') {
        Http::ok([
            'applied' => $migrator->applied(),
            'pending' => $migrator->pending(),
        ]);
    }

    Csrf::requireValid();
    $done = $migrator->migrate();
    Http::ok([
        'applied' => $done,
        'pending' => $migrator->pending(),
        'message' => $done === []
            ? 'Nada pendente: todas as migrations já estavam aplicadas.'
            : 'Aplicadas ' . count($done) . ' migration(s).',
    ]);
} catch (\Throwable $e) {
    error_log('cms-migrate: ' . $e->getMessage());
    Http::error('Falha ao aplicar as migrations: ' . $e->getMessage(), 500);
}
