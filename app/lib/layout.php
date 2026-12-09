<?php
declare(strict_types=1);

require_once __DIR__ . '/_deny-direct.php';

use FazendoEmCasa\Cms\Core\Csrf;

/**
 * Layout partilhado das páginas do app (cabeçalho, navegação e rodapé).
 */
final class App28Layout
{
    public static function head(string $title, bool $withSw = true): void
    {
        $titleEsc = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $version = APP_VERSION;
        $sw = $withSw ? '<script src="app.js?v=' . $version . '" defer></script>' : '';
        echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1f5c45">
<meta name="description" content="28 Dias em Casa — plano de treino de 4 semanas em casa: 20 sessões, 3 níveis, sem pesos nem máquinas.">
<link rel="manifest" href="manifest.json">
<link rel="icon" href="icons/icon-192.png" type="image/png">
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="style.css?v={$version}">
{$sw}
<title>{$titleEsc} — 28 Dias em Casa</title>
</head>
<body>
HTML;
    }

    /** @param array{id: int, email: string}|null $user */
    public static function header(?array $user, string $active = ''): void
    {
        $email = $user !== null ? htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') : '';
        $nav = '';
        if ($user !== null) {
            $nav = '<nav class="app-nav" aria-label="Navegação do app">'
                . '<a href="index.php"' . ($active === 'inicio' ? ' class="active" aria-current="page"' : '') . '>Início</a>'
                . '<a href="biblioteca.php"' . ($active === 'biblioteca' ? ' class="active" aria-current="page"' : '') . '>Exercícios</a>'
                . '<a href="logout.php">Sair</a>'
                . '</nav>';
        }
        echo <<<HTML
<header class="app-header">
  <div class="app-wrap header-inner">
    <a class="brand" href="index.php" aria-label="28 Dias em Casa, início">
      <span class="brand-mark" aria-hidden="true">28</span>
      <span class="brand-text">dias em casa</span>
    </a>
    {$nav}
  </div>
</header>
HTML;
        if ($email !== '') {
            echo '<p class="app-wrap user-line">Acesso: ' . $email . '</p>';
        }
    }

    public static function footer(): void
    {
        echo <<<HTML
<footer class="app-footer">
  <div class="app-wrap">
    <p>Conteúdo educativo. Este app não substitui acompanhamento profissional. Consulte um médico antes de começar, principalmente se você tem alguma condição de saúde, está grávida ou está há muito tempo sem se exercitar. Pare a sessão se sentir dor na articulação, dor no peito, tontura ou falta de ar.</p>
    <p class="muted">28 Dias em Casa — plano de 4 semanas, 20 treinos, 3 níveis. Pagamento único, garantia de 7 dias.</p>
  </div>
</footer>
</body>
</html>
HTML;
    }

    public static function csrfField(): string
    {
        $token = Csrf::token();
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}
