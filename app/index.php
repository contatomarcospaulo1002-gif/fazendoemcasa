<?php
declare(strict_types=1);

/**
 * Painel do app: progresso 0/20, seletor de nível e Semanas 1–4.
 */

require_once __DIR__ . '/lib/bootstrap.php';

use FazendoEmCasa\Cms\Core\Csrf;

$user = App28Auth::requireLogin();

// Troca de nível (POST com CSRF).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'set_level')) {
    if (Csrf::validateRequest()) {
        App28Auth::setLevel((string) ($_POST['level'] ?? ''));
    }
    header('Location: index.php');
    exit;
}

$level = App28Auth::level();
$workouts = App28Data::workouts();
$completed = App28Auth::completedWorkouts($user['id']);
$completedCount = count($completed);
$percent = (int) round($completedCount / APP_TOTAL_WORKOUTS * 100);
$weekTitles = App28Data::weekTitles();

App28Layout::head('Meus treinos');
App28Layout::header($user, 'inicio');
?>
<main class="app-wrap">
  <section class="card progress-card">
    <div class="d-flex justify-content-between align-items-baseline">
      <h1 class="h5 mb-1">Seu progresso</h1>
      <strong class="progress-count"><?= $completedCount ?>/<?= APP_TOTAL_WORKOUTS ?></strong>
    </div>
    <div class="progress" role="progressbar" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Progresso dos treinos">
      <div class="progress-bar" style="width: <?= $percent ?>%"></div>
    </div>
    <p class="muted small mb-0"><?= $percent ?>% do plano concluído. <?= $completedCount === APP_TOTAL_WORKOUTS ? 'Parabéns — ciclo completo! Você pode repetir o ciclo no nível acima.' : 'Continue no seu ritmo: 5 treinos por semana, 2 dias de descanso.' ?></p>
  </section>

  <section class="card">
    <h2 class="h5">Seu nível</h2>
    <p class="muted small">O nível ajusta as voltas e os descansos de cada treino. Mantenha o mesmo nível na primeira semana.</p>
    <form method="post" action="index.php" class="level-form">
      <?= App28Layout::csrfField() ?>
      <input type="hidden" name="action" value="set_level">
      <div class="btn-group w-100" role="group" aria-label="Escolha o nível">
        <?php foreach (App28Data::LEVELS as $key => $label): ?>
          <button type="submit" name="level" value="<?= $key ?>"
                  class="btn btn-level<?= $level === $key ? ' active' : '' ?>"
                  <?= $level === $key ? 'aria-pressed="true"' : '' ?>><?= $label ?></button>
        <?php endforeach; ?>
      </div>
    </form>
    <p class="muted small mb-0">Nível atual: <strong><?= htmlspecialchars(App28Data::LEVELS[$level], ENT_QUOTES, 'UTF-8') ?></strong>.
      <?php if ($level === 'iniciante'): ?>1 a 2 voltas por sessão, com pausas maiores.
      <?php elseif ($level === 'intermediario'): ?>2 voltas por sessão.
      <?php else: ?>Até 3 voltas, apenas se mantiver a técnica e recuperar bem.<?php endif; ?>
      Aumente apenas uma variável de cada vez.
    </p>
  </section>

  <?php foreach ([1, 2, 3, 4] as $week): ?>
    <section class="card week-card">
      <h2 class="h5"><?= htmlspecialchars($weekTitles[$week], ENT_QUOTES, 'UTF-8') ?></h2>
      <ul class="workout-list">
        <?php foreach ($workouts as $id => $w): ?>
          <?php if ((int) $w['week'] !== $week) continue; ?>
          <?php
            $isDone = in_array($id, $completed, true);
            $steps = App28Data::timerSteps($w, $level);
            $estimate = App28Data::formatMinutes(App28Data::estimateSeconds($steps));
            $rounds = ($w['kind'] ?? 'circuit') === 'continuous'
              ? App28Data::repeatsFor($level, (int) ($w['repeats'] ?? 4)) . ' repetições do bloco'
              : App28Data::roundsFor($level, (int) ($w['rounds'] ?? 2)) . ' voltas';
          ?>
          <li class="workout-item<?= $isDone ? ' done' : '' ?>">
            <a href="treino.php?w=<?= $id ?>">
              <span class="workout-check" aria-hidden="true"><?= $isDone ? '✓' : '' ?></span>
              <span class="workout-info">
                <span class="workout-title"><?= htmlspecialchars($w['title'], ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($w['focus'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="workout-meta"><?= $estimate ?> · <?= htmlspecialchars($rounds, ENT_QUOTES, 'UTF-8') ?><?= $isDone ? ' · Concluído' : '' ?></span>
              </span>
              <span class="workout-arrow" aria-hidden="true">›</span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>

  <section class="card">
    <h2 class="h5">Antes de começar</h2>
    <p class="mb-1">Aquecimento de 5 minutos e volta à calma de 3 a 5 minutos em todo treino. Objetivo no bloco principal: esforço entre 5 e 7 na escala de 0 a 10.</p>
    <p class="mb-0"><a href="biblioteca.php">Ver a biblioteca de exercícios e a escala de esforço →</a></p>
  </section>
</main>
<?php App28Layout::footer(); ?>
