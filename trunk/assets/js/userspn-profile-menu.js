/**
 * Copy existing profile element to navigation menu
 */
jQuery(document).ready(function($) {
    // Check if profile menu feature is enabled using localized data
    if (typeof userspnProfileMenu !== 'undefined' && userspnProfileMenu.enabled) {
        // Add class to body to enable CSS rules
        $('body').addClass('userspn-profile-menu-enabled');
        
        // Try to find and add container to menu
        addContainerToMenu();
        copyProfileToMenu();
    }
    
    function addContainerToMenu() {
        // Skip if container already exists (could be added server-side by PHP)
        if ($('#userspn-profile-menu-container').length > 0) {
            return;
        }

        // The avatar container may ONLY be injected into a header menu.
        // Since 1.1.123 every branch below searches inside the site
        // header (header element, .site-header or #masthead) and nowhere
        // else: the previous page-wide search matched the first menu of
        // the document, which on mobile could be a footer menu (in
        // True Atalaya the legal "Políticas" menu of the Astra footer),
        // leaving the avatar floating under the footer. If no header is
        // detectable, nothing is injected anywhere.
        var $headerScope = $('header, .site-header, #masthead');
        if ($headerScope.length === 0) {
            return;
        }

        // Try block theme navigation first (header navigation only)
        var $blockNav = $headerScope.find('.wp-block-navigation');
        if ($blockNav.length > 0) {
            // Block themes use a different DOM structure without <ul> elements
            var $navContainer = $blockNav.first().find('.wp-block-navigation__container').first();

            if ($navContainer.length === 0) {
                // Fallback to responsive container content (overlay/mobile mode)
                $navContainer = $blockNav.first().find('.wp-block-navigation__responsive-container-content').first();
            }

            if ($navContainer.length > 0) {
                if ($navContainer.is('ul')) {
                    $navContainer.append('<li class="wp-block-navigation-item menu-item userspn-profile-container" id="userspn-profile-menu-container"></li>');
                } else {
                    $navContainer.append('<div class="wp-block-navigation-item menu-item userspn-profile-container" id="userspn-profile-menu-container"></div>');
                }
                return;
            }
        }

        // Bridge theme by Qode (its header navigation, inside the header)
        var $bridgeNav = $headerScope.find('.qodef-header-navigation, .qodef-menu-area nav');
        if ($bridgeNav.length > 0) {
            var $menuList = $bridgeNav.first().find('> ul').first();
            if ($menuList.length > 0) {
                $menuList.append('<li class="menu-item userspn-profile-container" id="userspn-profile-menu-container"></li>');
                return;
            }
        }

        // Fallback for classic themes (header menus only)
        // Since 1.1.130: the old code searched for a <ul> INSIDE the
        // first '.menu'/'.nav-menu' element, but on classic themes
        // that element usually IS the menu <ul> itself (and Astra's
        // main menu, <ul class="main-header-menu ast-nav-menu ...">,
        // matches neither class nor has such an ancestor inside the
        // header), so no container was ever created there and guests
        // got no bubble. Recognise the usual classic menu lists and,
        // when the matched element is itself a <ul>, append the
        // container <li> directly to it.
        var classicSelectors = [
            'ul.main-header-menu',
            'ul.ast-nav-menu',
            '#primary-menu',
            'ul.menu',
            'ul.nav-menu',
            '.menu',
            '.nav-menu'
        ];
        for (var i = 0; i < classicSelectors.length; i++) {
            var $classicFound = $headerScope.find(classicSelectors[i]).first();
            if ($classicFound.length === 0) {
                continue;
            }
            var $menuList = $classicFound.is('ul') ? $classicFound : $classicFound.find('ul').first();
            if ($menuList.length > 0) {
                $menuList.append('<li class="menu-item userspn-profile-container" id="userspn-profile-menu-container"></li>');
                return;
            }
        }
    }
    
    // Since 1.1.130: the menu bubble must measure 75% of the size
    // the floating bubble carries (the "25% smaller in the menu"
    // rule), whatever that size is. There is no numeric size option
    // in the plugin: the size travels in the source trigger markup
    // itself (the avatar shortcode renders size="50" images, the
    // guest trigger uses the userspn-font-size-50 icon class and the
    // blank avatar is sized by its first-char line-height/font-size
    // utility classes), so it is read from the source element. The
    // floating bubble is never touched and keeps its full size.
    function userspnSourceBubbleSize($scope) {
        var base = 0;
        if ($scope && $scope.length) {
            $scope.each(function() {
                if (base) {
                    return;
                }
                var $src = $(this);

                // Avatar image: the width attribute carries the size.
                var $img = $src.find('.userspn-profile-popup-btn img, .userspn-avatar img').first();
                if ($img.length) {
                    base = parseInt($img.attr('width'), 10) || 0;
                }

                // Profile icon (guest trigger): userspn-font-size-NN.
                if (!base) {
                    var $icon = $src.find('.userspn-profile-icon').first();
                    if ($icon.length) {
                        var iconMatch = ($icon.attr('class') || '').match(/userspn-font-size-(\d+)/);
                        if (iconMatch) {
                            base = parseInt(iconMatch[1], 10);
                        } else {
                            base = parseInt($icon.css('font-size'), 10) || 0;
                        }
                    }
                }

                // Blank avatar: its first-char span carries
                // line-height-NN (= size) or font-size-NN (= size / 2).
                if (!base) {
                    var $char = $src.find('.userspn-avatar-first-char').first();
                    if ($char.length) {
                        var charClass = $char.attr('class') || '';
                        var lhMatch = charClass.match(/userspn-line-height-(\d+)/);
                        var fsMatch = charClass.match(/userspn-font-size-(\d+)/);
                        if (lhMatch) {
                            base = parseInt(lhMatch[1], 10);
                        } else if (fsMatch) {
                            base = parseInt(fsMatch[1], 10) * 2;
                        }
                    }
                }

                // Last resort, while the source is still visible:
                // the rendered width of the blank avatar.
                if (!base) {
                    var $blank = $src.find('.userspn-avatar-blank').first();
                    if ($blank.length) {
                        base = $blank.width() || 0;
                    }
                }
            });
        }
        if (!base) {
            // The plugin's built-in source size (avatar shortcode
            // size="50", userspn-font-size-50 icon, 50px blank).
            base = 50;
        }
        return base;
    }

    function userspnSetImportant($el, prop, value) {
        $el.each(function() {
            this.style.setProperty(prop, value, 'important');
        });
    }

    function userspnApplyMenuBubbleSize($menuContainer, baseSize) {
        var menuSize = Math.round(baseSize * 0.75 * 100) / 100;
        var px = menuSize + 'px';
        userspnSetImportant($menuContainer.find('.userspn-profile-icon'), 'font-size', px);
        userspnSetImportant($menuContainer.find('.userspn-profile-popup-btn img, .userspn-avatar img'), 'width', px);
        userspnSetImportant($menuContainer.find('.userspn-profile-popup-btn img, .userspn-avatar img'), 'height', px);
        userspnSetImportant($menuContainer.find('.userspn-avatar-blank'), 'width', px);
        userspnSetImportant($menuContainer.find('.userspn-avatar-blank'), 'height', px);
        // The blank avatar's letter is half the bubble size and its
        // line-height equals it, like in the source markup.
        userspnSetImportant($menuContainer.find('.userspn-avatar-first-char'), 'font-size', (menuSize / 2) + 'px');
        userspnSetImportant($menuContainer.find('.userspn-avatar-first-char'), 'line-height', px);
    }

    function copyProfileToMenu() {
        var $existingProfile = $('.userspn-profile');
        var $menuContainer = $('#userspn-profile-menu-container');

        if ($existingProfile.length && $menuContainer.length) {
            // Clone only the trigger button that opens the popup
            var $triggerBtn = $existingProfile.find('.userspn-profile-popup-btn').first();
            if ($triggerBtn.length && !$menuContainer.find('.userspn-profile-popup-btn').length) {
                var $btnClone = $triggerBtn.clone(true);
                // Mark as in-menu for styling purposes
                $btnClone.addClass('userspn-profile-in-menu');
                // If redirect is active, keep the real href instead of #
                if (userspnProfileMenu.redirectToPage && userspnProfileMenu.redirectUrl) {
                    $btnClone.attr('href', userspnProfileMenu.redirectUrl);
                }
                $menuContainer.empty().append($btnClone);
            }
        }

        // Since 1.1.126: guests had no bubble at all. The menu bubble is
        // only a clone of the floating profile element's trigger button,
        // and when that element renders no button for a visitor (e.g.
        // the inline/block rendering, which shows guests the login form
        // instead of a button) there is nothing to clone and the menu
        // container stays empty. Give logged-out visitors their own
        // trigger: a generic person icon with the same classes as the
        // shortcode's guest button, so the existing delegated click
        // handler opens the standard login popup (#userspn-profile-popup,
        // printed on every page by the footer template) on its Login tab.
        if ($menuContainer.length && !$menuContainer.find('.userspn-profile-popup-btn').length) {
            // Since 1.1.130: wp_localize_script turns the PHP boolean
            // into the string "1" or "" — never into the boolean
            // false — so the 1.1.126 check `isLoggedIn === false`
            // could never be true and this guest branch was dead
            // code (on block themes the clone path above hid it).
            // A guest is anyone whose localized value is not a true.
            var userspnIsGuest = !(typeof userspnProfileMenu !== 'undefined' && (userspnProfileMenu.isLoggedIn === '1' || userspnProfileMenu.isLoggedIn === 1 || userspnProfileMenu.isLoggedIn === true));
            if (typeof userspnProfileMenu !== 'undefined' && userspnIsGuest) {
                var $loginBtn = $('<a>', {
                    'href': '#',
                    'class': 'userspn-profile-popup-btn userspn-profile-in-menu userspn-profile-login-btn userspn-tooltip-left',
                    'title': userspnProfileMenu.loginTitle || 'Your profile',
                    'aria-label': userspnProfileMenu.loginAriaLabel || 'Your profile link button'
                }).append($('<i>', {
                    'class': 'material-icons-outlined userspn-profile-icon userspn-color-main-0 userspn-vertical-align-middle userspn-font-size-50',
                    'text': 'account_circle'
                }));
                // If redirect is active, keep the real href instead of #
                if (userspnProfileMenu.redirectToPage && userspnProfileMenu.redirectUrl) {
                    $loginBtn.attr('href', userspnProfileMenu.redirectUrl);
                }
                $menuContainer.empty().append($loginBtn);
            }
        }

        // Since 1.1.130: keep the in-menu bubble at 75% of the size
        // the source bubble carries (see userspnSourceBubbleSize).
        // Runs on every pass, so it also covers the clone and the
        // guest button created above; it is idempotent.
        if ($menuContainer.length && $menuContainer.find('.userspn-profile-popup-btn').length) {
            userspnApplyMenuBubbleSize($menuContainer, userspnSourceBubbleSize($existingProfile));
        }
    }

    function movePopupOutOfProfile() {
        // Ensure the popup is not inside the hidden profile wrapper on mobile
        var $popup = $('#userspn-profile-popup');
        if ($popup.length && !$popup.parent().is('body')) {
            $('body').append($popup);
        }
    }
    
    // Check periodically in case the profile element loads after this script
    var checkInterval = setInterval(function() {
        if ($('.userspn-profile').length) {
            addContainerToMenu();
            copyProfileToMenu();
            movePopupOutOfProfile();
        }
    }, 1000);
    
    // Clear interval after 15 seconds to avoid infinite checking
    setTimeout(function() {
        clearInterval(checkInterval);
    }, 15000);
    
    // Also check when window loads completely
    $(window).on('load', function() {
        setTimeout(function() {
            if ($('.userspn-profile').length) {
                addContainerToMenu();
                copyProfileToMenu();
                movePopupOutOfProfile();
            }
        }, 500);
    });
});
