/**
 * userspn – Lazy settings sections.
 *
 * The settings page renders only the header of each top-level Forms
 * section plus the official Data loader (the deferred mode of
 * USERSPN_Forms). The first time a section is opened, its fields are
 * fetched by AJAX and injected; before any save, every section that
 * has not been loaded yet is loaded first (in order), so the settings
 * request always carries the complete form: UsersPN saves settings
 * through the delegated submit handler in userspn-ajax.js, which
 * collects the values from the inputs present in the DOM.
 *
 * It coexists with the deferred extra-fields editor (1.1.134): that
 * placeholder lives inside the "Profile popup" section as plain html
 * content, so it arrives with this section load and keeps loading the
 * editor itself the first time its subsection is expanded, exactly as
 * before. No mechanism is duplicated.
 *
 * @package USERSPN
 */
(function () {
  'use strict';

  var cfg = window.userspnSettingsLazy || null;
  if (!cfg || !cfg.prefix) {
    return;
  }
  var P = cfg.prefix;
  var LAZY_ATTR = 'data-' + P + '-section-lazy';
  var AUTO_ATTR = 'data-' + P + '-section-autoload';

  function wrappersIn(root) {
    return Array.prototype.slice.call((root || document).querySelectorAll('[' + LAZY_ATTR + ']'));
  }

  function pendingIn(root) {
    return wrappersIn(root).filter(function (w) {
      return w.getAttribute('data-' + P + '-section-loaded') !== '1';
    });
  }

  function showError() {
    var fn = window[P + '_get_main_message'];
    if (typeof fn === 'function') {
      fn(cfg.errorMessage, 'red');
    }
  }

  function runInits(scope) {
    var upd = window[P + '_form_update'];
    if (typeof upd === 'function') {
      upd();
    }
    // Re-run the initialisations the settings page applies at load
    // (userspn-aux.js, userspn-forms.js) inside the new content:
    // html-multi sortables, custom selectors and WYSIWYG editors.
    if (window.jQuery) {
      var $ = window.jQuery;
      $(scope).find('.' + P + '-html-multi-wrapper').each(function () {
        var $w = $(this);
        if ($w.hasClass('ui-sortable') || !$w.children().length) {
          return;
        }
        if (typeof $.fn.sortable === 'function' && $w.find('.' + P + '-multi-sorting').length) {
          try { $w.sortable({ handle: '.' + P + '-multi-sorting' }); } catch (e) {}
        }
      });
      $(scope).find('.' + P + '-select').each(function () {
        var $s = $(this);
        if ($s.data(P + '-selector') || typeof $.fn.USERSPN_Selector !== 'function') {
          return;
        }
        try {
          if ($s.attr('multiple') == 'true') {
            $s.USERSPN_Selector({
              multiple: true,
              searchable: true,
              placeholder: typeof userspn_i18n !== 'undefined' ? userspn_i18n.select_options : ''
            });
          } else {
            $s.USERSPN_Selector();
          }
        } catch (e) {}
      });
      $(scope).find('textarea.' + P + '-wysiwyg').each(function () {
        var $t = $(this);
        if ($.trumbowyg && typeof userspn_trumbowyg !== 'undefined' && !$t.data('trumbowyg')) {
          try { $t.trumbowyg(); } catch (e) {}
        }
      });
    }
    document.dispatchEvent(new CustomEvent(P + '_section_loaded', { detail: { scope: scope } }));
  }

  function postSection(sectionId) {
    return new Promise(function (resolve, reject) {
      var data;
      if (cfg.mode === 'direct') {
        data = { action: P + '_settings_section_load', nonce: cfg.nonce, section_id: sectionId };
      } else {
        data = { action: P + '_ajax' };
        data[P + '_ajax_type'] = P + '_settings_section_load';
        data[P + '_ajax_nonce'] = cfg.nonce;
        data[P + '_section_id'] = sectionId;
      }
      window.jQuery.ajax({ url: cfg.ajaxUrl, method: 'POST', timeout: 30000, data: data, success: function (response) {
        var json = response;
        if (typeof json === 'string') {
          try { json = JSON.parse(json); } catch (e) { reject(e); return; }
        }
        var html = null;
        if (json && json.data && typeof json.data.html === 'string') {
          html = json.data.html;
        } else if (json && typeof json.html === 'string' && (json.error_key === '' || json.error_key === undefined)) {
          html = json.html;
        }
        if (html === null || html.replace(/\s+/g, '') === '') {
          reject(new Error('section load failed'));
          return;
        }
        resolve(html);
      } }).fail(reject);
    });
  }

  // Section loads are serialized through a single queue: every load
  // re-runs the full options render on the server, so firing several
  // in parallel (autoload plus rapid clicks) saturated the request
  // and sections appeared to hang. One request in flight, in order.
  var loadQueue = Promise.resolve();

  function loadSection(wrapper) {
    if (wrapper.getAttribute('data-' + P + '-section-loaded') === '1') {
      return Promise.resolve(wrapper);
    }
    if (wrapper._pnLazyPromise) {
      return wrapper._pnLazyPromise;
    }
    if (wrapper._pnLazyQueued) {
      return wrapper._pnLazyQueued;
    }
    var queued = loadQueue.then(function () { return doLoadSection(wrapper); });
    loadQueue = queued.catch(function () {});
    wrapper._pnLazyQueued = queued;
    var clear = function () {
      if (wrapper._pnLazyQueued === queued) {
        wrapper._pnLazyQueued = null;
      }
    };
    queued.then(clear, clear);
    return queued;
  }

  function doLoadSection(wrapper) {
    if (wrapper.getAttribute('data-' + P + '-section-loaded') === '1') {
      return Promise.resolve(wrapper);
    }
    if (wrapper._pnLazyPromise) {
      return wrapper._pnLazyPromise;
    }
    var sectionId = wrapper.getAttribute(LAZY_ATTR);
    var placeholder = wrapper.querySelector('[data-' + P + '-section-lazy-placeholder]');
    // The official Data loader prints hidden (it is the waiting
    // spinner shown during requests): reveal it while fetching, the
    // same convention as the deferred fields editor placeholder.
    var waiting = placeholder ? placeholder.querySelector('.' + P + '-waiting') : null;
    if (waiting) {
      waiting.classList.remove(P + '-display-none');
    }
    wrapper._pnLazyPromise = postSection(sectionId).then(function (html) {
      if (placeholder) {
        var tpl = document.createElement('template');
        tpl.innerHTML = html;
        placeholder.replaceWith(tpl.content);
      }
      wrapper.setAttribute('data-' + P + '-section-loaded', '1');
      runInits(wrapper);
      return wrapper;
    }).catch(function (err) {
      wrapper._pnLazyPromise = null;
      if (waiting) {
        waiting.classList.add(P + '-display-none');
      }
      // Persistent, readable error inside the section instead of an
      // endless spinner; opening the section again retries the load.
      if (placeholder) {
        var note = placeholder.querySelector('.' + P + '-lazy-error-note');
        if (!note) {
          note = document.createElement('div');
          note.className = P + '-lazy-error-note ' + P + '-text-align-center ' + P + '-p-20';
          placeholder.appendChild(note);
        }
        note.textContent = cfg.errorMessage || 'Error';
      }
      showError();
      throw err;
    });
    return wrapper._pnLazyPromise;
  }

  function loadAllIn(root) {
    var chain = Promise.resolve();
    wrappersIn(root).forEach(function (w) {
      chain = chain.then(function () { return loadSection(w); });
    });
    return chain;
  }

  function refireSubmit(form) {
    // UsersPN saves through the submit event (userspn-ajax.js), so
    // re-fire the event once every section is in the DOM; a native
    // form.submit() would bypass that handler entirely.
    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    }
  }

  // 1) Load a section the first time its toggle is clicked. Capture
  //    phase: the plugin toggle handler stops immediate propagation,
  //    so a normal delegated listener would never run (same lesson as
  //    UsersPN 1.1.135). Clicks on toggles of nested subsections find
  //    their already-loaded ancestor section and are a no-op here.
  document.addEventListener('click', function (e) {
    var toggle = e.target && e.target.closest ? e.target.closest('.' + P + '-toggle') : null;
    if (!toggle) {
      return;
    }
    var wrapper = toggle.closest('[' + LAZY_ATTR + ']');
    if (wrapper) {
      loadSection(wrapper).catch(function () {});
    }
  }, true);

  // 2) Save protection (native submits): never let the save run while
  //    any section of the form is still unloaded. Capture phase, so
  //    it runs before the delegated jQuery handler in userspn-ajax.js
  //    collects the field values from the DOM.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.classList || !form.classList.contains(P + '-form')) {
      return;
    }
    if (form.getAttribute('data-' + P + '-lazy-ready') === '1') {
      return;
    }
    if (!pendingIn(form).length) {
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();
    loadAllIn(form).then(function () {
      form.setAttribute('data-' + P + '-lazy-ready', '1');
      refireSubmit(form);
    }).catch(function () {
      showError();
    });
  }, true);

  // 3) Save protection (jQuery-triggered submits): a few settings
  //    flows fire the save with jQuery's .trigger('submit'), which
  //    never dispatches a native event for the capture listener
  //    above. This delegated handler is registered at script run —
  //    before the one userspn-ajax.js registers on document ready —
  //    so it runs first in jQuery's chain for the settings form and
  //    can hold the save until every section is loaded; it then
  //    re-fires a native submit, which flows through path 2 (already
  //    marked ready) into the real save handler.
  if (window.jQuery) {
    window.jQuery(document).on('submit', '#' + P + '_form', function (e) {
      var form = this;
      if (form.getAttribute('data-' + P + '-lazy-ready') === '1') {
        return;
      }
      if (!pendingIn(form).length) {
        return;
      }
      e.preventDefault();
      e.stopImmediatePropagation();
      loadAllIn(form).then(function () {
        form.setAttribute('data-' + P + '-lazy-ready', '1');
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
      }).catch(function () {
        showError();
      });
    });
  }

  // 4) Save protection (footer Save button): the fixed footer button
  //    dispatches the submit event itself, so intercept its click in
  //    capture phase, load everything first, then re-fire the click.
  document.addEventListener('click', function (e) {
    var saveSelector = cfg.saveSelector || ('#' + P + '-save-settings, #' + cfg.slug + '-save-settings');
    var btn = e.target && e.target.closest ? e.target.closest(saveSelector) : null;
    if (!btn || btn.getAttribute('data-' + P + '-lazy-ready') === '1') {
      return;
    }
    var scope = document.querySelector('form.' + P + '-form');
    if (!scope) {
      return;
    }
    if (!pendingIn(scope).length) {
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();
    loadAllIn(scope).then(function () {
      btn.setAttribute('data-' + P + '-lazy-ready', '1');
      btn.click();
    }).catch(function () {
      showError();
    });
  }, true);

  // 5) The first section (the one that heads the page) loads
  //    automatically on page load, through the same mechanism.
  function openSection(wrapper) {
    // Same end state as the plugin's own toggle handler: content
    // visible and the toggle icon switched from 'add' to 'clear'.
    var content = null;
    for (var i = 0; i < wrapper.children.length; i++) {
      if (wrapper.children[i].classList && wrapper.children[i].classList.contains(P + '-toggle-content')) {
        content = wrapper.children[i];
        break;
      }
    }
    if (content) {
      content.classList.remove(P + '-display-none-soft');
      content.style.display = '';
      if (window.jQuery) {
        window.jQuery(content).show();
      }
    }
    var icon = wrapper.querySelector('.' + P + '-toggle .material-icons-outlined, .' + P + '-toggle i');
    if (icon) {
      icon.textContent = 'clear';
    }
  }

  function autoload() {
    wrappersIn(document).forEach(function (w) {
      if (w.hasAttribute(AUTO_ATTR)) {
        // The first section must not only load but be OPEN on
        // arrival, exactly as it was before deferred loading; open
        // it on failure too, so the error state is visible.
        loadSection(w).then(function () {
          openSection(w);
        }, function () {
          openSection(w);
        });
      }
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', autoload);
  } else {
    autoload();
  }
})();
