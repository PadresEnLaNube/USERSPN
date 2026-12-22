=== UsersPN – Login, Registration & 2FA ===
Contributors: felixmartinez, hamlet237
Donate link: https://padresenlanube.com/
Tags: user registration, social login, two factor, passkeys, membership
Requires at least: 5.9.0
Tested up to: 7.2
Stable tag: 1.1.143
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Login and registration for WordPress: social login (Google, Meta, X, GitHub, Apple), two-factor authentication, passkeys, sequential login, custom forms with field sections, role-based content restriction, paid memberships with Stripe, registration approval, invitation links, AI abilities and full session control.

== Description ==

This WordPress plugin simplifies user management by providing customizable registration forms, login functionality, and profile editing directly on your website. Perfect for membership sites, e-commerce, and community platforms, it supports advanced features like role-based access control, email verification, and user activity tracking. Its intuitive interface allows easy setup and management, while offering compatibility with popular themes and plugins. Enhance your site's user experience with responsive designs and seamless integrations. Whether for small businesses or large-scale websites, this plugin is your all-in-one solution for efficient user management.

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

* **Profile Field Sections**: Group extra profile fields into named, collapsible sections. Create and manage sections from settings, assign fields to sections, and reorder with drag-and-drop.

* **Options Builder for Select Fields**: Manage options with drag handle, move buttons, "Add option" and "Paste list" popup with duplicate detection.

* **Number Field Constraints**: Configurable minimum, maximum and "allow decimals" with server-side validation.

All form fields support: custom CSS classes, required field validation, placeholder text, help descriptions, default values, conditional display logic, and custom validation rules.

**Authentication & Login Features:**

* **Social Login Integration**: Allow users to register and login using their social media accounts. Supports Google, Meta (Facebook), X (Twitter), GitHub, and Apple Sign In. Each provider includes automatic user creation, profile data synchronization, and secure OAuth 2.0 authentication with both REST API and admin-ajax.php fallback endpoints for maximum compatibility.

* **X (Twitter) Social Login**: OAuth 2.0 with PKCE. Administrators can assign a custom CSS class per provider so any page element triggers the OAuth flow.

* **Email Code Login**: Passwordless authentication option that sends a 6-digit verification code to the user's email. Features include 15-minute code expiration, rate limiting (1 code per minute), brute force protection (maximum 5 attempts), auto-focus navigation between digit inputs, paste support for quick entry, and resend functionality with countdown timer. Integrates with MailPN for customizable email templates.

* **Sequential Login**: A modern two-step login form where users enter their email or username first, then their password on a second screen with animated transitions. Available as [userspn-sequential-login] shortcode and Gutenberg block.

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

* **Bot Analysis Tool**: Advanced analysis system that examines existing users for bot patterns including suspicious email patterns, bot-like usernames, empty profiles, rapid registrations from same IP, suspicious user agents, sequential email patterns, and generic display names. Provides detailed reports with suspicion scores and pattern identification.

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
* **Paid Memberships (Stripe)**: Sell memberships with Stripe Checkout, no SDK and no card data on your site. Off until you save a Stripe secret key under UsersPN > Memberships (stored encrypted, masked in settings); without a key the portal shortcode renders nothing and checkout is disabled. Define plans with price, billing interval (one-time, daily, weekly, monthly or yearly, with interval count), the role granted, access duration in days and an optional drip delay before access starts. Access is granted only by the signed Stripe webhook (checkout.session.completed, invoice.paid, customer.subscription.updated/deleted) with HMAC verification, timestamp tolerance and per-event deduplication, so retries are idempotent; renewals extend access, cancellation and failed payments end it when the paid period runs out, and an hourly cron removes the role on expiry and activates drip-delayed memberships. The granted role is exactly what the content restriction above checks, and restricted messages can link to your plans page. Members see their plan, status and expiry in the [userspn_membership] portal and manage payment method, invoices and cancellation in the Stripe-hosted billing portal. One membership per user; plan changes happen in the billing portal. Prices are created inline per checkout (no Stripe catalogue sync), taxes/VAT are not calculated, there are no trials, and refunds do not revoke access automatically (revoke from the members list).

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

* **Hide WooCommerce Account Icon**: When the profile icon is in the navigation menu, the WooCommerce My Account icon can be hidden.

* **Lazy Settings Sections**: Settings page uses deferred section loading via AJAX on first open.

* **Suite Integrations**: Real test messages can be sent to Telegram and WhatsApp from the integrations section.

* **Cron Jobs**: Built-in scheduled tasks for maintenance, cleanup, and automated processes.

* **Developer-Friendly**: Extensive hooks and filters for developers to extend functionality. Clean, well-documented code following WordPress coding standards.

**Technical Highlights:**

* Uses WordPress best practices for security, sanitization, and validation
* Proper nonce verification for all form submissions
* KSES filtering for safe HTML output
* Efficient database queries and caching where appropriate
* Proper script and style enqueuing with dependency management
* Translation-ready with .pot file included
* Compatible with WordPress 3.0.1+ and PHP 7.2+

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

=== Key Developer Files ===

* `class-userspn-ai.php` - AI and automation layer
* `class-userspn-features.php` - Content restriction, approval, invitations, memberships
* `class-userspn-passkeys.php` - WebAuthn passkey authentication
* `class-userspn-sessions.php` - Session management
* `class-userspn-rest-api.php` - Admin REST API endpoints
* `class-userspn-privacy.php` - GDPR personal data exporter and eraser
* `class-userspn-validation.php` - Input validation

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

= 1.1.143 =
* Improvement: settings screens now breathe like MailPN's. Its Forms builder prints a 10px bottom margin utility on every field wrapper; this plugin's builder does not, so its settings rows sat 10px tighter. The same 10px row margin now applies to the settings fields in wp-admin, and the settings form carries the same 30px inner padding as the rest of the suite. No other screen changes.

= 1.1.142 =
* Fix: on pages that also carry the (hidden) profile popup, mobile browsers could offer the site's saved password when tapping an unrelated text input, such as a chatbot message box, as if it were the login username field. The real credential fields now declare what they are: the registration form's email field declares autocomplete="email" and its password field autocomplete="new-password" (and the Forms builder now prints the autocomplete token a field definition sets, so the registration honeypot's existing "off" is honoured too), and the email-code login field declares autocomplete="email". The sequential login form already declared username / current-password and is unchanged; the classic login tab keeps rendering through WordPress core's wp_login_form(). No behaviour changes.

= 1.1.141 =
* Improvement: more air between the field blocks of the extra profile fields editor (Users Manager > Settings, "Profile popup"). The blocks sat 10px apart, which read cramped on mobile now that the field headers are transparent with a thick border; inside that editor list they now sit 18px apart. No other screen changes.

= 1.1.140 =
* Enhancement: the UsersPN abilities now declare MCP metadata (meta.mcp.public, type tool), so the official WordPress MCP Adapter exposes them on its default server when AI integrations are enabled. Execution still requires the same capabilities as before.

= 1.1.125 =
* Fix: Plugin Check fixes: added the translators comments the checker requires next to four gettext calls with placeholders (the redirect page options, the post search results and the two membership access labels). No behaviour changes.

= 1.1.124 =
* Fix: the plugin's main message (the "Saved successfully" confirmation and the other notices) now stays visible above an open popup. The message layer sat far below the popup layer: on desktop the centred popup left room around it, but on mobile the popup is full-screen and covered the message completely, so a profile save looked like it had no confirmation. Every layer of the popup system was rescaled to the top of the valid z-index range with no ties, keeping the intended relative order: overlay 2147483639, popup 2147483640, tooltips 2147483643, tutorial layers 2147483644 to 2147483646, and the main message on top at 2147483647. The same values are now used in every stylesheet that defines these layers (front end and wp-admin alike), so no definition contradicts another.
* Fix: the "Paste options" popup and the "Remove field" confirmation dialog of the profile field options builder now show the official close (x) button in the top corner, like every other popup of the plugin. The popup system only injects that button when a popup contains no element with the close class, and the "Cancel" link of these two dialogs carries that class, so the injection was skipped and the dialogs had no x. The button is now part of the dialogs' own markup (the same button, with the same styling, that the popup system injects into the other popups), and the "Cancel" link keeps working exactly as before.

= 1.1.123 =
* Fix: popups opened inside wp-admin (for example the "Paste list" popup of the profile field options builder) no longer end up hidden under the dim overlay. The popup and overlay z-index values were above the maximum value browsers accept, so both were clamped to the same number and the winner was decided by document order — and in wp-admin the overlay was moved to the page body after the popup, covering it. The popup layer now uses the highest valid z-index and the overlay sits exactly one step below it, and the popup system now places the overlay at body level before the popup itself, so popups always stack above the overlay in every context (front end and wp-admin). No other behaviour changes.
* Improvement: the collapsible profile field sections (profile popup, registration form, wp-admin profile and the settings form viewer) now use the plugin's own toggle component — the same .userspn-toggle / .userspn-toggle-content accordion the settings pages and the field editor use — instead of the bespoke button-and-chevron pattern added in 1.1.121, whose CSS and click handler were removed so only one toggle system remains. The first section still starts open and the rest closed, the "General" section behaves like any other, and collapsing a section is still purely visual: its fields stay in the form and are saved as before.
* Fix: the profile avatar that the plugin adds to the navigation menu is now only ever injected into a header menu. The script previously used the first menu found anywhere on the page, which on mobile could be a footer menu, leaving the avatar floating below the footer; every lookup (block navigation, Bridge theme and the classic menu fallback) is now scoped to the site header, and if no header menu is detectable nothing is injected. Desktop behaviour is unchanged.

= 1.1.122 =
* Fix: the "Paste list" popup of the profile field options builder (and the "Remove field" confirmation dialog of the same editor) now use the complete official popup structure of the plugin (the .userspn-popup wrapper with its .userspn-popup-content card inside), like every other UsersPN popup. The paste dialog was missing that structure, so it did not stack above the global popup overlay: it opened dimmed and unreachable. The options builder also remembers which builder each paste popup belongs to when it is opened, because the official popup system moves the popup to the end of the page body; pasting with "Add" or "Replace" now reliably lands in the right field, exactly as before in every other respect (split by lines or commas, add or replace, same stored format).
* Fix: clearing a single-choice selector field in the profile now sticks. The form did send the empty value and it was stored, but on the next render the select had no option marked as selected, so the browser auto-selected the first option and the field "came back" with that value (and would have been saved again with it). Single selects now always render an empty option (labelled with the field placeholder when one is set) and mark it selected when the stored value is empty, so a cleared field stays visibly empty everywhere the fields are rendered: profile popup, registration form, wp-admin profile and settings forms. Multiple selectors, text fields, textareas, checkboxes and radios already kept their cleared values and are unchanged.

= 1.1.121 =
* Improvement: the extra profile field sections are now collapsible everywhere the fields are shown grouped by section: the profile popup and profile shortcode, the registration form, the wp-admin user profile and the "Current form" viewer in Settings. Each section shows its name in a header with a toggle (the same pattern as the per-plugin groups of the Notifications tab): the first section starts open and the rest start closed, and the built-in "General" section behaves like any other section. Collapsing a section is only visual: its fields stay in the form and are still saved when you update the profile or register, exactly as before. Sites that never defined a section keep the previous flat list of fields, unchanged.


= 1.1.120 =
* Improvement: the options of a "select" field in the extra profile fields editor are no longer typed into a "one option per line" textarea. There is now a proper options builder: one row per option with a drag handle to reorder (plus move up and move down buttons, which also work on touch screens), a remove button per row, an "Add option" button and a "Paste list" popup that splits pasted text into options (one per line, or comma separated in a single line) and can add them to the current options or replace them. Empty rows are discarded when saving, and two options with the same label (ignoring case and accents) are highlighted and block the save, because they would store the same value. Nothing changes in what is stored: the options are still the same list of labels, saved one per line exactly as before, so the profile popup, the registration form, the selector and every integration keep working unchanged. A field whose options were merged into one by the bug fixed in 1.1.119 shows up as a single row with the merged text: delete that row and add or paste the real options to repair the field.


= 1.1.119 =
* Fix: saving a "select" field in the extra profile fields editor merged all of its options into a single one. Root cause: the save handler read the "one option per line" textarea with sanitize_text_field(), which converts line breaks into spaces, and only split the text into lines afterwards, so the field was stored with one single option whose label was every label joined together (for example "Generador Manifestante Proyector Reflector" with the value "generador-manifestante-proyector-reflector"). The handler now reads the textarea with sanitize_textarea_field(), which preserves the line breaks, and trims each line and discards the empty ones when building the options. Fields that were already saved with merged options are not repaired automatically: edit each affected field, put its options back one per line and save it again.

= 1.1.118 =
* Fix: selector fields in the profile popup (and in the registration form and the WordPress profile screen) could grow wider than their container: the selected values were painted on a single line that overflowed to the right, widening the whole form past the popup. Root cause: the selected-value chip (.userspn-selector__multi-value) had no max-width or min-width:0 and its label is kept on one line, so a chip could never shrink below the full width of its longest label; and the field rows are laid out with display:inline-table columns, whose auto layout grows a column to the widest unbreakable content. The UsersPN selector now carries the full containment pattern already used by the PN Customers Manager selector, with explicit userspn-prefixed rules: every selector box is border-box with max-width:100% and min-width:0, selected values wrap inside the control, a long chip or single value is cut with an ellipsis, the search input can shrink, and the dropdown stays inside the available width. The form side is contained too: the wrapper -> column -> field chain shrinks (min-width:0, max-width:100%), the columns use fixed table layout in the profile popup, the profile edit form and the register form, and the profile popup content no longer scrolls sideways. Presentation only: opening, searching, selecting and saving work exactly as before.

= 1.1.117 =
* Fix: no extra profile field was rendered in the profile popup or in the WordPress profile screen (only the save button appeared). Root cause: the form wrappers USERSPN_Forms::userspn_input_wrapper_builder() and userspn_input_display_wrapper() treated the presence of a 'section' key as a legacy structural marker and only painted something for the values 'start' or 'end'; since 1.1.114 every profile field carries 'section' with its profile section id ('general', ...), so every field fell into that branch and silently rendered nothing. The structural branch now only triggers for exactly 'start' or 'end' (the settings screens keep using those markers unchanged); any other value renders the field normally. Grouping (userspn_user_register_group_fields()) and saving (userspn_profile_save_fields()) were audited and already use the current section semantics, so they are unchanged.
* Improvement: the Notifications tab of the profile popup (and the same central preferences form in the WordPress profile screen and the [userspn-notifications] shortcode) no longer shows one long list. Each suite plugin is now a collapsed section: the plugin name in the header opens and closes its events-by-channel table, and each header carries a master switch for that plugin. The switch is on when the plugin has any active notification; switching it off and saving turns every notification of that plugin off, while switching it on keeps the individual event switches exactly as they are.
* Improvement: the suite button classes (.userspn-btn, .userspn-btn-mini and .userspn-btn-transparent) now pin their essential properties with !important, so themes can no longer restyle them, and they never render a text shadow (text-shadow: none !important).

= 1.1.116 =
* Fix: the plugin text domain is now actually loaded (corrupted "Text Domain" header and a text domain load hook registered after it had already fired), so the plugin interface is translated again.

= 1.1.115 =
* Fix: the "Extra fields in the user profile" editor in Users Manager > Settings (Profile popup section) was hidden behind the "Extended registration" toggle, so on sites with extended registration off there was no visible way to define the extra profile fields, nor to reach the "Profile field sections" manager and the per-field "Section" selector added in 1.1.114. The editor is now always shown in the same place: the extra fields are also asked in the profile popup and in the admin user editor, not only in the extended registration form. No stored data changes: existing fields, sections and user meta are untouched.
* Fix: USERSPN_Functions_User::userspn_user_register_get_fields() is now declared static (it never used $this). The static sections API userspn_user_register_get_field_sections() called it with self::, which throws an Error on PHP 8 and broke consumers such as the PN Customers Manager chatbot node popup. Existing instance calls keep working.

= 1.1.114 =
* Feature: the extra profile fields can now be grouped into sections. In Users Manager > Settings, the "Extra fields in the user profile" editor includes a "Profile field sections" manager to create sections (name and order), and each field editor has a "Section" selector to assign the field to a section (or leave it in the default "General" section). The user profile shows the fields grouped under their section titles in the frontend profile form, the registration form and the wp-admin user profile. Existing fields and user data are untouched: fields defined before this version belong to the "General" section until they are reassigned. Other PN suite plugins can read the full structure with USERSPN_Functions_User::userspn_user_register_get_field_sections() (or the userspn_get_profile_field_sections() function and the userspn_register_field_sections filter); every field returned by userspn_user_register_get_fields() now also carries 'section', 'section_label' and 'section_order' keys.

= 1.1.113 =
* Improvement: Buttons with text no longer include icons (tutorial navigation, security log actions and the passkey sign-in button). Icon-only buttons with tooltips and social sign-in icon buttons are unchanged.
= 1.1.112 =
* Improvement: all loading states now use the official USERSPN_Data::userspn_loader() loader. The "Loading..." / "Loading sessions..." placeholders in the profile footer (passkeys and sessions tabs) were replaced with the Data loader, and the busy states of the bot-analysis retry button and the two-factor buttons now show the official mini loader instead of "Loading..." text. The avatar image alt text is unchanged (it is not a loader).

= 1.1.111 =
* Improvement: all popups are now generated only with the plugin popup class (userspn-popup + shared userspn-popup-overlay + USERSPN_Popups API). The "Current form" viewer in the register fields editor was not a real popup (its trigger carried the popup class and the viewer was a plain hidden div that nothing opened): the trigger now uses userspn-popup-open and the viewer is a userspn-popup with userspn-popup-content. The bot analysis popup no longer toggles the shared overlay by hand or registers its own close/overlay handlers; it opens through USERSPN_Popups and closes with the global popup handlers. The recommended plugins popup content no longer uses an inline padding style (userspn-p-30 class instead).

= 1.1.109 =
* Fix: the AI abilities existence check no longer calls wp_get_ability()/wp_get_ability_category() (they trigger a WP_Abilities_Registry::get_registered "Ability not found" _doing_it_wrong notice for abilities that are not registered yet). Only the notice-free wp_has_ability()/wp_has_ability_category() checks are used now.


= 1.1.108 =
* Fix: switch slider knobs are now vertically centred on the track in every variant and switches no longer shrink in flex rows; settings footer icons no longer show a link underline.

= 1.1.107 =
* Fix: test messages sent to Telegram and WhatsApp no longer show HTML entities literally (for example "&amp;" in the site name); entities are decoded before the message leaves WordPress.

= 1.1.106 =
* Fix: the welcome tutorial popup now scrolls internally: the step body scrolls inside the box while the header and footer stay fixed (sticky), so the last options and the Finish button are always reachable, also on mobile.

= 1.1.105 =
* Fix: the first submenu under Users Manager is now "Settings", like the rest of the PN suite, instead of repeating the plugin name. Menu order is now Settings, Statistics, Security Logs, Memberships and Access & approvals.

= 1.1.104 =
* Improvement: in the Restricted content block, allowed roles are now chosen with the plugin's searchable multi-select (chips + search) instead of one checkbox per role. Saved blocks keep working unchanged: the same roles attribute is stored.

= 1.1.102 =
* Buttons carry text only (no decorative icons); the booking configuration popup is titled Configuration with a plain Save button.


= 1.1.101 =
* New: Suite Integrations can send a real Telegram/WhatsApp test message to a test destination (prefilled with your configured destination, never saved), next to the read-only connection test. WhatsApp reuses the approved template configured in MailPN when there is one.

= 1.1.100 =
* Fix: buttons can no longer stretch to giant heights in flex column layouts (landscape phones).

= 1.1.99 =
* Full i18n review (7 languages): fixed plural/context translation lookups, false friends, untranslated strings and informal address forms; regenerated .po/.mo/.l10n.php.

= 1.1.98 =
* Fix: auto-login ("Login as") links now use a signed, expiring token instead of a WordPress nonce bound to the administrator session, so they work in a private/logged-out window. Users without a stored secret token get one generated when the link is created. Legacy links carrying the raw secret only work with a nonce valid for the current session.

= 1.1.95 =
* Fix: positional (html_multi) form arrays keep empty and duplicate entries, so row indexes stay aligned between sibling fields. Previously empty/duplicate values were filtered per field, shifting later rows (for example a new child surname could be saved on the previous child in Padres en la Nube).

= 1.1.94 =
* New: "Hide WooCommerce account icon" setting under Profile popup. When the profile icon is shown in the navigation menu, the WooCommerce My Account icon block is removed from the header (with a CSS fallback for classic themes/menu links), so only the Users Manager profile icon is visible in the navigation bar. Profile-icon placement settings are also exposed to the REST settings endpoint for administrators.

= 1.1.93 =
* Mobile/tablet usability (360/768/1024px, desktop unchanged): profile-popup tab bar scrolls horizontally instead of clipping tabs (it was overflow:hidden), WooCommerce subtabs and social/profile triggers reach 44px touch targets (nav-menu avatar stays 30px inside a 44px target), form fields use 16px on phones so iOS Safari does not auto-zoom, notification/analytics tables scroll inside their containers, the profile popup keeps a tablet margin and uses full dynamic viewport height with safe-area padding on phones, the fixed 800px popup player no longer overflows, profile-completion links are 44px with readable muted text, the outline button variant meets contrast on small screens, and keyboard focus is visible on tabs/buttons. No new strings, no JS or markup changes.

= 1.1.92 =
* New: suite notification preferences in the profile Notifications tab. Users choose per PN plugin (Customers Manager, MailPN, Tasks Manager, Cookies Manager, Learning Manager, Users Manager and Suite Pro), per event and per channel (email, Telegram, WhatsApp, SMS), with a master opt-out switch, per-plugin "Email only"/"All off" shortcuts, destination fields (Telegram chat ID, WhatsApp/SMS phone in international format) and explicit per-channel consent. Transactional events default to email on; marketing and reminder events default to off. The same central form also appears in WordPress profile settings (profile.php / user-edit.php), so users and admins can edit preferences from the popup or from settings indistinctly — both read and write the same user meta and stay in sync, and the legacy master switch and notification language live in that one form instead of being duplicated. The tab no longer requires MailPN to be active.
* New: Suite Integrations section in UsersPN settings (administrators only) to connect the shared Telegram bot, WhatsApp Cloud API and Twilio SMS credentials for the whole suite, with per-channel status, a read-only "Test connection" check that never sends a message (and does nothing when no credentials are saved), and a per-plugin channel matrix. API keys are stored with the suite enc:v1: encryption, shown masked, and never included in settings exports.
* Developers: other PN plugins register events through the pn_notification_catalog filter and check userspn_notification_allowed($user_id, $plugin, $event, $channel) / userspn_notification_destination($user_id, $channel) before sending. Preferences live in the pn_notification_preferences user meta ([plugin][event][channel] = bool); destinations and consent timestamps in pn_notification_destinations. Unknown plugins/events/channels, disabled channels and missing destination/consent all return false.
* Privacy: notification preferences, destinations and consent are included in the personal-data export and removed by the eraser and on uninstall. The legacy notifications AJAX endpoint now only accepts the two fields it originally owned.

= 1.1.91 =
* Fix: the AI layer is now registered when the plugin loads instead of from the init constructor, so the wp_abilities_api_init hook is never missed.

= 1.1.90 =
* Fix: WordPress Abilities API registration now happens only on the dedicated wp_abilities_api_categories_init / wp_abilities_api_init hooks. The previous 'init' fallback ran before wp_abilities_api_init and triggered "registered too early" notices that could dirty REST JSON responses and, in some setups, prevent the abilities from registering at all. The shared pn-suite category is registered only on wp_abilities_api_categories_init (deduplicated across PN plugins), and registration flags are only set after successful registration. The pn/v1 REST discovery, OpenAPI and llms.txt endpoints are unchanged and keep working without the Abilities API.

= 1.1.89 =
* Performance: UsersPN assets (common bundle, admin styles/scripts and the selector) now load in wp-admin only on UsersPN screens (menu pages, user list/profile screens carrying UsersPN fields, the post editor with the content-access meta box, and the widgets screen) instead of every wp-admin screen. Sites that need them elsewhere can force loading with the userspn_force_admin_assets filter. The pn/user-lookup and pn/security-events abilities are deliberately not cached: they expose personal/security data and write an audit-log entry on every read.
* Accessibility/UX: visible keyboard focus on UsersPN admin screens, aria-labels on icon-only controls (remove element, popup close), and call-to-action links on the empty Invitations and Members states.

= 1.1.88 =
* Translations: complete Italian (it_IT), Portuguese (pt_PT), Catalan (ca), Galician (gl_ES), Asturian (ast) and Basque (eu) translations added, in friendly informal address throughout. Machine-assisted from the Spanish translation; human review recommended, especially for Asturian and Basque.

= 1.1.87 =
* Performance: front-end CSS/JS (popups, selector, tooltips, Trumbowyg, DataTables, main styles/scripts, public, email-code/social/passkey and 2FA assets) is no longer enqueued on every page. It loads only when the profile/login popup is enabled in the settings (the modal keeps working site-wide), the newsletter exit popup or the menu profile icon is enabled, a popup/notice shared link is opened, on the WooCommerce My Account page or the configured account page, on role-restricted content, or where a UsersPN login/registration/profile shortcode or block is present; shortcodes/blocks in widgets, menus or template parts enqueue the assets late as a safety net, and the hidden popup markup is not printed on pages that do not need it. Sites triggering the popup from hard-coded theme markup can force loading with the new userspn_enqueue_frontend_assets filter. Admin enqueues are unchanged

= 1.1.86 =
* Admin menu title harmonised with the PN suite (no PN prefix in the sidebar).
* Spanish (es_ES) translation revised to informal "tú" address throughout.


= 1.1.85 =
- New: "Suite Pro" section at the bottom of the Settings screen (administrators only) describing the optional PN Suite Pro add-on and linking to padresenlanube.com (pricing placeholder); it shows "Pro active" instead when PN Suite Pro is detected. No locked features, no tracking, and this plugin never installs or updates Pro

= 1.1.84 =
- Paid memberships with Stripe Checkout (new UsersPN > Memberships screen, administrators only): the feature is fully off until a Stripe secret key is saved — without a key the [userspn_membership] portal renders nothing, checkout and the billing portal refuse to run and the webhook rejects every request. Secret key and webhook signing secret are stored with the suite enc:v1: encryption, masked in settings and excluded from exports; no card data ever reaches the site and no Stripe SDK is used (Checkout Sessions and billing portal sessions are created over the Stripe API with wp_remote_post)
- Plans: name, price, currency, billing interval (one-time/daily/weekly/monthly/yearly with interval count), role granted (roles with administrator capabilities cannot be sold), access duration in days (0 = subscription period, or lifetime for one-time plans) and drip delay in days before the role is granted. Editing a plan affects new checkouts only
- Signed, idempotent webhook at /wp-json/userspn/v1/stripe-webhook (checkout.session.completed, invoice.paid, customer.subscription.updated, customer.subscription.deleted): HMAC-SHA256 signature verification with 300-second tolerance, event-ID deduplication table, access granted only by the webhook and never by the browser return. Renewals extend expiry, cancel-at-period-end keeps access until the period ends, past-due keeps access until the paid period runs out, and subscription deletion revokes the role (only if UsersPN granted it — a pre-existing role is never stripped)
- Member portal shortcode [userspn_membership] (show and plan attributes): plan, status, start/expiry dates, plan list with checkout buttons and Stripe billing portal link for payment method, invoices and cancellation (enable the customer portal once in the Stripe dashboard). One active subscription per user; a second subscription checkout is blocked and plan changes happen in the billing portal
- Integration with role-based content restriction: the granted role unlocks restricted posts, [userspn_restrict] sections and the Restricted content block, and restricted messages link to the member portal URL when configured. Hourly cron expires memberships and activates drip-delayed ones (also checked lazily for the current user), members can be revoked manually from the admin list, membership data is included in GDPR export/erase, and audit log entries carry plan IDs and statuses only, no personal data
- Known limits: prices are created inline per checkout (no Stripe Product/Price catalogue sync), no tax/VAT calculation, no trials, refunds do not revoke access automatically, plan changes in the billing portal keep the role granted at purchase until the next checkout, and the members list shows the 100 most recently registered members

= 1.1.82 =
- Plugin Check: the social account-linking confirmation form is now escaped for its HTML context with wp_kses() and the plugin allowlist (USERSPN_KSES) instead of being passed to wp_die() unescaped; the form URL, hidden fields and labels were already escaped individually, and the confirmation button keeps working as before
- Packaging: development-only tooling (devtools/, including devtools/loader.php) is excluded from the distribution package via .distignore and is not present in the shipped copy

= 1.1.81 =
- PN suite menu block: the plugin menu now sits at position 80.3 so all PN plugins stay consecutive in wp-admin (80.1 Customers Manager, 80.2 MailPN, 80.3 UsersPN, 80.4 Tasks Manager, 80.5 Cookies Manager, 80.6 Learning Manager)
- No external font or CDN requests: the Material Symbols Outlined icon font is bundled locally (assets/fonts/, Apache License 2.0) instead of loaded from Google Fonts, the custom login page uses the system font stack instead of importing Inter from Google Fonts, and Chart.js 4.4.7 (MIT) is bundled locally (assets/js/vendor/chart-4.min.js) instead of loaded from the jsDelivr CDN

= 1.1.80 =

- Plugin Check hardening: the pending two-factor login no longer starts a PHP session on every request (which broke page caching and Site Health); it now uses a short-lived transient keyed by an HMAC of a random HttpOnly cookie token (10-minute expiry, token rotation, attempt counting server-side, single-use). The sequential login form now correctly redirects to the 2FA verification screen, and cancelling a pending 2FA login requires a nonce
- Removed the remaining session_start() calls (an unused form-values stash in the public AJAX handler and the sequential-login 2FA branch, which also revokes the auth cookie until the second factor is verified)
- Input handling: AJAX and callback parameters are sanitized by type (sanitize_key/sanitize_email/absint with wp_unslash), OAuth callbacks only read their documented parameters, passwords and WebAuthn/settings JSON are unslashed without altering them, and user-agent/referrer/IP server values are sanitized
- wp_safe_redirect everywhere, debug logging only under WP_DEBUG, direct-access guards on all include files, and translators comments for placeholder strings

= 1.1.79 =

- Role-based content restriction: "UsersPN content access" meta box on posts, pages and public custom post types to limit content to selected roles or any logged-in user; visitors without access get a configurable members-only message with login/registration links instead of the content, also in excerpts, feeds, comments, oEmbed and REST API responses (raw and rendered), and restricted content is never included in the HTML sent to them; administrators always have access and singular restricted posts send no-cache headers
- New [userspn_restrict roles="..."] shortcode and dynamic "Restricted content" Gutenberg block (userspn/restrict) with role checkboxes and optional custom message
- Registration approval (new setting under UsersPN > Access & approvals, off by default): new registrations stay pending and cannot sign in (password, social, email code, passkeys, auto-login tool, REST/app passwords) until approved; administrator and user are emailed, pending/rejected accounts are managed from the new Access & approvals screen (create_users), and administrator-created accounts skip approval
- Invitation links: administrators create links with an assigned role, expiry and maximum uses; tokens are stored as HMAC hashes, compared with hash_equals, shown only once, rate limited on failed redemption and consumed atomically; registering through a valid invitation grants the role and skips approval; invitations can be listed and revoked
- Registration form now tells new users when their account is awaiting approval; approval status and invitation ID are included in the GDPR personal data export
- Known limits: restricted post titles remain visible in listings and search results, media library files attached to restricted posts are not protected, users who can edit a restricted post still receive its raw content through the REST API (needed by the block editor), third-party APIs or plugins that read post_content directly bypass the restriction, and full-page caches must honour the no-cache headers or exclude restricted posts. Registration approval applies to every new account, including newsletter sign-ups and WooCommerce checkout registrations, unless the userspn_registration_requires_approval filter exempts them

= 1.1.78 =

- AI & automation layer: administrator-only WordPress Abilities pn/user-lookup and pn/security-events (pn-suite category, WordPress 6.9+, guarded on older versions) returning minimal account data and PII-free audit events — never password hashes, 2FA secrets/backup codes, passkey credentials, session tokens or IP addresses
- REST routes under /wp-json/pn/v1/ reusing the ability callbacks (user-lookup, security-events), plus the shared PN Suite discovery index (/wp-json/pn/v1/abilities) and generated OpenAPI document (/wp-json/pn/v1/openapi.json), registered once across PN plugins via the pn_ai_abilities filter; authenticate with WordPress Application Passwords
- Shared /llms.txt endpoint, claimed only if no other PN plugin has registered it (pn_ai_llms_txt_registered), with per-plugin sections via the pn_ai_llms_txt_sections filter; capability descriptions only, no user data
- New "AI integrations" setting (on by default) to disable the whole layer; no outgoing webhooks by design, since identity/security events must not be pushed to third parties
- AI-layer user lookups and security-event reads are recorded in the audit log

= 1.1.77 =

- Renamed to UsersPN – Login, Registration & 2FA, with updated wordpress.org tags, short description and screenshots; tested up to WordPress 7.2
- Onboarding: "Repeat tutorial" button in the settings footer, labelled footer buttons (Recommended plugins, Import, Export), and the last tutorial step now links to testing your login, configuring registration, documentation and support
- Recommended plugins modal now lists all six PN plugins, including PN Learning Manager, with correct Active/Install/Activate states
- Statistics page title now matches its menu label; empty statistics and security-log states include a next-step link
- English is now the source language throughout the admin (statistics labels, security emails and messages); smaller settings banner

= 1.1.76 =

- Security: social login requires a provider-verified email (Google, GitHub, Apple); first-time account linking requires confirmation via a link emailed to the account, and a different linked identity is rejected
- Security: Facebook sign-in is limited to identities already linked by Facebook ID, since Facebook does not expose a reliable email-verification flag
- Security: TOTP QR code is generated locally in the browser; the secret is no longer sent to Google Charts. If you enabled TOTP with the old QR, you can rotate the secret from your profile
- Security: anti-enumeration in sequential login (identical response, no name or avatar, rate limited) and in registration; email login codes are stored hashed and generated with a CSPRNG
- Security: OAuth client secrets and the Apple private key are encrypted at rest (sodium), masked in settings and excluded from settings exports
- Security: per-session passkey challenges, optional user-verification enforcement, TOTP anti-replay and 2FA attempt rate limiting
- Security: CSV import role allowlist (administrator only for super admins); removed backup/debug files from the package

= 1.1.70 =

- Add immutable audit log system tracking login, logout, registration, profile updates, role changes, password changes, 2FA events, settings changes, session revocations, and passkey operations
- Add user_id column to security logs table for linking events to specific users
- Add audit log event type configuration with icons and color-coded labels in the security logs admin view
- Add security log filters by event type, status, user ID, IP address, and date
- Add User column to the security logs table showing linked user with profile link
- Add configurable audit log retention period with automatic cleanup via daily cron job
- Add GDPR privacy compliance with WordPress personal data exporter integration (profile data, login history, security data, OAuth connections, newsletter status)
- Add GDPR personal data eraser integration to anonymize security logs and remove all plugin user meta, avatars, and passkey credentials
- Add session management using WordPress core WP_Session_Tokens with device name detection
- Add session enrichment on login with device name and login timestamp
- Add AJAX endpoints to list, revoke individual, and revoke all user sessions
- Add Sessions tab in the frontend profile popup showing active sessions with revoke controls
- Add REST API under /wp-json/userspn/v1/ with admin-only endpoints for users, audit logs, sessions, and settings
- Add REST API user endpoints with search, role filtering, and pagination support
- Add REST API audit log endpoints with filtering by event, user, date range, and IP
- Add REST API session management endpoints for listing and revoking sessions
- Add Passkeys (WebAuthn) authentication support for passwordless login
- Add server-side WebAuthn implementation without external Composer dependencies using native PHP openssl functions
- Add passkeys database table for storing credential IDs, public keys, sign counts, and device names
- Add passkey registration flow from the user profile with device naming
- Add passkey authentication flow from the login form
- Add Passkeys tab in the frontend profile popup for managing registered passkeys
- Add "Sign in with Passkey" button on the login form when passkeys are enabled
- Add passkeys settings option to enable or disable the feature globally
- Add sessions management settings option to enable or disable the feature globally
- Add dynamic post type selector for profile redirect page setting in admin
- Add userspn_get_posts_by_type AJAX handler to fetch posts by custom post type for the redirect page selector
- Add Bridge theme by Qode navigation support for the profile menu icon injection
- Preserve redirect URL on cloned profile menu buttons when redirect to page is active
- Update security logs table schema with user_id column and index via dbDelta migration
- Update database version to 1.1.61 with automatic migration on plugin load
- Update plugin main class to load privacy, sessions, REST API, and passkeys modules
- Update plugin main class to log logout and failed login events via wp_logout and wp_login_failed hooks
- Update 2FA class to log audit events when enabling or disabling two-factor authentication
- Update user functions class to log audit events on login, registration, and profile save
- Update AJAX handler to log audit events on user deletion, role assignment, settings save, and profile edit
- Update cron daily job to clean up audit log entries older than the configured retention period
- Update Spanish translations and compiled .mo/.l10n.php with all new strings for audit log, sessions, passkeys, and privacy features
- Update translation template .pot file with all new translatable strings

= 1.1.60 =

- Add custom login page style option to replace the default WordPress login and password reset page appearance with a modern design
- Add new stylesheet with card-based layout, Inter font, styled inputs, responsive design, and password strength meter styling for the WordPress login and password reset pages
- Enqueue custom login page stylesheet on login_enqueue_scripts when the option is enabled
- Add settings banner visibility option allowing administrators to show or hide the banner image at the top of the settings page
- Add hide button on the settings banner image with confirmation dialog, loader overlay, and fade-out animation
- Add userspn_hide_banner AJAX endpoint to persist banner visibility preference
- Move all popups and their overlay to the document body to escape stacking context issues caused by WordPress block navigation z-index
- Increase popup and overlay z-index to prevent popups from being hidden behind other elements
- Fix default value logic in form fields using strict check instead of empty() to prevent overriding legitimate empty or zero values with defaults
- Add WP_User instanceof check in userspn_profile_fields to prevent errors when the user parameter is not a valid user object
- Add user ID validation before rendering the auto-login tool section in user profile fields
- Only render Akismet protection option when the Akismet plugin is active instead of showing it as disabled
- Store tutorial completion status as completed or skipped string instead of a boolean value for more granular tracking

= 1.1.50 =

- Fix ValueError in dashboard widgets by replacing printf with str_replace for widget titles to prevent PHP 8 format specifier errors from translations
- Fix Spanish translation of "New users (%s)" which was missing the s in the format specifier
- Fix Spanish translation of "IP" (was incorrectly translated as "Propiedad intelectual")
- Add Spanish translations for two-factor authentication strings including backup codes, security alerts, and verification codes
- Update line number references across translation files to match current source code
- Update compiled .mo binary and .l10n.php with all new and corrected translations

= 1.1.42 =

- Add Facebook OAuth authentication handler with token exchange and user profile retrieval
- Add GitHub OAuth authentication handler with separate email endpoint handling
- Add Apple Sign In authentication handler with JWT client secret generation
- Implement REST API and admin-ajax.php callback endpoints for all social login providers
- Update social login settings to display both primary and fallback redirect URIs for each provider
- Add redirect URI validation helpers for Google, Facebook, GitHub, and Apple in admin settings
- Configure OAuth callback handlers with automatic user creation and login functionality
- Add user meta storage for social provider IDs and last login timestamps
- Implement email code login feature with 6-digit verification codes
- Add rate limiting for email code requests (1 code per minute per user)
- Add brute force protection with maximum 5 verification attempts
- Implement 15-minute expiration for email verification codes
- Add MailPN integration for email code delivery with wp_mail fallback
- Create unified social login UI with circular provider icons
- Add social login icons to both login and registration forms
- Implement auto-focus navigation between verification code digit inputs
- Add paste support for 6-digit code entry
- Include resend button with 60-second countdown timer for email codes
- Add registration page tracking in user metadata
- Create admin column for viewing user registration source with filtering capabilities
- Update social login icon borders to use theme main color
- Fix Apple OAuth field name from client_id to service_id for consistency
- Add nonce validation for all AJAX endpoints
- Implement automatic cleanup of verification code metadata after successful login
- Add inactive user warning flag reset on social login

= 1.1.5 =

WP references swapped to PN
wordpress-heroes.com to padresenlanube.com
New prefixes in CSS root styles
Popup CSS styles centralized
New ajax loader based on CSS completely
mail_userspn_init to MAILPN slug
Forms style classes fixes
'true' strings to boolean in forms arrays
Notifications finally managed by Mail Manager - PN
CSS and JS loaded correctly with localize and enqueue functions
Dashboard logo options fixed
New version 1.0.0 updated in main
Ready for last version release XD
README.txt and main php file changed in Tag 1.0.0

= 1.0.0 =

Hello world!