      // Setas do carrossel de modelos (só no desktop, via CSS).
      // No celular, o carrossel desliza com o dedo (scroll-snap).
      (function () {
        var track = document.getElementById('carrosselModelos');
        if (!track) return;
        var prev = document.querySelector('.carrossel-seta.prev');
        var next = document.querySelector('.carrossel-seta.next');
        function cardStep() {
          var card = track.querySelector('.modelo-card');
          return card ? card.getBoundingClientRect().width + 14 : 320;
        }
        function updateArrows() {
          var canScroll = track.scrollWidth > track.clientWidth + 4;
          var show = canScroll && window.matchMedia('(min-width: 720px)').matches;
          [prev, next].forEach(function (b) { if (b) b.style.display = show ? '' : 'none'; });
          if (prev) prev.disabled = track.scrollLeft <= 4;
          if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        }
        [prev, next].forEach(function (btn) {
          if (!btn) return;
          btn.addEventListener('click', function () {
            track.scrollBy({ left: cardStep() * Number(btn.getAttribute('data-dir')), behavior: 'smooth' });
          });
        });
        track.addEventListener('scroll', updateArrows, { passive: true });
        window.addEventListener('resize', updateArrows);
        updateArrows();
      })();
    

      // Slider automático dos 5 projetos (só imagens, 1 de cada vez).
      // Avança sozinho a cada 4 s; pausa ao tocar / passar o rato, com a
      // página fora de vista ou fora do ecrã; setas, dots e swipe mudam o slide.
      (function () {
        var slider = document.getElementById('sliderProjetos');
        if (!slider) return;
        var track = document.getElementById('sliderProjetosTrack');
        var slides = track.querySelectorAll('.projetos-slide');
        var dots = document.getElementById('sliderProjetosDots').querySelectorAll('button');
        var prev = slider.querySelector('.projetos-seta.prev');
        var next = slider.querySelector('.projetos-seta.next');
        var total = slides.length;
        var current = 0;
        var timer = null;
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var inView = true;

        function show(index) {
          current = (index + total) % total;
          track.style.transform = 'translateX(-' + (current * 100) + '%)';
          for (var i = 0; i < total; i++) {
            var active = i === current;
            slides[i].setAttribute('aria-hidden', active ? 'false' : 'true');
            dots[i].classList.toggle('ativo', active);
            if (active) { dots[i].setAttribute('aria-current', 'true'); }
            else { dots[i].removeAttribute('aria-current'); }
          }
        }
        function stop() { if (timer) { clearInterval(timer); timer = null; } }
        function start() {
          stop();
          if (reduceMotion || document.hidden || !inView) return;
          timer = setInterval(function () { show(current + 1); }, 4000);
        }
        function go(index) { show(index); start(); }
        if (prev) prev.addEventListener('click', function () { go(current - 1); });
        if (next) next.addEventListener('click', function () { go(current + 1); });
        for (var d = 0; d < dots.length; d++) {
          (function (i) {
            dots[i].addEventListener('click', function () { go(i); });
          })(d);
        }
        slider.addEventListener('mouseenter', stop);
        slider.addEventListener('mouseleave', start);
        slider.addEventListener('touchstart', stop, { passive: true });
        slider.addEventListener('touchend', function () { setTimeout(start, 1500); }, { passive: true });
        var startX = null;
        slider.addEventListener('touchstart', function (ev) {
          startX = ev.touches[0].clientX;
        }, { passive: true });
        slider.addEventListener('touchend', function (ev) {
          if (startX === null) return;
          var dx = ev.changedTouches[0].clientX - startX;
          startX = null;
          if (Math.abs(dx) > 40) { go(current + (dx < 0 ? 1 : -1)); }
        }, { passive: true });
        document.addEventListener('visibilitychange', function () {
          if (document.hidden) { stop(); } else { start(); }
        });
        if ('IntersectionObserver' in window) {
          new IntersectionObserver(function (entries) {
            inView = entries[0].isIntersecting;
            if (inView) { start(); } else { stop(); }
          }, { threshold: 0.2 }).observe(slider);
        }
        show(0);
        start();
      })();
    

      // Mostra o CTA fixo depois que o hero sai da tela (só no celular, via CSS)
      (function () {
        var bar = document.getElementById('stickyCta');
        var link = bar.querySelector('a');
        function onScroll() {
          var show = window.scrollY > 520;
          bar.classList.toggle('show', show);
          bar.setAttribute('aria-hidden', show ? 'false' : 'true');
          link.tabIndex = show ? 0 : -1;
        }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
      })();
    
