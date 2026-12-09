/* Cronômetro do treino — 28 Dias em Casa.
 *
 * Lê a sequência de passos do JSON embutido na página (#timer-data):
 * passos de tempo (contagem regressiva automática), de repetições e de
 * toque (avançam com o botão). Bip sonoro via WebAudio na troca de passo
 * e no fim do treino. Mantém a tela ligada (Wake Lock) quando disponível.
 */
(function () {
  'use strict';

  var dataEl = document.getElementById('timer-data');
  var phaseEl = document.getElementById('timer-phase');
  var stepEl = document.getElementById('timer-step');
  var clockEl = document.getElementById('timer-clock');
  var barEl = document.getElementById('timer-bar');
  var countEl = document.getElementById('timer-count');
  var elapsedEl = document.getElementById('timer-elapsed');
  var startBtn = document.getElementById('timer-start');
  var prevBtn = document.getElementById('timer-prev');
  var nextBtn = document.getElementById('timer-next');
  var restartBtn = document.getElementById('timer-restart');
  var completeBtn = document.getElementById('complete-btn');
  var completeMsg = document.getElementById('complete-msg');

  if (!dataEl || !startBtn) {
    return;
  }

  var steps;
  try {
    steps = JSON.parse(dataEl.textContent || '[]');
  } catch (e) {
    steps = [];
  }
  if (!steps.length) {
    return;
  }

  var PHASE_LABELS = { aquecimento: 'Aquecimento', principal: 'Bloco principal', volta: 'Volta à calma' };
  var index = -1; // -1 = ainda não começou
  var running = false;
  var endAt = 0;
  var remainingMs = 0;
  var startedAt = 0;
  var timerId = null;
  var wakeLock = null;
  var audioCtx = null;

  function fmtClock(totalSeconds) {
    totalSeconds = Math.max(0, Math.ceil(totalSeconds));
    var m = Math.floor(totalSeconds / 60);
    var s = totalSeconds % 60;
    return (m < 10 ? '0' + m : '' + m) + ':' + (s < 10 ? '0' + s : '' + s);
  }

  function fmtElapsed(ms) {
    var s = Math.floor(ms / 1000);
    var m = Math.floor(s / 60);
    return m + ':' + (s % 60 < 10 ? '0' + (s % 60) : '' + (s % 60));
  }

  function beep(times, freq) {
    try {
      if (!audioCtx) {
        var AC = window.AudioContext || window.webkitAudioContext;
        if (!AC) {
          return;
        }
        audioCtx = new AC();
      }
      if (audioCtx.state === 'suspended') {
        audioCtx.resume();
      }
      var t0 = audioCtx.currentTime;
      for (var i = 0; i < times; i++) {
        var osc = audioCtx.createOscillator();
        var gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.value = freq || 880;
        gain.gain.setValueAtTime(0.0001, t0 + i * 0.25);
        gain.gain.exponentialRampToValueAtTime(0.25, t0 + i * 0.25 + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, t0 + i * 0.25 + 0.18);
        osc.connect(gain).connect(audioCtx.destination);
        osc.start(t0 + i * 0.25);
        osc.stop(t0 + i * 0.25 + 0.2);
      }
    } catch (e) {
      /* Sem som, o treino continua. */
    }
  }

  function requestWakeLock() {
    try {
      if (navigator.wakeLock && navigator.wakeLock.request) {
        navigator.wakeLock.request('screen').then(function (lock) {
          wakeLock = lock;
        }).catch(function () { /* sem wake lock */ });
      }
    } catch (e) { /* sem wake lock */ }
  }

  function releaseWakeLock() {
    try {
      if (wakeLock) {
        wakeLock.release();
        wakeLock = null;
      }
    } catch (e) { /* ignora */ }
  }

  function render() {
    var total = steps.length;
    if (index < 0) {
      phaseEl.textContent = 'Pronto para começar';
      stepEl.textContent = 'Aquecimento de 5 minutos, depois o bloco principal.';
      clockEl.textContent = '--:--';
      clockEl.classList.remove('rest');
      countEl.textContent = 'Passo 0 de ' + total;
      barEl.style.width = '0%';
      elapsedEl.textContent = '0:00';
      startBtn.textContent = 'Iniciar treino';
      prevBtn.disabled = true;
      nextBtn.disabled = false;
      return;
    }
    if (index >= total) {
      phaseEl.textContent = 'Treino concluído';
      stepEl.textContent = 'Bom trabalho! Marque o treino como concluído abaixo.';
      clockEl.textContent = '✓';
      clockEl.classList.remove('rest');
      countEl.textContent = 'Passo ' + total + ' de ' + total;
      barEl.style.width = '100%';
      startBtn.textContent = 'Treino concluído';
      startBtn.disabled = true;
      prevBtn.disabled = false;
      nextBtn.disabled = true;
      return;
    }
    var step = steps[index];
    phaseEl.textContent = PHASE_LABELS[step.phase] || step.phase;
    var label = step.label || '';
    if (step.round && step.rounds) {
      label += ' — volta ' + step.round + ' de ' + step.rounds;
    }
    stepEl.textContent = label + (step.detail ? ' · ' + step.detail : '');
    countEl.textContent = 'Passo ' + (index + 1) + ' de ' + total;
    barEl.style.width = Math.round(((index + (step.type === 'time' ? 1 - remainingMs / (step.seconds * 1000) : 1)) / total) * 100) + '%';
    clockEl.classList.toggle('rest', !!step.rest);
    if (step.type === 'time') {
      clockEl.textContent = fmtClock(remainingMs / 1000);
      startBtn.textContent = running ? 'Pausar' : 'Continuar';
    } else if (step.type === 'reps') {
      clockEl.textContent = step.reps + '×';
      startBtn.textContent = 'Concluir passo';
    } else {
      clockEl.textContent = '✓';
      startBtn.textContent = 'Concluir passo';
    }
    prevBtn.disabled = index <= 0;
    nextBtn.disabled = false;
    if (startedAt) {
      elapsedEl.textContent = fmtElapsed(Date.now() - startedAt);
    }
  }

  function stopTick() {
    if (timerId !== null) {
      clearInterval(timerId);
      timerId = null;
    }
  }

  function tick() {
    if (!running || index < 0 || index >= steps.length) {
      return;
    }
    var step = steps[index];
    if (step.type !== 'time') {
      return;
    }
    remainingMs = endAt - Date.now();
    if (remainingMs <= 0) {
      remainingMs = 0;
      render();
      advance(true);
      return;
    }
    render();
  }

  function showStep(i, auto) {
    index = i;
    running = false;
    stopTick();
    if (index >= 0 && index < steps.length) {
      var step = steps[index];
      remainingMs = step.type === 'time' ? step.seconds * 1000 : 0;
      if (auto && step.type === 'time') {
        startTimer();
      }
    }
    render();
  }

  function startTimer() {
    var step = steps[index];
    if (!step || step.type !== 'time') {
      return;
    }
    endAt = Date.now() + remainingMs;
    running = true;
    stopTick();
    timerId = setInterval(tick, 200);
    requestWakeLock();
    render();
  }

  function advance(auto) {
    stopTick();
    running = false;
    if (index + 1 >= steps.length) {
      index = steps.length;
      beep(3, 880);
      releaseWakeLock();
      render();
      return;
    }
    beep(1, auto ? 880 : 660);
    showStep(index + 1, true);
  }

  startBtn.addEventListener('click', function () {
    if (index < 0) {
      startedAt = Date.now();
      beep(1, 880);
      showStep(0, true);
      return;
    }
    if (index >= steps.length) {
      return;
    }
    var step = steps[index];
    if (step.type === 'time') {
      if (running) {
        running = false;
        stopTick();
        render();
      } else {
        startTimer();
      }
      return;
    }
    advance(false); // repetições ou toque: conclui o passo
  });

  nextBtn.addEventListener('click', function () {
    if (index < 0) {
      return;
    }
    advance(false);
  });

  prevBtn.addEventListener('click', function () {
    if (index <= 0) {
      return;
    }
    showStep(index - 1, false);
  });

  restartBtn.addEventListener('click', function () {
    stopTick();
    running = false;
    startedAt = 0;
    releaseWakeLock();
    showStep(-1, false);
  });

  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && running && index >= 0 && index < steps.length) {
      tick(); // recalcula o restante ao voltar à tela
    }
  });

  /* Marcar treino como concluído. */
  if (completeBtn) {
    completeBtn.addEventListener('click', function () {
      var workoutId = completeBtn.getAttribute('data-workout') || '';
      var currentlyDone = completeBtn.getAttribute('data-done') === '1';
      var csrf = completeBtn.getAttribute('data-csrf') || '';
      completeBtn.disabled = true;
      var body = new FormData();
      body.append('workout_id', workoutId);
      body.append('done', currentlyDone ? '0' : '1');
      body.append('_csrf', csrf);
      fetch('api/progresso.php', { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data || !data.ok) {
            throw new Error('resposta inválida');
          }
          var done = !!data.done;
          completeBtn.setAttribute('data-done', done ? '1' : '0');
          completeBtn.textContent = done
            ? '✓ Treino concluído — tocar para desmarcar'
            : 'Marcar treino como concluído';
          completeBtn.classList.toggle('btn-done', done);
          completeBtn.classList.toggle('btn-app', !done);
          if (completeMsg) {
            completeMsg.textContent = done
              ? 'Este treino já conta no seu progresso (' + data.completed + '/' + data.total + ').'
              : 'Treino desmarcado. Progresso: ' + data.completed + '/' + data.total + '.';
          }
        })
        .catch(function () {
          if (completeMsg) {
            completeMsg.textContent = 'Não foi possível guardar. Verifique a ligação e tente de novo.';
          }
        })
        .finally(function () {
          completeBtn.disabled = false;
        });
    });
  }

  render();
})();
