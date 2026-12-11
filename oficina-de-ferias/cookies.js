(function () {
  var KEY = "cookie_consent";
  var PIXEL_ID = window.__PRODUCT_PIXEL_ID || "1171373712070268";
  var banner = document.getElementById("cookie-banner");
  var btnAccept = document.getElementById("cookie-accept");
  var settingsLinks = document.querySelectorAll("a[data-cookie-settings]");
  var pixelLoaded = false;
  var trackingAllowed = false;
  var landingEventsSent = false;
  // Só páginas com data-pixel-notice="informational" (esta e a /28-dias-br/)
  // carregam o Pixel na abertura. O Ok do aviso só esconde a faixa.
  var pixelNoticeOnly = document.documentElement.getAttribute("data-pixel-notice") === "informational";

  function getConsent() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; }
  }
  function setConsent(v) {
    try { localStorage.setItem(KEY, v); } catch (e) {}
  }
  function syncCookieSpace() {
    var cookieH = 0;
    if (banner && !banner.hidden) cookieH = banner.offsetHeight;
    var sticky = document.getElementById("stickyCta");
    var stickyH = 0;
    if (sticky && window.getComputedStyle(sticky).display !== "none") {
      stickyH = sticky.offsetHeight;
    }
    if (sticky) sticky.style.bottom = cookieH ? cookieH + "px" : "";
    var total = cookieH + stickyH;
    document.body.style.paddingBottom = total ? total + "px" : "";
  }
  function showBanner() {
    if (banner) {
      banner.hidden = false;
      banner.setAttribute("aria-hidden", "false");
    }
    syncCookieSpace();
  }
  function hideBanner() {
    if (banner) {
      banner.hidden = true;
      banner.setAttribute("aria-hidden", "true");
    }
    syncCookieSpace();
  }
  function blocksCookieBar(el) {
    if (!el) return false;
    var rect = el.getBoundingClientRect();
    return rect.bottom > window.innerHeight - 72 && rect.top < window.innerHeight;
  }
  function heroCtaCovered() {
    return blocksCookieBar(document.querySelector(".hero a.cta"));
  }
  function scheduleNotice() {
    var revealed = false;
    function reveal() {
      if (revealed || getConsent()) return;
      // Faixa fina só depois de rolar, e nunca por cima do botão principal.
      if (window.scrollY < 8) return;
      if (heroCtaCovered()) return;
      revealed = true;
      showBanner();
    }
    window.addEventListener("scroll", reveal, { passive: true });
    window.addEventListener("scroll", syncCookieSpace, { passive: true });
    window.addEventListener("resize", function () {
      reveal();
      syncCookieSpace();
    });
    var sticky = document.getElementById("stickyCta");
    if (sticky && window.MutationObserver) {
      new MutationObserver(syncCookieSpace).observe(sticky, {
        attributes: true,
        attributeFilter: ["class", "hidden"]
      });
    }
    syncCookieSpace();
  }

  function isTrackCommand(cmd) {
    return cmd === "track" || cmd === "trackCustom" || cmd === "trackSingle" || cmd === "trackSingleCustom";
  }

  function guardFbq() {
    if (typeof window.fbq !== "function") return;
    if (window.fbq.__consentGuarded) return;
    var orig = window.fbq;
    function guarded() {
      var cmd = arguments[0];
      if (!trackingAllowed && isTrackCommand(cmd)) return;
      if (!trackingAllowed && cmd === "consent" && arguments[1] === "grant") return;
      return orig.apply(this, arguments);
    }
    var k;
    for (k in orig) {
      if (Object.prototype.hasOwnProperty.call(orig, k)) guarded[k] = orig[k];
    }
    guarded.callMethod = function () {
      return guarded.apply(null, arguments);
    };
    guarded.queue = orig.queue || [];
    guarded.push = guarded;
    guarded.loaded = orig.loaded;
    guarded.version = orig.version;
    guarded.__consentGuarded = true;
    window.fbq = guarded;
    if (window._fbq) window._fbq = guarded;
  }

  function trackLandingEvents() {
    if (landingEventsSent || typeof fbq !== "function") return;
    landingEventsSent = true;
    try {
      fbq("track", "PageView");
      fbq("track", "ViewContent", {
        content_name: "Oficina de Férias",
        value: 19.90,
        currency: "BRL"
      });
    } catch (e) {}
  }

  function loadPixel() {
    trackingAllowed = true;
    if (pixelLoaded) {
      try {
        guardFbq();
        if (typeof fbq === "function") {
          fbq("consent", "grant");
          trackLandingEvents();
        }
      } catch (e) {}
      return;
    }
    pixelLoaded = true;
    !(function (f, b, e, v, n, t, s) {
      if (f.fbq) return;
      n = f.fbq = function () {
        n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
      };
      if (!f._fbq) f._fbq = n;
      n.push = n;
      n.loaded = !0;
      n.version = "2.0";
      n.queue = [];
      t = b.createElement(e);
      t.async = !0;
      t.src = v;
      t.onload = function () {
        guardFbq();
      };
      s = b.getElementsByTagName(e)[0];
      s.parentNode.insertBefore(t, s);
    })(window, document, "script", "https://connect.facebook.net/en_US/fbevents.js");
    try {
      fbq("set", "autoConfig", false, PIXEL_ID);
      fbq("init", PIXEL_ID);
      trackLandingEvents();
    } catch (e) {}
  }

  window.hasTrackingConsent = function () {
    if (pixelNoticeOnly) return trackingAllowed;
    return trackingAllowed && getConsent() === "accepted";
  };

  var consent = getConsent();
  if (pixelNoticeOnly) {
    loadPixel();
    if (consent) hideBanner();
    else scheduleNotice();
  } else if (consent === "accepted") {
    hideBanner();
    loadPixel();
  } else if (consent === "refused") {
    hideBanner();
    trackingAllowed = false;
  } else {
    showBanner();
  }

  if (btnAccept) {
    btnAccept.addEventListener("click", function () {
      setConsent(pixelNoticeOnly ? "noticed" : "accepted");
      hideBanner();
      if (!pixelNoticeOnly) loadPixel();
    });
  }
  settingsLinks.forEach(function (el) {
    el.addEventListener("click", function (ev) {
      ev.preventDefault();
      showBanner();
    });
  });

  window.addEventListener("resize", syncCookieSpace);
  syncCookieSpace();

  function checkoutValue(href) {
    if (!href) return null;
    if (href.indexOf("3b7za32_1445590") !== -1) return 10.0;
    if (href.indexOf("c3iw934_1417333") !== -1) return 19.9;
    return null;
  }

  // Um listener só, no clique, sem preventDefault: a ida ao checkout não espera o Pixel.
  document.addEventListener("click", function (ev) {
    var link = ev.target && ev.target.closest ? ev.target.closest("a") : null;
    if (!link) return;
    var href = link.getAttribute("href") || "";
    if (href.indexOf("pay.cakto.com.br") === -1) return;
    var value = checkoutValue(href);
    if (value == null || typeof fbq !== "function") return;
    try {
      fbq("track", "InitiateCheckout", { value: value, currency: "BRL" });
    } catch (e) {}
  });
})();
