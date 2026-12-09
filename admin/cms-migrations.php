<?php
declare(strict_types=1);

/**
 * Página Migrations do painel.
 *
 * GET  /admin/cms-migrations.php → mostra migrations aplicadas e pendentes.
 * POST /admin/cms-migrations.php → aplica as pendentes e mostra o resultado.
 *
 * O servidor não tem PHP CLI, por isso `admin/cms/bin/migrate.php` não
 * corre no deploy. Esta página é a via sem SSH: exige sessão de admin
 * (a mesma do painel) + token CSRF no formulário.
 */

require __DIR__ . '/cms/bootstrap.php';

use FazendoEmCasa\Cms\Core\Auth;
use FazendoEmCasa\Cms\Core\Csrf;
use FazendoEmCasa\Cms\Core\Db;
use FazendoEmCasa\Cms\Core\Migrator;

Auth::startSession();

if (!Auth::check()) {
    header('Location: /admin/', true, 302);
    exit;
}

if (!Db::connected()) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt-PT"><head><meta charset="utf-8"><title>Migrations — configuração pendente</title></head><body>';
    echo '<h1>Configuração pendente</h1><p>A base de dados não está acessível. Verifica <code>admin/config.local.php</code>.</p></body></html>';
    exit;
}

$migrator = new Migrator(__DIR__ . '/cms/Migrations');

$result = null;
$done = [];
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Csrf::validateRequest()) {
        http_response_code(403);
        $result = 'csrf';
    } else {
        try {
            $done = $migrator->migrate();
            $result = $done === [] ? 'nothing' : 'applied';
        } catch (\Throwable $e) {
            http_response_code(500);
            $result = 'error';
            $error = $e->getMessage();
        }
    }
}

$pending = $migrator->pending();
$applied = $migrator->applied();
$csrfToken = Csrf::token();

$esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$doneList = implode(', ', array_map($esc, $done));
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Migrations — Painel CMS</title>
<style>
  body{font-family:system-ui,-apple-system,sans-serif;max-width:720px;margin:48px auto;padding:0 24px;color:#1a1a1a;line-height:1.5}
  a{color:#1F5C45}
  code{background:#f3f3f3;padding:2px 6px;border-radius:4px;font-size:.9em}
  .alert{border-radius:8px;padding:12px 16px;margin:16px 0}
  .alert-ok{background:#e6f4ea;color:#137333}
  .alert-info{background:#e8f0fe;color:#174ea6}
  .alert-error{background:#fce8e6;color:#a50e0e}
  ul{padding-left:20px}
  .btn{display:inline-block;border:0;border-radius:8px;background:#1F5C45;color:#fff;font-weight:600;font-size:1rem;padding:12px 20px;cursor:pointer}
  .btn:disabled{background:#9aa0a6;cursor:not-allowed}
  .muted{color:#5f6368;font-size:.9rem}
  details{margin:16px 0}
</style>
</head>
<body>
<p><a href="/admin/">← Voltar ao painel</a> · <a href="/admin/cms-ui.php">Central CMS</a></p>
<h1>Migrations</h1>
<p>Aplica as migrations pendentes da base de dados, sem SSH. O servidor não tem PHP CLI, por isso as migrations que o deploy não conseguiu aplicar são aplicadas aqui.</p>

<?php if ($result === 'applied'): ?>
  <div class="alert alert-ok" role="alert">Aplicadas <?= count($done) ?> migration(s): <code><?= $doneList ?></code></div>
<?php elseif ($result === 'nothing'): ?>
  <div class="alert alert-info" role="alert">Nada pendente: todas as migrations já estavam aplicadas.</div>
<?php elseif ($result === 'error'): ?>
  <div class="alert alert-error" role="alert">Falha ao aplicar as migrations: <?= $esc($error) ?></div>
<?php elseif ($result === 'csrf'): ?>
  <div class="alert alert-error" role="alert">Token de segurança inválido ou expirado. Recarrega a página e tenta de novo.</div>
<?php endif; ?>

<h2>Pendentes (<?= count($pending) ?>)</h2>
<?php if ($pending === []): ?>
  <p class="muted">Nenhuma migration pendente.</p>
<?php else: ?>
  <ul>
  <?php foreach ($pending as $name): ?>
    <li><code><?= $esc($name) ?></code></li>
  <?php endforeach; ?>
  </ul>
  <form method="post" action="cms-migrations.php" onsubmit="return confirm('Aplicar <?= count($pending) ?> migration(s) pendente(s)? Esta ação altera a base de dados.');">
    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
    <button type="submit" class="btn">Aplicar migrations pendentes</button>
  </form>
<?php endif; ?>

<details>
  <summary>Aplicadas (<?= count($applied) ?>)</summary>
  <?php if ($applied === []): ?>
    <p class="muted">Nenhuma migration aplicada ainda.</p>
  <?php else: ?>
    <ul>
    <?php foreach ($applied as $name): ?>
      <li><code><?= $esc($name) ?></code></li>
    <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</details>

<p class="muted">Só administradores com sessão iniciada veem esta página. Cada aplicação fica registada na tabela <code>cms_migrations</code>.</p>
</body>
</html>
