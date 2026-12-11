      // Repasse de UTMs + fbclid para o checkout Cakto (atribuição cross-domain).
      // O InitiateCheckout fica no cookies.js, no clique, sem segurar a navegação.
      (function () {
        var KEYS = ["utm_source", "utm_medium", "utm_campaign", "utm_content", "utm_term", "fbclid"];
        function applyParams() {
          var incoming = new URLSearchParams(window.location.search);
          var params = new URLSearchParams();
          KEYS.forEach(function (key) {
            var v = incoming.get(key);
            if (v) params.set(key, v);
          });
          if (!params.toString()) return;
          document.querySelectorAll("a[data-checkout]").forEach(function (link) {
            var href = link.getAttribute("href") || "";
            if (href.indexOf("pay.cakto.com.br") < 0) return;
            var url;
            try { url = new URL(href, window.location.origin); } catch (e) { return; }
            params.forEach(function (value, key) {
              if (!url.searchParams.has(key)) url.searchParams.set(key, value);
            });
            link.setAttribute("href", url.toString());
          });
        }
        if (document.readyState === "loading") {
          document.addEventListener("DOMContentLoaded", applyParams);
        } else {
          applyParams();
        }
        // Garante o repasse também no clique, caso o href seja reescrito depois.
        document.addEventListener("click", function (ev) {
          var link = ev.target && ev.target.closest ? ev.target.closest("a[data-checkout]") : null;
          if (!link) return;
          applyParams();
        });
      })();
    
