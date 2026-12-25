(function($) {
  'use strict';

  var userspnReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var userspnFocusableSelector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  window.USERSPN_Popups = {
    open: function(popup, options = {}) {
      var popupElement = typeof popup === 'string' ? $('#' + popup) : popup;

      if (!popupElement.length) {
        return;
      }

      // Remember the element that had focus so it can be restored on close
      popupElement.data('userspnReturnFocus', document.activeElement);

      // Resolve and place the overlay at body level FIRST, then the popup:
      // the popup must land after the overlay in the DOM so it paints above
      // it even if their z-index values ever tie.
      // Use only the first global overlay (ignore any nested/duplicate overlays)
      var $overlay = $('body > .userspn-popup-overlay').first();
      if (!$overlay.length) {
        $overlay = $('.userspn-popup-overlay').first();
        $('body').append($overlay);
      }

      // Move the popup to body (after the overlay) to escape any stacking
      // context (e.g. WordPress block navigation uses z-index that traps
      // child elements)
      if (!popupElement.parent().is('body')) {
        $('body').append(popupElement);
      }

      if (typeof options.beforeShow === 'function') {
        options.beforeShow();
      }

      // Show overlay
      if (userspnReducedMotion) {
        $overlay.removeClass('userspn-display-none-soft').show();
        popupElement.addClass('userspn-popup-active').show();
      } else {
        $overlay.removeClass('userspn-display-none-soft').fadeIn('fast');
        popupElement.addClass('userspn-popup-active').fadeIn('fast');
      }
      document.body.classList.add('userspn-popup-open');

      // Move focus inside the dialog
      var focusables = popupElement.find(userspnFocusableSelector).filter(':visible');
      if (focusables.length) {
        focusables.first().focus();
      } else {
        var content = popupElement.find('.userspn-popup-content').first();
        content.attr('tabindex', '-1').focus();
      }

      // Add close button if not present
      if (!popupElement.find('.userspn-popup-close').length) {
        var closeButton = $('<button type="button" class="userspn-popup-close-wrapper" aria-label="Close"><i class="material-icons-outlined" aria-hidden="true">close</i></button>');
        closeButton.on('click', function() {
          USERSPN_Popups.close();
        });
        popupElement.find('.userspn-popup-content').append(closeButton);
      }

      // Store and call callbacks if provided
      if (options.beforeShow) {
        popupElement.data('beforeShow', options.beforeShow);
      }
      if (options.afterClose) {
        popupElement.data('afterClose', options.afterClose);
      }
    },

    close: function() {
      // Capture the element to return focus to before hiding
      var returnFocus = null;
      $('.userspn-popup').each(function() {
        var stored = $(this).data('userspnReturnFocus');
        if (stored) {
          returnFocus = stored;
          $(this).removeData('userspnReturnFocus');
        }
      });

      // Hide all popups
      if (userspnReducedMotion) {
        $('.userspn-popup').hide();
        $('body > .userspn-popup-overlay').first().hide().addClass('userspn-display-none-soft');
      } else {
        $('.userspn-popup').fadeOut('fast');

        // Hide overlay (only the global body-level overlay)
        $('body > .userspn-popup-overlay').first().fadeOut('fast', function() {
          $(this).addClass('userspn-display-none-soft');
        });
      }

      // Call afterClose callback if exists
      $('.userspn-popup').each(function() {
        const afterClose = $(this).data('afterClose');
        if (typeof afterClose === 'function') {
          afterClose();
          $(this).removeData('afterClose');
        }
      });

      document.body.classList.remove('userspn-popup-open');

      // Return focus to the element that opened the popup
      if (returnFocus && document.contains(returnFocus)) {
        returnFocus.focus();
      }
    }
  };

  // Initialize popup functionality
  $(document).ready(function() {
    // Close popup when clicking overlay
    $(document).on('click', '.userspn-popup-overlay', function(e) {
      // Only close if the click was directly on the overlay
      if (e.target === this) {
        USERSPN_Popups.close();
      }
    });

    // Prevent clicks inside popup from bubbling up to the overlay
    $(document).on('click', '.userspn-popup', function(e) {
      e.stopPropagation();
    });

    // Close popup when pressing ESC key
    $(document).on('keyup', function(e) {
      if (e.keyCode === 27) { // ESC key
        USERSPN_Popups.close();
      }
    });

    // Focus trap: keep Tab navigation inside the topmost open popup
    $(document).on('keydown', function(e) {
      if (e.key !== 'Tab') {
        return;
      }
      var openPopups = $('.userspn-popup').filter(':visible');
      if (!openPopups.length) {
        return;
      }
      var popupElement = openPopups.last();
      var focusables = popupElement.find(userspnFocusableSelector).filter(':visible');
      if (!focusables.length) {
        e.preventDefault();
        return;
      }
      var first = focusables.first()[0];
      var last = focusables.last()[0];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      } else if (!popupElement[0].contains(document.activeElement)) {
        e.preventDefault();
        first.focus();
      }
    });

    // Close popup when clicking close button
    $(document).on('click', '.userspn-popup-close, .userspn-popup-close-wrapper', function(e) {
      e.preventDefault();
      USERSPN_Popups.close();
    });
  });
})(jQuery); 