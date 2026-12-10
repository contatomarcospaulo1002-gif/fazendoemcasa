(function () {
  var KEY = "cookie_consent";
  var PIXEL_ID = window.__PRODUCT_PIXEL_ID || "3006211113066499";
  var banner = document.getElementById("cookie-banner");
  var btnAccept = document.getElementById("cookie-accept");
  var btnRefuse = document.getElementById("cookie-refuse");
  var settingsLinks = document.querySelectorAll("a[data-cookie-settings]");
  var pixelLoaded = false;
  var trackingAllowed = false;
  var pageViewSent = false;
  // Só a /28-dias-br/ marca o <html> com este atributo. Sem ele, o Pixel
  // continua esperando o aceite (páginas em que o consentimento é obrigatório).
  var pixelNoticeOnly = document.documentElement.getAttribute("data-pixel-notice") === "informational";

  function getConsent() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; }
  }
  function setConsent(v) {
    try { localStorage.setItem(KEY, v); } catch (e) {}
  }
  function showBanner() {
    if (banner) {
      banner.hidden = false;
      banner.setAttribute("aria-hidden", "false");
    }
  }
  function hideBanner() {
    if (banner) {
      banner.hidden = true;
      banner.setAttribute("aria-hidden", "true");
    }
  }

  function deleteMetaCookies() {
    var names = ["_fbp", "_fbc"];
    var hostname = location.hostname;
    var domains = ["", hostname];
    if (hostname.indexOf(".") !== -1) {
      domains.push("." + hostname);
      var parts = hostname.split(".");
      if (parts.length >= 2) {
        domains.push("." + parts.slice(-2).join("."));
      }
    }
    names.forEach(function (name) {
      domains.forEach(function (domain) {
        var base = name + "=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/; Max-Age=0";
        if (domain) {
          document.cookie = base + "; domain=" + domain;
        } else {
          document.cookie = base;
        }
      });
    });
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
      if (!trackingAllowed && isTrackCommand(cmd)) {
        return;
      }
      if (!trackingAllowed && cmd === "consent" && arguments[1] === "grant") {
        return;
      }
      return orig.apply(this, arguments);
    }
    var k;
    for (k in orig) {
      if (Object.prototype.hasOwnProperty.call(orig, k)) {
        guarded[k] = orig[k];
      }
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

  function revokeTracking() {
    trackingAllowed = false;
    try {
      if (typeof fbq === "function") {
        // ensure guard is on so later auto track is dropped
        guardFbq();
        fbq("consent", "revoke");
      }
    } catch (e) {}
    deleteMetaCookies();
  }

  function loadPixel() {
    trackingAllowed = true;
    if (pixelLoaded) {
      try {
        guardFbq();
        if (typeof fbq === "function") {
          fbq("consent", "grant");
          if (!pageViewSent) {
            fbq("track", "PageView");
            pageViewSent = true;
          }
        }
      } catch (e) {}
      return;
    }
    pixelLoaded = true;
    pageViewSent = true;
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
        // Guard AFTER Meta has replaced/enhanced the stub
        guardFbq();
      };
      s = b.getElementsByTagName(e)[0];
      s.parentNode.insertBefore(t, s);
    })(window, document, "script", "https://connect.facebook.net/en_US/fbevents.js");
    fbq("set", "autoConfig", false, PIXEL_ID);
    fbq("init", PIXEL_ID);
    fbq("track", "PageView");
  }

  window.hasTrackingConsent = function () {
    if (pixelNoticeOnly) return trackingAllowed;
    return trackingAllowed && getConsent() === "accepted";
  };

  var consent = getConsent();
  if (pixelNoticeOnly) {
    loadPixel();
    if (consent) hideBanner();
    else showBanner();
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

  function onRefuseCapture(ev) {
    if (pixelNoticeOnly) {
      setConsent("noticed");
      hideBanner();
      if (ev && ev.stopPropagation) ev.stopPropagation();
      return;
    }
    trackingAllowed = false;
    setConsent("refused");
    revokeTracking();
    hideBanner();
    if (ev && ev.stopPropagation) ev.stopPropagation();
  }
  if (btnRefuse) {
    btnRefuse.addEventListener("click", onRefuseCapture, true);
  }
  if (banner) {
    banner.addEventListener(
      "click",
      function (ev) {
        var t = ev.target;
        if (t && (t.id === "cookie-refuse" || (t.closest && t.closest("#cookie-refuse")))) {
          onRefuseCapture(ev);
        }
      },
      true
    );
  }
  settingsLinks.forEach(function (el) {
    el.addEventListener(
      "click",
      function (ev) {
        ev.preventDefault();
        showBanner();
      },
      true
    );
  });

  // /28-dias-br/: init e PageView disparam na abertura, uma vez.
  // O Ok do aviso só esconde o banner e não envia outro PageView.
})();
