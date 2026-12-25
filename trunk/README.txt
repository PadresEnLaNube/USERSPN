=== UsersPN – Login, Registration & 2FA ===
Contributors: felixmartinez, hamlet237
Donate link: https://padresenlanube.com/
Tags: user registration, social login, two factor, passkeys, membership
Requires at least: 5.9.0
Tested up to: 7.2
Stable tag: 1.1.171
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Frontend login, registration, social login, two-factor authentication, passkeys, custom forms and profiles for WordPress sites.

== Description ==

UsersPN brings registration, login and profile editing to your site's frontend, with customizable forms, role-based access control, email verification and user activity tracking. Built for membership sites, e-commerce and community platforms, it is responsive, compatible with popular themes and plugins, and works for small businesses and large-scale websites alike.

**Core User Management Features:**

* **Frontend User Registration**: Complete user registration system accessible directly from your website's frontend. Users can create accounts without accessing the WordPress admin area, with customizable registration forms that include email, password, and unlimited custom fields.

* **Custom Login System**: Beautiful, responsive login forms with multiple authentication options including traditional username/password, social login (Google, Facebook, GitHub, Apple), and passwordless email code verification. Includes "Remember Me" functionality, password recovery links, and seamless integration with your site design via shortcodes.

* **Custom Login Page Style**: Optional modern restyling of the default WordPress login and password reset pages. When enabled, applies a clean card-based layout with a system font stack, styled inputs, responsive design, password strength meter styling, and language switcher integration — replacing the default WordPress appearance without requiring a custom login page.

* **Advanced Profile Management**: Comprehensive user profile system with tabbed interface including Profile editing, Image/avatar management, Notifications preferences, Private file management, and Advanced options (password change, account deletion). Users can edit their profiles directly from the frontend with real-time validation.

* **Profile Completion Tracking**: Visual progress indicator showing profile completion percentage. Administrators can configure which fields count toward completion, encouraging users to complete their profiles with helpful links to incomplete sections.

**Powerful Form Builder:**

The plugin includes a sophisticated form builder that allows you to create custom registration and profile forms with a wide variety of field types:

* **Input Fields**: Text, number, email, password, URL, date, time, color, hidden, and nonce fields. Password fields include strength checker with visual feedback and requirements validation.

* **Advanced Input Types**: Range sliders with min/max labels, star rating systems (customizable number of stars), checkbox switches with toggle styling, and radio button groups with custom styling.

* **Media Fields**: Image upload with gallery support (single or multiple), video upload and management, audio file upload, and general file upload with preview.

* **Rich Content Fields**: Textarea for longer text input, WYSIWYG editor (Trumbowyg) for rich text editing, HTML content blocks, and audio recorder with transcription capabilities.

* **Selection Fields**: Single and multiple select dropdowns with search functionality, custom selector component with AJAX search, and tag input system with autocomplete suggestions.

* **Complex Fields**: Multi-field groups (html_multi) that allow creating repeating field sets with drag-and-drop reordering, conditional fields that show/hide based on parent field values, and field sections with collapsible groups.

All form fields support: custom CSS classes, required field validation, placeholder text, help descriptions, default values, conditional display logic, and custom validation rules.

**Authentication & Login Features:**

* **Social Login Integration**: Allow users to register and login using their social media accounts. Supports Google, Facebook, GitHub, and Apple Sign In. Each provider includes automatic user creation, profile data synchronization, and secure OAuth 2.0 authentication with both REST API and admin-ajax.php fallback endpoints for maximum compatibility.

* **Email Code Login**: Passwordless authentication that emails the user a 6-digit verification code. Codes expire in 15 minutes and are protected by rate limiting and brute-force limits, with paste support and a resend countdown. Integrates with MailPN for customizable email templates.

* **Registration Source Tracking**: Automatically tracks which page users registered from, storing the URL in user metadata. Includes admin column with filtering capabilities to analyze user acquisition sources and registration patterns.

**Security Features:**

* **Two-Factor Authentication (2FA)**: Complete two-factor authentication system that adds an extra layer of security to user accounts. Supports multiple authentication methods including Authenticator Apps (Google Authenticator, Authy, Microsoft Authenticator, etc.) via TOTP (Time-based One-Time Password) and email-based verification codes. Features include:
  - Role-based enforcement with customizable role selection for mandatory 2FA
  - Configurable grace period allowing users time to set up 2FA before it becomes mandatory
  - QR code generation for easy app configuration with automatic secret key generation
  - Emergency backup codes (10 single-use codes with XXXX-XXXX format) for account recovery
  - Seamless WordPress login integration with dedicated verification screen
  - Email notifications for security events (2FA enabled, disabled, backup code used)
  - MailPN integration for customizable notification templates with fallback to wp_mail
  - Complete user interface in profile Advanced tab for easy 2FA management
  - Support for resending verification codes and using backup codes during login

* **Google reCAPTCHA v3 Integration**: Invisible bot protection with score-based verification. Configurable threshold settings and automatic suspicious registration detection with email notifications to administrators.

* **Honeypot Protection**: Hidden form fields that trap automated bots without affecting legitimate users.

* **Rate Limiting**: Configurable limits on registration attempts per IP address within specified time windows to prevent abuse.

* **Akismet Integration**: Spam detection for user registrations using WordPress's built-in Akismet service.

* **Bot Analysis Tool**: Examines existing users for bot patterns - suspicious email patterns, bot-like usernames, empty profiles, rapid registrations from the same IP, suspicious user agents and generic display names - and reports each user with a suspicion score.

* **Security Logging & Audit Trail**: Comprehensive logging system that tracks security events, failed registration attempts, suspicious activities, and bot confirmations for administrative review. Includes a full audit trail with user attribution, event type filtering, IP and date filters, and configurable retention period with automatic cleanup.

* **Session Management**: View and manage active user sessions using WordPress core session tokens. Users can see all their active sessions from the frontend profile popup with device name detection, and revoke individual sessions or all sessions at once. Administrators can manage sessions for any user via AJAX endpoints.

* **Passkeys (WebAuthn)**: Passwordless authentication using the WebAuthn standard. Users can register passkeys (fingerprint, face recognition, security keys) from their profile and use them to log in without a password. Implemented server-side with native PHP openssl functions, requiring no external Composer dependencies. Supports credential registration, authentication, device naming, and passkey management.

**User Profile Features:**

* **Custom Avatar System**: Users can upload custom profile pictures with automatic Gravatar fallback. Includes random avatar generation with color-coded initials for users without images. Supports custom image sets for default avatars.

* **Profile Fields Management**: Administrators can add unlimited custom fields to user profiles through an intuitive interface. Fields can be added, edited, or removed dynamically without code changes. Supports all form field types mentioned above.

* **Profile Validation**: Real-time validation of required profile fields with visual indicators. Users are prompted to complete missing required information before accessing certain features.

* **Auto-Login Tool**: Administrators can log in as any user (except other administrators) for support and testing purposes. Includes secure token-based authentication and automatic session management.

* **Account Management**: Users can change passwords through WordPress's standard password reset system, delete their own accounts with password confirmation, and manage notification preferences.

**Notifications System:**

* **Integrated Notifications**: Full integration with Mail Manager - PN plugin for advanced email notifications. Users can manage their notification preferences directly from their profile.

* **Newsletter Management**: Newsletter subscription system with email activation links. Users receive welcome emails upon newsletter activation. Supports multi-language notification preferences when Polylang is active.

* **Notification Preferences**: Users choose per PN suite plugin, event and channel (email, Telegram, WhatsApp, SMS) in their profile Notifications tab, with a master opt-out switch, destination fields and explicit per-channel consent. Transactional events default to email on; marketing defaults to off. Administrators connect the shared Telegram/WhatsApp/Twilio credentials once in UsersPN settings > Suite Integrations (encrypted, masked, never exported). Language selection for notifications when multiple languages are available.

**CSV Import/Export:**

* **Bulk User Import**: Import multiple users at once using CSV files. Download customizable CSV templates that include all registered profile fields with proper formatting instructions.

* **Template Generation**: Automatic CSV template generation based on your current form field configuration. Includes example rows showing proper data formats for each field type.

* **Data Validation**: CSV import includes validation for email addresses, role assignments, date formats, and custom field types before user creation.

**Membership & Access Control:**

* **Role-Based Content Restriction**: Restrict any post, page or public custom post type to selected roles (or any logged-in user) from the "UsersPN content access" meta box. Visitors without access see a configurable members-only message with login/registration links instead of the content, in the page, excerpts, feeds, comments and the REST API; the restricted content is never sent in the HTML. Administrators always have access.
* **Restricted Sections**: Wrap part of a page with the `[userspn_restrict roles="editor,subscriber"]...[/userspn_restrict]` shortcode (or `logged_in="yes"`), or use the dynamic "Restricted content" Gutenberg block with role checkboxes.
* **Registration Approval** (off by default): New registrations stay pending and cannot sign in until an administrator approves them under UsersPN > Access & approvals. Covers the UsersPN form, WordPress registration and social sign-up; email-code login, passkeys and the auto-login tool are also blocked for pending accounts. The administrator is emailed about each pending registration and the user is emailed on approval or rejection. Accounts created by an administrator skip approval.
* **Invitation Links**: Generate invitation links with an assigned role, expiry date and maximum number of uses. Tokens are stored hashed and the link is shown only once. Registering through a valid invitation grants the role and skips registration approval. Invitations can be listed and revoked at any time.
* **Paid Memberships (Stripe)**: Sell memberships with Stripe Checkout - no SDK and no card data on your site. The feature stays off until you save a Stripe secret key under UsersPN > Memberships (stored encrypted and masked). Define plans with price, billing interval, granted role, access duration and an optional drip delay. Access is granted only by the signed Stripe webhook (HMAC-verified and deduplicated), renewals extend access, and an hourly cron removes expired roles and activates drip-delayed memberships. Members see their plan, status and expiry in the [userspn_membership] portal and manage payment method, invoices and cancellation in the Stripe-hosted billing portal. One membership per user; taxes are not calculated, there are no trials, and refunds do not revoke access automatically.

**Shortcodes:**

The plugin provides numerous shortcodes for easy integration:

* `[userspn-profile]` - Complete user profile interface (popup or inline)
* `[userspn-login]` - Login form with social login options (Google, Facebook, GitHub, Apple) and email code login
* `[userspn-user-register-form]` - Registration form with social login options
* `[userspn-profile-edit]` - Profile editing form
* `[userspn-profile-image]` - Avatar/image management
* `[userspn-get-avatar]` - Display user avatar
* `[userspn-notifications]` - Notification preferences
* `[userspn-user-files]` - Private file management
* `[userspn-csv-template]` - Download CSV template
* `[userspn-csv-template-upload]` - CSV upload interface
* `[userspn-call-to-action]` - Customizable call-to-action blocks
* `[userspn-newsletter]` - Newsletter subscription form
* `[userspn_restrict roles="editor,subscriber"]...[/userspn_restrict]` - Show the inner content only to the listed roles (or `logged_in="yes"` for any logged-in user); everyone else sees the members-only message
* `[userspn_membership]` - Member portal: current plan, status and expiry, available plans with Stripe checkout buttons, and a link to the Stripe billing portal. Attributes: `show="both|status|plans"`, `plan="plan_id"`. Renders nothing until a Stripe secret key is configured

**Gutenberg Blocks:**

* **User Profile Block**: Native Gutenberg block for inserting user profiles directly into pages and posts. Supports inline display mode and integrates seamlessly with the block editor.
* **Restricted Content Block**: Dynamic block that only renders its inner blocks for logged-in users or selected roles; other visitors see the members-only message and the restricted markup is never sent to them.

**Privacy & Compliance:**

* **GDPR Personal Data Export**: Full integration with WordPress Tools > Export Personal Data. Exports all plugin-related user data organized in groups: profile data, login history (including audit log entries), security settings (2FA, registration IP, bot status), OAuth connections (Google, Facebook, GitHub, Apple), and newsletter preferences.

* **GDPR Personal Data Erasure**: Full integration with WordPress Tools > Erase Personal Data. Removes all plugin user meta keys, deletes uploaded avatars, removes passkey credentials, and anonymizes security log entries by hashing emails, zeroing IP addresses, and clearing user agents.

**REST API:**

* **Admin REST API**: RESTful endpoints under `/wp-json/userspn/v1/` for programmatic access to plugin data. Includes endpoints for user management (list, view, update, delete with search and role filtering), audit log queries (with event, user, date, and IP filters), session management (list and revoke), and plugin settings. All endpoints require `manage_options` capability and support pagination.

**Additional Features:**

* **Multi-language Support**: Full Polylang integration for multi-language sites. Users can select their preferred notification language, and profile fields adapt to the current language context.

* **Responsive Design**: All forms and interfaces are fully responsive and mobile-friendly, ensuring a great experience on all devices.

* **AJAX-Powered**: Forms submit via AJAX without page reloads, providing a smooth user experience with loading indicators and success/error messages.

* **Customizable Styling**: Extensive CSS classes and structure allow for easy theme customization. All components follow consistent naming conventions.

* **WooCommerce Compatibility**: Designed to work seamlessly with WooCommerce, avoiding conflicts during checkout processes.

* **Cron Jobs**: Built-in scheduled tasks for maintenance, cleanup, and automated processes.

* **Developer-Friendly**: Extensive hooks and filters for developers to extend functionality. Clean, well-documented code following WordPress coding standards.

**Technical Highlights:** WordPress best practices throughout - nonce verification for all form submissions, KSES filtering for safe HTML output, efficient cached queries, proper script and style enqueuing with dependency management, and a translation-ready .pot file included.

This plugin transforms WordPress user management from a backend-only task into a comprehensive, user-friendly frontend experience that enhances engagement and simplifies administration.


= PN Suite Pro (optional add-on) =

PN Suite Pro is a separate, optional add-on for the PN suite, available from https://padresenlanube.com/ (pricing placeholder). For UsersPN it adds generic OpenID Connect single sign-on (authorization code + PKCE, RS256 ID-token verification; Microsoft Entra ID, Google Workspace, Okta, Keycloak, Auth0 and similar; disabled by default), plus the rest of the suite modules and priority support. This free plugin is complete on its own: no feature is locked, time-limited or quota-limited, and Pro is installed by you, never by this plugin.

== Credits ==
This plugin stands on the shoulders of giants

Owl Carousel v2.3.4
Licensed under: SEE LICENSE IN https://github.com/OwlCarousel2/OwlCarousel2/blob/master/LICENSE
Copyright 2013-2018 David Deutsch
https://owlcarousel2.github.io/OwlCarousel2/
https://github.com/OwlCarousel2/OwlCarousel2/blob/develop/dist/owl.carousel.js

Trumbowyg v2.27.3 - A lightweight WYSIWYG editor
alex-d.github.io/Trumbowyg/
License MIT - Author : Alexandre Demode (Alex-D)
https://github.com/Alex-D/Trumbowyg/blob/develop/src/ui/sass/trumbowyg.scss
https://github.com/Alex-D/Trumbowyg/blob/develop/src/ui/sass/trumbowyg.scss
https://github.com/Alex-D/Trumbowyg/blob/develop/src/trumbowyg.js


== Installation ==

1. Upload `userspn.php` to the `/wp-content/plugins/` directory
1. Activate the plugin through the 'Plugins' menu in WordPress

== Frequently Asked Questions ==

= How do I install the UsersPN plugin? =

To install the UsersPN plugin, you can either upload the plugin files to the /wp-content/plugins/userspn directory, or install the plugin through the WordPress plugins screen directly. After uploading, activate the plugin through the 'Plugins' screen in WordPress.

= How do I add a registration form to my site? =

Use the `[userspn-user-register-form]` shortcode on any page or post. The plugin will render a complete frontend registration form with all the custom fields you have configured in the plugin settings.

= How do I add a login form? =

Use the `[userspn-login]` shortcode on any page or post. You can also use the `[userspn-profile]` shortcode which displays a login form for logged-out users and a profile menu for logged-in users.

= Can I customize the look and feel of the forms? =

Yes, you can customize the appearance of forms and profile pages by modifying the CSS styles provided in the plugin. Additionally, you can enqueue your own custom styles to override the default plugin styles.

= Can I use this plugin with any WordPress theme? =

Yes, the UsersPN plugin is designed to be compatible with any WordPress theme. However, some themes may require additional customization to ensure the plugin's styles integrate seamlessly.

= Is the plugin compatible with WooCommerce? =

Yes, the plugin is designed to work seamlessly with WooCommerce, avoiding conflicts during checkout processes and user account management.

= Is the plugin translation-ready? =

Yes, the UsersPN plugin is fully translation-ready. It includes full Polylang integration for multi-language sites. You can also use translation plugins such as Loco Translate to translate the plugin into your desired language.

= How do I update the plugin? =

You can update the plugin through the WordPress plugins screen just like any other plugin. When a new version is available, you will see an update notification, and you can click 'Update Now' to install the latest version.

= How do I backup my user data before updating the plugin? =

To backup your user data, you can export your users from the WordPress Tools > Export menu. The plugin also provides CSV export functionality to download user data including custom profile fields.

= How do I get support for the UsersPN plugin? =

For support, you can visit the plugin's support forum on the WordPress.org website or contact the plugin author directly through our contact information info@padresenlanube.com.

= Is the plugin compatible with the latest version of WordPress? =

The UsersPN plugin is tested with the latest version of WordPress. However, it is always a good practice to check for any compatibility issues before updating WordPress or the plugin.

= How do I uninstall the plugin? =

To uninstall the plugin, go to the 'Plugins' screen in WordPress, find the UsersPN plugin, and click 'Deactivate'. After deactivating, you can click 'Delete' to remove the plugin and its files from your site. Note that this will not delete your user data, but you should back up your data before uninstalling any plugin.


= Does UsersPN support social login? =

Yes. Users can register and sign in with Google, Facebook, GitHub and Apple, with automatic account creation and profile synchronisation.

= Does UsersPN support two-factor authentication and passkeys? =

Yes. UsersPN includes TOTP two-factor authentication (authenticator apps and email codes, with backup codes) and passwordless passkey sign-in (WebAuthn).

= Can I use UsersPN for a membership site? =

Yes. Custom registration forms, role-based access, profile completion tracking, session control and a security audit log make UsersPN a solid base for membership and community sites.

== Developers ==

=== Architecture Overview ===

The plugin follows WordPress coding standards and uses an object-oriented architecture. The core class (`USERSPN`) orchestrates functionality through a loader system (`USERSPN_Loader`) that manages actions, filters, and shortcodes.

* Main plugin file: `userspn.php` - Constants, activation/deactivation hooks, initialization
* Core class: `includes/class-userspn.php` - Loads dependencies and registers hooks
* Modular classes: Each feature is encapsulated in its own class file (Forms, Security, Validation, CSV, etc.)

=== Available Hooks ===

**Actions:**
* `userspn_user_register` - Fires after user registration
* `userspn_user_wp_login` - Fires on login
* `userspn_cron_daily` - Daily scheduled task
* `userspn_cron_thirty_minutes` - 30-minute scheduled task

**Filters:**
* `userspn_get_avatar` - Filter avatar output
* `userspn_body_classes` - Add custom body classes
* `userspn_show_admin_bar` - Control admin bar visibility
* `userspn_lostpassword_url` - Customize lost password URL

**AJAX Endpoints:**
* `wp_ajax_userspn_ajax` - Authenticated requests
* `wp_ajax_nopriv_userspn_ajax_nopriv` - Non-authenticated requests

=== Support ===

For developer support, bug reports, or feature requests:
* Email: info@padresenlanube.com
* Website: https://padresenlanube.com/


== AI & Automation ==

UsersPN can be discovered and operated by AI agents and automation tools, under strict administrator control. Everything in this section can be turned off with the **AI integrations** setting (UsersPN settings, on by default).

**WordPress Abilities (WordPress 6.9+)**

Registered in the `pn-suite` category when the Abilities API is available. Both abilities are read-only and administrator-only (the `manage_options` and `list_users` capabilities):

* `pn/user-lookup` — look up one user by `user_id`, `email` or `login` (exactly one) and get minimal account data: id, login, email, display name, roles, registration date, last login, registration method, whether two-factor authentication is enabled (and its method) and the number of registered passkeys. Password hashes, activation keys, 2FA secrets and backup codes, passkey credential IDs and public keys, session tokens and IP addresses are never returned.
* `pn/security-events` — the most recent security/audit events (logins, failed logins, registrations, 2FA and passkey changes, role and settings changes, session revocations), newest first, with optional `event`, `user_id` and `since` filters and a `limit` (default 20, max 100). Email addresses, IP addresses, user agents and raw event payloads are deliberately omitted.

Lookups and security-event reads through this layer are themselves recorded in the audit log (`ai_user_lookup`, `ai_security_events_read`).

**REST API (pn/v1)**

The same operations over REST, sharing the same callbacks and permission checks:

* `GET /wp-json/pn/v1/user-lookup?user_id=|email=|login=` — administrator only.
* `GET /wp-json/pn/v1/security-events?limit=&event=&user_id=&since=` — administrator only.
* `GET /wp-json/pn/v1/abilities` — public discovery index of every registered PN Suite ability (definitions and JSON schemas only, no site or user data).
* `GET /wp-json/pn/v1/openapi.json` — public OpenAPI 3.0 document generated from the registered PN Suite abilities.

Authenticate with a WordPress Application Password (Users → Profile → Application Passwords) belonging to an administrator account; there is no custom authentication. The existing admin REST API under `/wp-json/userspn/v1/` is unchanged.

**llms.txt**

When no other PN plugin has already claimed it, UsersPN serves the shared PN Suite `/llms.txt`: a plain-text summary of the site with key links (home, login, register), the abilities index and OpenAPI URLs, and a short section per installed PN plugin. It contains capability descriptions only, never user data. A physical `llms.txt` file in your web root takes precedence, and turning off **AI integrations** removes UsersPN's contribution.

**No outgoing webhooks — on purpose**

UsersPN deliberately sends no webhooks. Its events are identity and security events: pushing "this account just signed in / enabled 2FA / registered a passkey" to a third-party URL would leak account existence, sign-in timing and security posture outside your site, and a misconfigured or compromised receiver would become a live feed of your users' activity. Automation should pull instead, through the administrator-authenticated abilities and REST routes above, where access is capability-checked and audited. Other PN plugins whose events are not identity data (for example bookings or enrolments) may offer signed webhooks; UsersPN will not.

AI crawlers are not blocked by default. To opt out, disallow them in your `robots.txt` and/or turn off **AI integrations**.

== Screenshots ==

1. A beautiful login form with social sign-in buttons your users already know.
2. Registration with custom fields, so you collect exactly the data you need.
3. Two-factor authentication and passkey setup that keeps accounts safe.
4. Active sessions and a security log, so you always see who signed in and where.
5. A front-end user profile your members can manage without wp-admin.


== Changelog ==

= 1.1.171 =
* Seasonal decorations: the Santa stocking on the Christmas popups is now half the size and hangs fully visible inside the top-left corner of the popup, and the stocking artwork has been cleaned so its red body is smooth and even.

= 1.1.170 =
* Seasonal decorations: at Christmas the plugin's popups now hang a Santa stocking on their left edge, half outside the frame so it never covers content, and smaller on small screens; the Halloween ornament is unchanged.

= 1.1.169 =
* Seasonal decorations: the top edge of the plugin's popups now wears the same thin, irregular strip of snow as the buttons and section headers (one of six silhouettes of plain white snow, dealt at random by the shared script, the bare third included) instead of the old scalloped band, and buttons hosted inside popups are dealt their snow like any other button.

= 1.1.168 =
* Plugin Check fixes: added the missing translators comments for the file field remove label and the reCAPTCHA test score message, and a justified phpcs:ignore annotation for the upload item markup echoed by the Forms class (built internally from escaped values).


= 1.1.167 =
* Accessibility fix: the uploaded-file icon in Forms file fields now renders in a darkened variant of the main colour (55% main colour mixed with black), so it meets the WCAG 1.4.11 non-text contrast minimum of 3:1 against its light chip background in every colour scheme (the default cyan of PN Learning Manager goes from 1.27:1 to 4.02:1, and site-customised main colours are darkened the same way).


= 1.1.166 =
* Minimalist close buttons: the close control in popups and side panels is now just the close icon on a transparent background (no coloured disc behind it), with a subtle neutral hover/focus shade, hardened so theme and page-builder button styles cannot paint it.
* Seasonal decorations: the Christmas snow on buttons, floating tabs and section headers is now a thin strip of snow running the whole width of the top edge - six different irregular silhouettes of plain white snow with only a whisper of neutral grey shading at the bottom and a soft neutral shadow underneath, the blue tint gone - dealt at random by the seasonal script with a random mirror, while about a third of the elements stay bare, so neighbouring buttons no longer wear the same snow.

= 1.1.165 =
* MailPN activation templates can now carry the [ENLACE_DE_ACTIVACION] merge tag: while a user's activation email is composed, UsersPN supplies that user's real activation URL through MailPN's content filter map, so the template's activation button works instead of printing the tag literally.
* Add a "Test reCAPTCHA" button to the Security settings: it runs a real end-to-end check with the saved keys (a fresh token from your browser, verified against Google with the saved Secret Key) and reports the verdict in plain language, including Google's own error codes when it fails.
* Add a recent-blocks status line to the reCAPTCHA settings, counted from the security log, showing how many registrations reCAPTCHA blocked in the last 7 days and the reason for the most recent one.
* The security log now stores the error code and Google's error codes when a registration is blocked, so a misconfigured key can be told apart from a blocked bot.
* Guard: a secret value that is only asterisks, or that is the masked value itself, is never saved as a secret (it keeps the stored value instead), and the reCAPTCHA settings now warn when the saved Secret Key does not look like a real Google key.

= 1.1.164 =
* Fix registration submit feedback: the Register button now shows the shared Data class loader while the registration is processed (it removed the wrong hidden class before, so the loader never appeared), is truly disabled until the request ends, ignores repeat submits, and always recovers - including on request errors and timeouts - with an error message instead of leaving the form looking frozen.

= 1.1.163 =
* Seasonal decorations: the Christmas snow piles on buttons, floating tabs and section headers are now natural drifts of accumulated snow - an irregular, stroke-free silhouette, white with a very soft cool shading at the base and a soft shadow underneath - resting on the top edge from behind, with the bulk above the edge and only a thin tongue over the face. Each pile also lands at a random spot now: the seasonal script gives every decorated element its own side, mirror and offset along the edge, so no two buttons wear their snow in the same place.

= 1.1.162 =
* Seasonal decorations: the snow piles on buttons, floating tabs and section headers are now bigger comic-style mounds with a darker outline and a soft shadow, clearly visible on light backgrounds too, and the Christmas gifts picture now has a transparent background instead of the white box.


= 1.1.161 =
* Forms: the file, image, video and audio upload fields now use an intuitive drop zone (click to choose or drag and drop) with a per-file row showing a type icon, name and size, and minimalist Material icon actions to replace or remove each file. Dropped files upload right away with the shared Data loader while they are sent. Field names, stored values and field configuration are unchanged.
* Rename plugin to "UsersPN -- Login, Registration & 2FA" with updated short description and wordpress.org tags
* Add X (Twitter) social login as a new OAuth 2.0 provider with PKCE, REST API callback, token exchange, X API v2 user info retrieval
* Rename "Facebook" branding to "Meta" throughout the settings UI; internal option keys remain userspn_facebook_* for backward compatibility
* Add custom CSS class trigger support for all social login providers: administrators configure a CSS class per provider and any element with that class triggers the OAuth flow
* Fix Apple login provider check: use userspn_apple_service_id instead of userspn_apple_client_id
* Add Sequential Login feature: a two-step login form (Step 1: email/username, Step 2: password) with animated transitions, user identity chip, password visibility toggle
* Add Sequential Login Gutenberg block (userspn/sequential-login) and [userspn-sequential-login] shortcode
* Add Passkeys (WebAuthn) authentication for passwordless login using native PHP openssl functions, with no external Composer dependencies
* Add passkeys database table, registration flow from user profile with device naming and passkey authentication from the login form
* Add Passkeys and Sessions tabs in the frontend profile popup
* Add session management using WordPress core WP_Session_Tokens with device name detection, enrichment on login, and AJAX endpoints to list and revoke sessions
* Add immutable audit log tracking login, logout, registration, profile updates, role changes, password changes, 2FA events, settings changes, session revocations and passkey operations
* Add security log filters by event type, status, user ID, IP address and date with configurable retention period
* Add role-based content restriction with "UsersPN content access" meta box on posts, pages and public custom post types
* Add [userspn_restrict roles="..."] shortcode for inline role-based content restriction
* Add "Restricted content" Gutenberg block (userspn/restrict) with searchable multi-select role picker
* Add registration approval system (off by default): pending registrations blocked from all sign-in methods until approved
* Add administrator and user email notifications for registration approval and rejection
* Add Access & Approvals admin screen for managing pending, approved and rejected accounts
* Add invitation links with assigned role, expiry date, maximum uses, HMAC-hashed tokens and atomic consumption
* Add paid memberships with Stripe Checkout: plans with price, billing interval, role granted, access duration and drip delay; signed idempotent webhook; [userspn_membership] portal shortcode
* Add suite notification preferences in the profile Notifications tab: per plugin, per event, per channel with master opt-out switch
* Add Suite Integrations settings section for shared Telegram, WhatsApp and Twilio SMS credentials (encrypted, masked, never exported)
* Add real Telegram and WhatsApp test message sending from Suite Integrations with 20-second rate limiting
* Add decode_entities() so HTML entities are not shown literally in Telegram, WhatsApp and SMS messages
* Render notification preferences form in WordPress profile settings (profile.php and user-edit.php)
* Add notification preferences and destinations to GDPR personal data export and erasure
* Add profile field sections: group extra profile fields into named collapsible sections with order and description
* Add Profile field sections manager in settings for creating, editing and deleting sections
* Add drag-and-drop field reorder in the extra profile fields editor with touch screen support
* Add options builder for select fields: one row per option with drag handle, move-up and move-down buttons, remove button, "Add option" and "Paste list" popup
* Add duplicate option detection (case- and accent-insensitive) that highlights conflicting options and blocks save
* Add number field min, max and "allow decimals" settings in the field editor with server-side validation
* Add deferred (lazy) settings sections: settings page renders section headers with loader only, fields fetched by AJAX on first open
* Add deferred field editor: the extra fields editor loaded by AJAX the first time the subsection is expanded
* Add "Current form" viewer refreshed via AJAX after saving field or section configuration
* Add "Hide WooCommerce account icon" setting: when profile icon is in the navigation menu, the WooCommerce My Account icon is removed
* Add guest login bubble in the navigation menu for logged-out visitors
* Add "AI integrations" settings section controlling the entire AI and automation layer
* Register WordPress Abilities pn/user-lookup and pn/security-events with MCP metadata
* Add pn/v1 REST routes, shared discovery index, OpenAPI document and /llms.txt
* Add REST API under /wp-json/userspn/v1/ with admin-only endpoints for users, audit logs, sessions and settings
* Add "Suite Pro" section at the bottom of settings
* Add custom login page style option replacing the default WordPress login appearance
* Add recommended plugins modal listing all six PN plugins
* Add "Repeat tutorial" button in the settings footer
* Add conditional front-end asset loading: CSS and JS only load on pages that need them
* Add conditional admin asset loading: scripts only load on UsersPN screens
* Set admin menu position to 80.3 for PN suite sidebar ordering
* Add is_internal_meta_key() blocklist preventing writes to membership, payment, approval, invitation, 2FA, passkey, social-link, reCAPTCHA and core capability meta keys
* Encrypt OAuth client secrets, Apple private key, reCAPTCHA secret key, Stripe keys and suite notification credentials at rest using sodium (enc:v1: prefix)
* Add mask_secret() to show asterisks with last 4 characters in settings
* Require provider-verified email before trusting it in Google, GitHub and Apple social login
* Limit Meta sign-in to identities already linked by Facebook ID
* Add safe social account linking: first-time linking sends a confirmation email with a single-use, 30-minute HMAC-hashed token
* Look up existing users by provider ID meta before falling back to email
* Validate Apple ID token claims (issuer, audience, expiry)
* Always resolve GitHub email from /user/emails and require it verified
* Replace PHP session-based 2FA pending login with short-lived transient keyed by HMAC of random HttpOnly cookie token
* Add nonce verification to the 2FA cancellation link
* Replace wp_redirect with wp_safe_redirect across 2FA, settings, activation and auto-login flows
* Generate TOTP QR code locally in the browser; the secret is never sent to Google Charts API
* Add anti-enumeration for registration: email existing account owners while keeping the public response identical
* Add rate limiting to 2FA verification with maximum 5 attempts per session
* Remove plaintext password storage in PHP session during 2FA flow
* Add CSV import role allowlist: administrator role only importable by super admin
* Replace static OAuth state strings with cryptographically random tokens stored in WordPress transients
* Simplify get_user_ip() to only trust REMOTE_ADDR
* Add SSRF URL validation using wp_http_validate_url() before remote image downloads
* Add nonce verification and hash_equals() timing-safe comparison to the auto-login token handler
* Remove user_login and user_email from sequential login check_email AJAX response
* Sanitize OAuth callback parameters per field instead of merging raw superglobals
* Eliminate all variable variables (${$var}) in both AJAX handlers
* Add current_user_can('manage_options') check and userspn_ key prefix allowlist to userspn_options_save
* Fix IDOR in userspn_notifications, userspn_profile_image, userspn_remove_avatar, userspn_get_avatar_html, userspn_profile_progress and userspn_file_private_remove
* Add esc_url() to login header URL and esc_html() to login header text
* Add wp_strip_all_tags() to CSS passed to wp_add_inline_style
* Add regex validation for CSS color values before injecting as custom properties
* Add X/Twitter to the GDPR personal data exporter and eraser
* Fix select field options being merged into one option because sanitize_text_field() converted line breaks
* Fix clearing a single-choice selector field now sticks
* Fix field ids containing percent-encoded symbols saving empty
* Fix positional (html_multi) form arrays: empty and duplicate entries now preserved
* Fix default value logic using strict check instead of empty()
* Fix ValueError in dashboard widgets by replacing printf with str_replace
* Fix CSS custom properties not being injected on the login page
* Fix tutorial close handler to target only the first toggle-content
* Add page and post selector now includes drafts, pending and private items with status suffix
* Remove config blocks from settings page header
* Replace newsletter activation nonce with session-independent HMAC token
* Remove global wp_mail_content_type filter that forced HTML for all WordPress emails site-wide
* Add button element to USERSPN_KSES allowed HTML tags
* Add URL ?section= parameter support in settings to auto-expand sections on page load
* Bundle Chart.js v4.4.7 locally replacing jsDelivr CDN enqueue
* Bundle Material Icons Outlined icon font locally replacing Google Fonts CDN
* Custom login page uses system font stack instead of importing Inter from Google Fonts
* Load text domain directly at construction time
* Move all frontend script enqueues to the footer
* Add 'number' => 300 limit to get_users() call to prevent unbounded queries
* Rewrite uninstall.php with comprehensive cleanup
* Add Bridge theme by Qode and Astra theme navigation support for profile icon injection
* Mobile and tablet usability improvements (360, 768, 1024 px)
* Add visible keyboard focus and aria-labels on icon-only controls
* Add GDPR personal data exporter and eraser
* Full i18n review (7 languages): fixed plural and context translation lookups
* Complete Italian, Portuguese, Catalan, Galician, Asturian, Basque and Hungarian translations
* Updated translation template (.pot) with all new translatable strings
