<?php
declare(strict_types=1);

/**
 * Acesso ao app — só o e-mail usado na compra, sem senha.
 * O e-mail tem de estar liberado em app_users (webhook da Cakto ou seed).
 */

require_once __DIR__ . '/lib/bootstrap.php';

use FazendoEmCasa\Cms\Core\Csrf;

if (App28Auth::currentUser() !== null) {
    header('Location: index.php');
    exit;
}

$error = null;
$emailValue = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'csrf';
    } elseif (App28Auth::isBlocked()) {
        $error = 'blocked';
    } else {
        $emailValue = (string) ($_POST['email'] ?? '');
        $result = App28Auth::login($emailValue);
        if ($result['ok']) {
            header('Location: index.php');
            exit;
        }
        $error = $result['error'];
    }
}

App28Layout::head('Acesso ao app');
App28Layout::header(null);
?>
<main class="app-wrap">
  <section class="card login-card">
    <p class="kicker">Aplicativo 28 Dias em Casa</p>
    <h1>Entre com o e-mail da compra</h1>
    <p class="lead">Use o mesmo e-mail que você usou na compra do acesso ao aplicativo (R$ 14,90). Não precisa de senha.</p>

    <?php if ($error === 'denied' || $error === 'invalid'): ?>
      <div class="alert alert-warning" role="alert">Não encontramos acesso liberado para este e-mail. Confira se digitou o mesmo e-mail da compra. Se você acabou de comprar, aguarde alguns instantes e tente de novo.</div>
    <?php elseif ($error === 'blocked'): ?>
      <div class="alert alert-warning" role="alert">Tentativas demais. Aguarde <?= (int) ceil(App28Auth::blockedSecondsLeft() / 60) ?> minuto(s) e tente de novo.</div>
    <?php elseif ($error === 'db'): ?>
      <div class="alert alert-danger" role="alert">O acesso está temporariamente indisponível. Tente mais tarde.</div>
    <?php elseif ($error === 'csrf'): ?>
      <div class="alert alert-danger" role="alert">Sessão expirada. Recarregue a página e tente de novo.</div>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="on">
      <?= App28Layout::csrfField() ?>
      <label class="form-label" for="email">E-mail da compra</label>
      <input class="form-control form-control-lg" type="email" id="email" name="email" required
             autocomplete="email" inputmode="email" placeholder="voce@exemplo.com"
             value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>">
      <button class="btn btn-app btn-lg w-100 mt-3" type="submit">Entrar no app</button>
    </form>

    <p class="muted small mt-3">Ainda não tem acesso? <a href="https://pay.cakto.com.br/mx9vmiw_1437643">Comprar o acesso ao aplicativo (R$ 14,90)</a> — extra opcional no checkout do guia 28 Dias em Casa, com garantia de 7 dias.</p>
  </section>

  <section class="card">
    <h2>O que tem no app</h2>
    <ul class="check-list">
      <li>Plano de 4 semanas, 20 treinos prontos, de 20 a 30 minutos por dia.</li>
      <li>3 níveis: Iniciante, Intermediário e Avançado.</li>
      <li>Exercícios com demonstração visual e passo a passo.</li>
      <li>Cronômetro com descanso e aviso sonoro.</li>
      <li>Progresso 0/20 com os treinos concluídos.</li>
    </ul>
    <p class="muted small">Sem aparelhos, sem academia. O objetivo é criar o hábito de treinar em casa durante 28 dias — o guia não promete resultados em prazo fixo.</p>
  </section>
</main>
<?php App28Layout::footer(); ?>
