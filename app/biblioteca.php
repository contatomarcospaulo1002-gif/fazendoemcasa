<?php
declare(strict_types=1);

/**
 * Biblioteca de exercícios: os 4 exercícios base com demonstração visual,
 * passo a passo, pontos de atenção e variações, mais aquecimento, volta à
 * calma e a escala de esforço 0 a 10 — tudo igual ao guia.
 */

require_once __DIR__ . '/lib/bootstrap.php';

$user = App28Auth::requireLogin();
$exercises = App28Data::exercises();

App28Layout::head('Biblioteca de exercícios');
App28Layout::header($user, 'biblioteca');
?>
<main class="app-wrap">
  <section class="card">
    <p class="kicker">Biblioteca de exercícios</p>
    <h1>Os 4 exercícios base</h1>
    <p class="lead">Leia a execução de cada um antes da primeira sessão. A técnica vem antes da velocidade.</p>
  </section>

  <?php foreach (['agachamento', 'flexao-inclinada', 'ponte-gluteos', 'bird-dog'] as $key): ?>
    <?php $ex = $exercises[$key]; ?>
    <section class="card exercise-card" id="<?= $key ?>">
      <h2 class="h5"><?= htmlspecialchars($ex['name'], ENT_QUOTES, 'UTF-8') ?> <span class="muted small">— <?= htmlspecialchars($ex['muscles'], ENT_QUOTES, 'UTF-8') ?></span></h2>
      <?php if (!empty($ex['image'])): ?>
        <img class="exercise-img" src="<?= htmlspecialchars($ex['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Demonstração: <?= htmlspecialchars($ex['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
      <?php endif; ?>
      <ol class="mb-2">
        <?php foreach ($ex['steps'] as $step): ?>
          <li><?= htmlspecialchars($step, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ol>
      <p class="mb-1"><strong>Pontos de atenção:</strong> <?= htmlspecialchars(implode(' ', $ex['tips']), ENT_QUOTES, 'UTF-8') ?></p>
      <p class="mb-0"><strong>Mais fácil:</strong> <?= htmlspecialchars($ex['easier'], ENT_QUOTES, 'UTF-8') ?> <strong>Mais desafiante:</strong> <?= htmlspecialchars($ex['harder'], ENT_QUOTES, 'UTF-8') ?></p>
    </section>
  <?php endforeach; ?>

  <section class="card">
    <h2 class="h5">Aquecimento — 5 minutos</h2>
    <p class="mb-1">A mesma sequência serve para começar cada sessão.</p>
    <ol class="mb-0">
      <li>Marcha no lugar — 1 minuto.</li>
      <li>Círculos com os ombros — 30 segundos.</li>
      <li>Rotação suave do quadril — 30 segundos.</li>
      <li>Agachamento leve — 8 repetições.</li>
      <li>Marcha com os joelhos mais altos — 1 minuto.</li>
      <li>Respire fundo 3 vezes.</li>
    </ol>
  </section>

  <section class="card">
    <h2 class="h5">Volta à calma — 3 a 5 minutos</h2>
    <ol class="mb-0">
      <li>Caminhada lenta pela casa — 1 minuto.</li>
      <li>Alongamento suave, 20 a 30 segundos cada: parte de trás da coxa, glúteos, peito e ombros.</li>
      <li>Respiração lenta e profunda.</li>
    </ol>
  </section>

  <section class="card">
    <h2 class="h5">Escala de esforço — de 0 a 10</h2>
    <ul class="mb-2">
      <li><strong>0</strong> — Repouso.</li>
      <li><strong>1 a 2</strong> — Muito leve.</li>
      <li><strong>3 a 4</strong> — Leve: você consegue conversar normalmente.</li>
      <li><strong>5 a 6</strong> — Moderado: a respiração fica mais forte, mas você ainda fala frases curtas.</li>
      <li><strong>7 a 8</strong> — Intenso: falar custa, e a técnica começa a falhar.</li>
      <li><strong>9 a 10</strong> — Máximo: não dá para manter.</li>
    </ul>
    <p class="mb-0"><strong>Objetivo no bloco principal: entre 5 e 7.</strong> Se passar de 8, faça pausas maiores e reduza o ritmo.</p>
  </section>
</main>
<?php App28Layout::footer(); ?>
