(function () {
  'use strict';
  var saveBtn = document.getElementById('userspn-settings-save');
  var exportBtn = document.getElementById('userspn-settings-export');
  var importBtn = document.getElementById('userspn-settings-import');
  var fileInput = document.getElementById('userspn-settings-import-file');
  if (!saveBtn) return;

  var menuToggle = document.getElementById('wp-admin-bar-menu-toggle');
  var footer = document.getElementById('userspn-settings-footer');
  if (menuToggle && footer) {
    menuToggle.addEventListener('click', function () {
      setTimeout(function () {
        footer.style.display = document.body.classList.contains('wp-responsive-open') ? 'none' : '';
      }, 0);
    });
  }

  /* Inject save-spinner keyframes */
  var spinStyle = document.createElement('style');
  spinStyle.textContent = '@keyframes userspn-save-spin{to{transform:rotate(360deg)}}';
  document.head.appendChild(spinStyle);

  /* Save — dispatch submit on the form */
  saveBtn.addEventListener('click', function () {
    var form = document.getElementById('userspn_form');
    if (!form) return;

    /* Show loader next to button */
    saveBtn.disabled = true;
    var prev = saveBtn.parentNode.querySelector('.userspn-save-loader');
    if (prev) prev.remove();
    var loader = document.createElement('span');
    loader.className = 'userspn-save-loader';
    loader.style.cssText = 'display:inline-block;width:18px;height:18px;margin-left:8px;vertical-align:middle;border:2px solid rgba(0,0,0,.15);border-top-color:currentColor;border-radius:50%;animation:userspn-save-spin .6s linear infinite;';
    saveBtn.parentNode.insertBefore(loader, saveBtn.nextSibling);

    /* Hide loader when AJAX completes */
    jQuery(document).one('ajaxComplete', function () {
      saveBtn.disabled = false;
      if (loader.parentNode) loader.remove();
    });

    jQuery(form).trigger('submit');
  });

  // Hide banner image
  var bannerHideBtn = document.getElementById('userspn-banner-hide-btn');
  if (bannerHideBtn) {
    bannerHideBtn.addEventListener('click', function () {
      if (!confirm(userspnSettingsFooter.i18n.confirmHideBanner)) return;

      var wrapper = bannerHideBtn.closest('.userspn-banner-wrapper');
      if (!wrapper) return;

      var overlay = document.createElement('div');
      overlay.className = 'userspn-banner-loader-overlay';
      overlay.innerHTML = '<div class="userspn-waiting userspn-display-block"><div class="userspn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>';
      wrapper.appendChild(overlay);
      bannerHideBtn.style.display = 'none';

      var fd = new FormData();
      fd.append('action', 'userspn_ajax');
      fd.append('userspn_ajax_type', 'userspn_hide_banner');
      fd.append('userspn_ajax_nonce', userspnSettingsFooter.nonce);

      fetch(userspnSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res.error_key) {
            wrapper.style.transition = 'opacity 0.3s';
            wrapper.style.opacity = '0';
            setTimeout(function () { wrapper.remove(); }, 300);

            var bannerCheckbox = document.getElementById('userspn_show_banner');
            if (bannerCheckbox) {
              bannerCheckbox.checked = false;
              bannerCheckbox.dispatchEvent(new Event('change', { bubbles: true }));
            }
          } else {
            overlay.remove();
            bannerHideBtn.style.display = '';
          }
        })
        .catch(function () {
          overlay.remove();
          bannerHideBtn.style.display = '';
        });
    });
  }

  exportBtn.addEventListener('click', function () {
    var fd = new FormData();
    fd.append('action', 'userspn_ajax');
    fd.append('userspn_ajax_type', 'userspn_settings_export');
    fd.append('userspn_ajax_nonce', userspnSettingsFooter.nonce);
    fetch(userspnSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.error_key) { if (typeof userspn_get_main_message === 'function') userspn_get_main_message(userspnSettingsFooter.i18n.exportError, 'red'); return; }
        var blob = new Blob([JSON.stringify(res.settings, null, 2)], { type: 'application/json' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'userspn-settings-' + new Date().toISOString().slice(0, 10) + '.json';
        document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
      })
      .catch(function () { if (typeof userspn_get_main_message === 'function') userspn_get_main_message(userspnSettingsFooter.i18n.exportError, 'red'); });
  });

  importBtn.addEventListener('click', function () { fileInput.value = ''; fileInput.click(); });

  fileInput.addEventListener('change', function () {
    var file = fileInput.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function (e) {
      var data;
      try { data = JSON.parse(e.target.result); } catch (err) { if (typeof userspn_get_main_message === 'function') userspn_get_main_message(userspnSettingsFooter.i18n.invalidFile, 'red'); return; }
      if (!confirm(userspnSettingsFooter.i18n.confirmImport)) return;
      var fd = new FormData();
      fd.append('action', 'userspn_ajax');
      fd.append('userspn_ajax_type', 'userspn_settings_import');
      fd.append('userspn_ajax_nonce', userspnSettingsFooter.nonce);
      fd.append('settings', JSON.stringify(data));
      fetch(userspnSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.error_key) { if (typeof userspn_get_main_message === 'function') userspn_get_main_message(res.error_content || userspnSettingsFooter.i18n.importError, 'red'); return; }
          if (typeof userspn_get_main_message === 'function') userspn_get_main_message(userspnSettingsFooter.i18n.importSuccess, 'green');
          setTimeout(function () { location.reload(); }, 1500);
        })
        .catch(function () { if (typeof userspn_get_main_message === 'function') userspn_get_main_message(userspnSettingsFooter.i18n.importError, 'red'); });
    };
    reader.readAsText(file);
  });

  // ── Repeat tutorial ──────────────────────────────────────────

  var repeatTutorialBtn = document.getElementById('userspn-settings-repeat-tutorial');
  if (repeatTutorialBtn) {
    repeatTutorialBtn.addEventListener('click', function () {
      repeatTutorialBtn.disabled = true;
      var fd = new FormData();
      fd.append('action', 'userspn_ajax');
      fd.append('userspn_ajax_type', 'userspn_reset_tutorial');
      fd.append('userspn_ajax_nonce', userspnSettingsFooter.nonce);
      fetch(userspnSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.error_key) { repeatTutorialBtn.disabled = false; return; }
          location.reload();
        })
        .catch(function () { repeatTutorialBtn.disabled = false; });
    });
  }

  // ── Recommended plugins ──────────────────────────────────────

  var rpBtn   = document.getElementById('userspn-settings-recommended');
  var rpPopup = document.getElementById('userspn-recommended-plugins');

  if (rpBtn && rpPopup) {
    rpBtn.addEventListener('click', function () {
      if (window.USERSPN_Popups) {
        USERSPN_Popups.open('userspn-recommended-plugins');
      }
    });

    rpPopup.addEventListener('click', function (e) {
      var installBtn  = e.target.closest('.pn-cm-rp-install');
      var activateBtn = e.target.closest('.pn-cm-rp-activate');

      if (installBtn)  handleRpInstall(installBtn);
      if (activateBtn) handleRpActivate(activateBtn);
    });
  }

  function handleRpInstall(btn) {
    var slug      = btn.getAttribute('data-slug');
    var card      = btn.closest('.pn-cm-rp-card');
    var actionDiv = card.querySelector('.pn-cm-rp-action');
    var i18n      = userspnSettingsFooter.i18n;

    btn.disabled    = true;
    btn.textContent = i18n.installing;

    var fd = new FormData();
    fd.append('action', 'userspn_ajax');
    fd.append('userspn_ajax_type', 'userspn_install_plugin');
    fd.append('userspn_ajax_nonce', userspnSettingsFooter.nonce);
    fd.append('slug', slug);

    fetch(userspnSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.error_key) {
          btn.disabled    = false;
          btn.textContent = 'Install';
          if (typeof userspn_get_main_message === 'function') {
            userspn_get_main_message(res.error_content || i18n.installError, 'red');
          }
          return;
        }
        actionDiv.innerHTML = '<button type="button" class="userspn-btn userspn-btn-mini userspn-btn-transparent pn-cm-rp-activate" data-slug="' + slug + '">' + i18n.activate + '</button>';
        updateRpBadge(-1);
      })
      .catch(function () {
        btn.disabled    = false;
        btn.textContent = 'Install';
        if (typeof userspn_get_main_message === 'function') {
          userspn_get_main_message(i18n.installError, 'red');
        }
      });
  }

  function handleRpActivate(btn) {
    var slug      = btn.getAttribute('data-slug');
    var card      = btn.closest('.pn-cm-rp-card');
    var actionDiv = card.querySelector('.pn-cm-rp-action');
    var i18n      = userspnSettingsFooter.i18n;

    btn.disabled    = true;
    btn.textContent = i18n.activating;

    var fd = new FormData();
    fd.append('action', 'userspn_ajax');
    fd.append('userspn_ajax_type', 'userspn_activate_plugin');
    fd.append('userspn_ajax_nonce', userspnSettingsFooter.nonce);
    fd.append('slug', slug);

    fetch(userspnSettingsFooter.ajaxUrl, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.error_key) {
          btn.disabled    = false;
          btn.textContent = i18n.activate;
          if (typeof userspn_get_main_message === 'function') {
            userspn_get_main_message(res.error_content || i18n.activateError, 'red');
          }
          return;
        }
        actionDiv.innerHTML = '<span class="pn-cm-rp-active-badge">' + i18n.active + '</span>';
        var settingsUrl = (userspnSettingsFooter.settingsPages || {})[slug];
        if (settingsUrl) {
          window.open(settingsUrl, '_blank');
        }
      })
      .catch(function () {
        btn.disabled    = false;
        btn.textContent = i18n.activate;
        if (typeof userspn_get_main_message === 'function') {
          userspn_get_main_message(i18n.activateError, 'red');
        }
      });
  }

  function updateRpBadge(delta) {
    var badge = document.querySelector('.pn-cm-rp-badge');
    if (!badge) return;
    var count = parseInt(badge.textContent, 10) + delta;
    if (count <= 0) {
      badge.remove();
    } else {
      badge.textContent = count;
    }
  }
})();
