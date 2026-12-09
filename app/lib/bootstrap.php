<?php
declare(strict_types=1);

/**
 * Bootstrap do app 28 Dias em Casa.
 *
 * Reutiliza o bootstrap do CMS (Config + Db na mesma base MySQL) e
 * inicia a sessão do app. Nenhum segredo é exposto em resposta HTTP.
 *
 * Define APP_NO_SESSION antes de incluir este arquivo para não iniciar
 * sessão (usado pelo webhook).
 */

if (defined('APP_BOOTSTRAPPED')) {
    return;
}
define('APP_BOOTSTRAPPED', true);
define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.0.0');
define('APP_TOTAL_WORKOUTS', 20);

require_once dirname(__DIR__, 2) . '/admin/cms/bootstrap.php';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';

if (!defined('APP_NO_SESSION')) {
    // Sessão do app: cookie só para /app/, 30 dias (duração do programa).
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('app28dias');
    session_set_cookie_params([
        'lifetime' => 30 * 24 * 3600,
        'path' => '/app/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}
