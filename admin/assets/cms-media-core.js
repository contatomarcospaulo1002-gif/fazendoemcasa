/* Central CMS — biblioteca de mídia: núcleo. */
(function (global) {
  'use strict';

  var projectId = global.CMS_PROJECT_ID;

  var state = {
    csrfToken: '',
    media: [],
    filter: '',
    onlyUnused: false
  };

  function esc(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  /* Lê JSON sem rebentar com "Unexpected end of JSON input" quando o
     servidor devolve corpo vazio (ex.: erro 500 sem JSON). */
  function safeJson(res) {
    return res.text().then(function (text) {
      if (!text) {
        throw new Error('O servidor não respondeu (HTTP ' + res.status + '). Corre as migrações: php admin/cms/bin/migrate.php');
      }
      var data;
      try {
        data = JSON.parse(text);
      } catch (e) {
        throw new Error('Resposta inválida do servidor (HTTP ' + res.status + ').');
      }
      if (!res.ok || !data.ok) {
        var err = new Error(data.error || 'Falha na requisição.');
        err.payload = data;
        throw err;
      }
      return data;
    });
  }

  function api(url, options) {
    return fetch(url, Object.assign({ credentials: 'same-origin' }, options || {}))
      .then(safeJson);
  }

  function baseUrl() {
    return '/admin/api/cms-media.php?project=' + encodeURIComponent(projectId);
  }

  function postAction(action, body) {
    return api(baseUrl() + '&action=' + encodeURIComponent(action), {
      method: 'POST',
      headers: { 'X-CSRF-Token': state.csrfToken, 'Content-Type': 'application/json' },
      body: JSON.stringify(body || {})
    });
  }

  function load() {
    var url = baseUrl() + (state.onlyUnused ? '&unused=1' : '');
    return api(url).then(function (data) {
      state.csrfToken = data.csrfToken || state.csrfToken;
      state.media = data.media || [];
      return data;
    });
  }

  function isVideo(m) {
    return String(m && m.mime || '').indexOf('video/') === 0;
  }

  function upload(files) {
    var list = Array.prototype.slice.call(files || []);
    if (!list.length) { return Promise.resolve({ uploaded: 0 }); }

    var done = 0;
    var errors = [];

    function next() {
      if (!list.length) {
        return Promise.resolve({ uploaded: done, errors: errors });
      }
      var file = list.shift();
      var form = new FormData();
      form.append('file', file);
      form.append('category', file.type.indexOf('video/') === 0 ? 'video' : 'geral');

      return fetch(baseUrl() + '&action=upload', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-CSRF-Token': state.csrfToken },
        body: form
      }).then(safeJson).then(function (data) {
        done++;
        if (data.csrfToken) { state.csrfToken = data.csrfToken; }
        return next();
      }).catch(function (err) {
        errors.push(file.name + ': ' + err.message);
        return next();
      });
    }

    return next();
  }

  function formatSize(bytes) {
    var n = Number(bytes) || 0;
    if (n < 1024) { return n + ' B'; }
    if (n < 1048576) { return (n / 1024).toFixed(0) + ' KB'; }
    return (n / 1048576).toFixed(1) + ' MB';
  }

  global.CmsMedia = {
    projectId: projectId,
    state: state,
    esc: esc,
    api: api,
    baseUrl: baseUrl,
    postAction: postAction,
    load: load,
    upload: upload,
    formatSize: formatSize,
    isVideo: isVideo
  };
})(window);
