(function($) {
    'use strict';

    // userspn-recaptcha-settings-test-20261224: handler for the
    // "Test reCAPTCHA" button in the Security settings section. It
    // asks Google for a fresh token with the Site Key currently in
    // the form (action "settings_test") and sends it to the plugin's
    // own AJAX endpoint, which verifies it against Google with the
    // SAVED Secret Key. The verdict is rendered in place, next to the
    // button, with the Data loader shown while the check runs.
    window.userspn_test_recaptcha = function() {
        var $button = $('#userspn_recaptcha_test_button');
        var $loader = $('#userspn-recaptcha-test-loader');
        var $result = $('#userspn-recaptcha-test-result');
        var i18n = window.userspn_recaptcha_test_i18n || {};
        var siteKey = $.trim($('#userspn_recaptcha_site_key').val() || '');

        function render(headline, messages) {
            $result.empty();
            if (headline) {
                $result.append($('<p></p>').append($('<strong></strong>').text(headline)));
            }
            if (messages && messages.length) {
                var $list = $('<ul></ul>');
                $.each(messages, function(_, message) {
                    $list.append($('<li></li>').text(message));
                });
                $result.append($list);
            }
        }

        function finish() {
            $loader.addClass('userspn-display-none');
            $button.prop('disabled', false);
        }

        if (!siteKey) {
            render('', [i18n.not_configured || 'reCAPTCHA keys are not configured yet: save a Site Key and a Secret Key first, then run the test.']);
            return;
        }

        $button.prop('disabled', true);
        $result.empty();
        $loader.removeClass('userspn-display-none');

        function sendToken(token) {
            $.post(userspn_ajax.ajax_url, {
                action: 'userspn_ajax',
                userspn_ajax_type: 'userspn_recaptcha_test',
                userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
                userspn_recaptcha_token: token || ''
            }, function(response) {
                if (response && !response.error_key) {
                    render(
                        response.success
                            ? (i18n.success_headline || 'reCAPTCHA test passed.')
                            : (i18n.failure_headline || 'reCAPTCHA test failed.'),
                        response.messages || []
                    );
                } else {
                    render('', [i18n.request_failed || 'The test request could not be completed. Please try again.']);
                }
            }).fail(function() {
                render('', [i18n.request_failed || 'The test request could not be completed. Please try again.']);
            }).always(finish);
        }

        function executeWithGoogle() {
            grecaptcha.ready(function() {
                grecaptcha.execute(siteKey, {action: 'settings_test'}).then(function(token) {
                    sendToken(token);
                }, function() {
                    finish();
                    render('', [i18n.load_failed || 'Google reCAPTCHA could not run with the configured Site Key. Check that the Site Key belongs to this domain.']);
                });
            });
        }

        if (typeof grecaptcha === 'undefined') {
            $.getScript('https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(siteKey))
                .done(executeWithGoogle)
                .fail(function() {
                    finish();
                    render('', [i18n.load_failed || 'Google reCAPTCHA could not run with the configured Site Key. Check that the Site Key belongs to this domain.']);
                });
        } else {
            executeWithGoogle();
        }
    };
})(jQuery);
