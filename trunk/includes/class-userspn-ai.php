<?php
/**
 * AI / automation layer for USERSPN (PN Suite).
 *
 * Registers admin-only WordPress Abilities (WordPress 6.9+, guarded), the
 * matching REST routes under pn/v1, the shared PN discovery index and
 * OpenAPI document, and — only if no other PN plugin has claimed it — the
 * shared /llms.txt endpoint.
 *
 * Identity data is never exposed to anonymous callers and never pushed out:
 * there are deliberately no outgoing webhooks in this plugin (see README,
 * "AI & automation"). Both abilities are read-only, require an administrator
 * (manage_options + list_users) and return the minimum data needed; password
 * hashes, activation keys, 2FA secrets/backup codes, passkey credential IDs
 * and public keys, session tokens and IP addresses are never returned.
 *
 * Shared PN Suite conventions (idempotent across plugins). The pn_ai_*
 * hook names and the pn/v1 REST namespace intentionally use the shared
 * PN Suite prefix instead of this plugin's userspn_ prefix: they are the
 * cross-plugin registry every PN plugin reads and writes, so renaming
 * them per plugin would break discovery. All UsersPN-only hooks, options
 * and routes keep the userspn_ / userspn/v1 prefix:
 * - Ability definitions are collected through the `pn_ai_abilities` filter
 *   (associative array keyed by ability id). The discovery index and the
 *   OpenAPI document are generated from that filter at request time, so the
 *   plugin that happens to register the routes serves every PN plugin.
 * - The first plugin to claim discovery sets `pn_ai_discovery_registered`;
 *   the first to claim /llms.txt sets `pn_ai_llms_txt_registered`. Other
 *   plugins only contribute definitions/sections through the filters
 *   `pn_ai_abilities` and `pn_ai_llms_txt_sections`.
 *
 * @link       padresenlanube.com/
 * @since      1.1.78
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

if (!defined('ABSPATH')) {
	exit;
}

class USERSPN_AI {

	const REST_NAMESPACE = 'pn/v1';
	const OPTION_ENABLED = 'userspn_ai_integrations_enabled';
	private static $hooks_registered = false;
	const ABILITY_CATEGORY = 'pn-suite';

	/** @var bool Whether this instance already registered the abilities. */
	private $abilities_registered = false;

	/** @var bool Whether this instance already registered the category. */
	private $category_registered = false;

	/**
	 * Master switch: the "AI integrations" setting. On by default; when off,
	 * nothing in this class is registered (no abilities, no pn/v1 routes
	 * from UsersPN, no discovery/llms.txt claim, no llms.txt section).
	 */
	public function is_enabled() {
		$enabled = get_option(self::OPTION_ENABLED, 'on') === 'on';
		return (bool) apply_filters('userspn_ai_integrations_enabled', $enabled);
	}

	/**
	 * Hook everything up. Called from USERSPN::userspn_define_common_hooks()
	 * (which runs on `init` priority 0), so later `init` priorities and
	 * `rest_api_init` / `template_redirect` are still ahead of us.
	 */
	public function register_hooks() {
		if (self::$hooks_registered) {
			return;
		}
		self::$hooks_registered = true;
		if (!$this->is_enabled()) {
			return;
		}

		// Shared PN Suite registries: contribute definitions/sections even
		// when another PN plugin ends up serving discovery or llms.txt.
		add_filter('pn_ai_abilities', [$this, 'add_ability_definitions']);
		add_filter('pn_ai_llms_txt_sections', [$this, 'add_llms_txt_section']);

		// WordPress Abilities API (6.9+). Registration must happen only
		// on the dedicated hooks: registering on 'init' (or immediately
		// after the hook already fired) runs outside
		// wp_abilities_api_init and triggers "registered too early"
		// notices, which also dirty REST JSON responses. On WordPress
		// versions without the Abilities API these hooks never fire and
		// the pn/v1 REST discovery/OpenAPI/llms.txt paths keep working.
		add_action('wp_abilities_api_categories_init', [$this, 'register_ability_category']);
		add_action('wp_abilities_api_init', [$this, 'register_abilities']);

		add_action('rest_api_init', [$this, 'register_rest_routes']);

		// Shared /llms.txt: claim it on init, only if nobody else has.
		if (did_action('init') && !doing_action('init')) {
			$this->maybe_register_llms_txt();
		} else {
			add_action('init', [$this, 'maybe_register_llms_txt'], 5);
		}
	}

	/* ---------------------------------------------------------------------
	 * Ability definitions (single source of truth for Abilities + REST +
	 * discovery + OpenAPI)
	 * ------------------------------------------------------------------- */

	/**
	 * This plugin's ability definitions, keyed by ability id.
	 */
	public function get_ability_definitions() {
		return [
			'pn/user-lookup' => [
				'id' => 'pn/user-lookup',
				'label' => __('Look up a user', 'userspn'),
				'description' => __('Administrator only. Look up a single WordPress user by user_id, email or login (provide exactly one) and return minimal account data: id, login, email, display name, roles, registration date, last login, registration method, whether two-factor authentication is enabled (and its method) and how many passkeys are registered. Use it to verify that an account exists and how it is secured before acting on it. Read-only, no side effects. Password hashes, 2FA secrets or backup codes, passkey credentials, session tokens and IP addresses are never returned.', 'userspn'),
				'category' => self::ABILITY_CATEGORY,
				'plugin' => 'UsersPN',
				'readonly' => true,
				'requires_capability' => 'manage_options',
				'rest_method' => 'GET',
				'rest_route' => '/pn/v1/user-lookup',
				'input_schema' => [
					'type' => 'object',
					'properties' => [
						'user_id' => [
							'type' => 'integer',
							'minimum' => 1,
							'description' => __('WordPress user ID.', 'userspn'),
						],
						'email' => [
							'type' => 'string',
							'format' => 'email',
							'description' => __('Exact account email address.', 'userspn'),
						],
						'login' => [
							'type' => 'string',
							'description' => __('Exact account username (user_login).', 'userspn'),
						],
					],
					'anyOf' => [
						['required' => ['user_id']],
						['required' => ['email']],
						['required' => ['login']],
					],
					'additionalProperties' => false,
				],
				'output_schema' => [
					'type' => 'object',
					'properties' => [
						'id' => ['type' => 'integer'],
						'login' => ['type' => 'string'],
						'email' => ['type' => 'string', 'format' => 'email'],
						'display_name' => ['type' => 'string'],
						'roles' => [
							'type' => 'array',
							'items' => ['type' => 'string'],
						],
						'registered_at' => ['type' => 'string', 'format' => 'date-time'],
						'last_login_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
						'registration_method' => ['type' => ['string', 'null']],
						'two_factor_enabled' => ['type' => 'boolean'],
						'two_factor_method' => ['type' => ['string', 'null'], 'enum' => ['app', 'email', null]],
						'passkeys_count' => ['type' => 'integer', 'minimum' => 0],
					],
					'required' => ['id', 'login', 'email', 'display_name', 'roles', 'registered_at', 'last_login_at', 'registration_method', 'two_factor_enabled', 'two_factor_method', 'passkeys_count'],
					'additionalProperties' => false,
				],
			],
			'pn/security-events' => [
				'id' => 'pn/security-events',
				'label' => __('Recent security events', 'userspn'),
				'description' => __('Administrator only. Return the most recent UsersPN security/audit events (logins, failed logins, registrations, 2FA and passkey changes, role and settings changes, session revocations), newest first. Optionally filter by event name, user_id or a "since" date-time, and cap the result with limit (default 20, max 100). Use it to check for suspicious sign-in activity or to confirm that an expected account event happened. Read-only, no side effects. Email addresses, IP addresses, user agents and the raw event payload are deliberately omitted.', 'userspn'),
				'category' => self::ABILITY_CATEGORY,
				'plugin' => 'UsersPN',
				'readonly' => true,
				'requires_capability' => 'manage_options',
				'rest_method' => 'GET',
				'rest_route' => '/pn/v1/security-events',
				'input_schema' => [
					'type' => 'object',
					'properties' => [
						'limit' => [
							'type' => 'integer',
							'minimum' => 1,
							'maximum' => 100,
							'default' => 20,
							'description' => __('Maximum number of events to return.', 'userspn'),
						],
						'event' => [
							'type' => 'string',
							'pattern' => '^[a-z0-9_]+$',
							'description' => __('Only return this event type, e.g. login_failed, login_success, user_registered, 2fa_enabled, passkey_registered, role_changed.', 'userspn'),
						],
						'user_id' => [
							'type' => 'integer',
							'minimum' => 0,
							'description' => __('Only return events for this user ID (0 = events with no user).', 'userspn'),
						],
						'since' => [
							'type' => 'string',
							'format' => 'date-time',
							'description' => __('Only return events at or after this ISO 8601 date-time (site time).', 'userspn'),
						],
					],
					'additionalProperties' => false,
				],
				'output_schema' => [
					'type' => 'object',
					'properties' => [
						'events' => [
							'type' => 'array',
							'items' => [
								'type' => 'object',
								'properties' => [
									'id' => ['type' => 'integer'],
									'event' => ['type' => 'string'],
									'user_id' => ['type' => 'integer'],
									'created_at' => ['type' => 'string'],
									'resolved' => ['type' => 'boolean'],
								],
								'required' => ['id', 'event', 'user_id', 'created_at', 'resolved'],
								'additionalProperties' => false,
							],
						],
						'count' => ['type' => 'integer', 'minimum' => 0],
					],
					'required' => ['events', 'count'],
					'additionalProperties' => false,
				],
			],
		];
	}

	/**
	 * `pn_ai_abilities` filter: add this plugin's definitions to the shared
	 * PN Suite registry used by discovery and OpenAPI generation.
	 */
	public function add_ability_definitions($abilities) {
		if (!is_array($abilities)) {
			$abilities = [];
		}
		foreach ($this->get_ability_definitions() as $id => $definition) {
			if (!isset($abilities[$id])) {
				$abilities[$id] = $definition;
			}
		}
		return $abilities;
	}

	/* ---------------------------------------------------------------------
	 * WordPress Abilities API registration
	 * ------------------------------------------------------------------- */

	public function register_ability_category() {
		if ($this->category_registered || !function_exists('wp_register_ability_category')) {
			return;
		}
		// Another PN plugin may already have registered the shared category.
		if (apply_filters('pn_ai_ability_category_registered', false)) {
			$this->category_registered = true;
			return;
		}
		if ((function_exists('wp_has_ability_category') && wp_has_ability_category(self::ABILITY_CATEGORY))
			|| (function_exists('wp_get_ability_category') && wp_get_ability_category(self::ABILITY_CATEGORY))) {
			$this->category_registered = true;
			add_filter('pn_ai_ability_category_registered', '__return_true');
			return;
		}
		$result = wp_register_ability_category(self::ABILITY_CATEGORY, [
			'label' => __('PN Suite', 'userspn'),
			'description' => __('Abilities provided by the PN Suite plugins (UsersPN, MailPN, PN Customers Manager, PN Tasks Manager, PN Cookies Manager, PN Learning Manager).', 'userspn'),
		]);
		if (!is_wp_error($result)) {
			$this->category_registered = true;
			add_filter('pn_ai_ability_category_registered', '__return_true');
		}
	}

	public function register_abilities() {
		if ($this->abilities_registered || !function_exists('wp_register_ability')) {
			return;
		}
		// The pn-suite category is registered only on
		// wp_abilities_api_categories_init (see register_hooks()).

		$execute_callbacks = [
			'pn/user-lookup' => [$this, 'execute_user_lookup'],
			'pn/security-events' => [$this, 'execute_security_events'],
		];

		$all_registered = true;
		foreach ($this->get_ability_definitions() as $id => $definition) {
			if ((function_exists('wp_has_ability') && wp_has_ability($id))
				|| (function_exists('wp_get_ability') && wp_get_ability($id))) {
				continue;
			}
			$result = wp_register_ability($id, [
				'label' => $definition['label'],
				'description' => $definition['description'],
				'category' => $definition['category'],
				'input_schema' => $definition['input_schema'],
				'output_schema' => $definition['output_schema'],
				'execute_callback' => $execute_callbacks[$id],
				'permission_callback' => [$this, 'permission_check'],
				'meta' => [
					'show_in_rest' => true,
					'annotations' => [
						'readonly' => true,
						'destructive' => false,
						'idempotent' => true,
					],
				],
			]);
			if (is_wp_error($result)) {
				$all_registered = false;
			}
		}
		// Only mark as registered when every ability actually
		// registered, so a WP_Error never blocks a later registration.
		$this->abilities_registered = $all_registered;
	}

	/* ---------------------------------------------------------------------
	 * Permissions + execute callbacks (shared by Abilities and REST)
	 * ------------------------------------------------------------------- */

	/**
	 * Both abilities are administrator-only. Works as an Abilities
	 * permission_callback (receives the input) and as a REST
	 * permission_callback (receives the request); the argument is ignored.
	 *
	 * @param mixed $input_or_request Ignored.
	 * @return bool
	 */
	public function permission_check($input_or_request = null) {
		return current_user_can('manage_options') && current_user_can('list_users');
	}

	/**
	 * pn/user-lookup execute callback.
	 *
	 * @param array|null $input One of user_id, email, login.
	 * @return array|WP_Error Minimal user data, or an error.
	 */
	public function execute_user_lookup($input = null) {
		if (!$this->permission_check()) {
			return new WP_Error('userspn_ai_forbidden', __('Administrator access is required.', 'userspn'), ['status' => 403]);
		}
		$input = is_array($input) ? $input : [];

		$provided = [];
		if (!empty($input['user_id'])) {
			$provided['user_id'] = absint($input['user_id']);
		}
		if (!empty($input['email'])) {
			$provided['email'] = sanitize_email($input['email']);
		}
		if (!empty($input['login'])) {
			$provided['login'] = sanitize_user($input['login']);
		}
		if (count($provided) !== 1) {
			return new WP_Error('userspn_ai_invalid_input', __('Provide exactly one of user_id, email or login.', 'userspn'), ['status' => 400]);
		}

		if (isset($provided['user_id'])) {
			$user = get_user_by('id', $provided['user_id']);
		} elseif (isset($provided['email'])) {
			$user = get_user_by('email', $provided['email']);
		} else {
			$user = get_user_by('login', $provided['login']);
		}
		if (!$user) {
			return new WP_Error('userspn_ai_user_not_found', __('User not found.', 'userspn'), ['status' => 404]);
		}

		// Two-factor state only — never the secret, backup codes or codes.
		$two_factor_enabled = class_exists('USERSPN_2FA')
			? USERSPN_2FA::user_has_2fa_enabled($user->ID)
			: get_user_meta($user->ID, 'userspn_2fa_enabled', true) === 'yes';
		$two_factor_method = null;
		if ($two_factor_enabled) {
			$method = get_user_meta($user->ID, 'userspn_2fa_method', true);
			$two_factor_method = in_array($method, ['app', 'email'], true) ? $method : null;
		}

		$registration_method = get_user_meta($user->ID, 'userspn_registration_method', true);
		$registration_method = is_string($registration_method) && $registration_method !== ''
			? sanitize_key($registration_method)
			: null;

		// Accountability: record that an admin looked an account up via the
		// AI layer. Target id only, no email/IP in the payload.
		if (class_exists('USERSPN_Security')) {
			USERSPN_Security::log_audit_event('ai_user_lookup', 'User looked up via AI integrations', [
				'target_user_id' => $user->ID,
			], get_current_user_id());
		}

		return [
			'id' => (int) $user->ID,
			'login' => $user->user_login,
			'email' => $user->user_email,
			'display_name' => $user->display_name,
			'roles' => array_values((array) $user->roles),
			'registered_at' => $this->mysql_gmt_to_iso8601($user->user_registered),
			'last_login_at' => $this->last_login_iso8601($user->ID),
			'registration_method' => $registration_method,
			'two_factor_enabled' => (bool) $two_factor_enabled,
			'two_factor_method' => $two_factor_method,
			'passkeys_count' => $this->count_user_passkeys($user->ID),
		];
	}

	/**
	 * pn/security-events execute callback.
	 *
	 * @param array|null $input Optional limit, event, user_id, since.
	 * @return array|WP_Error Recent events without PII, or an error.
	 */
	public function execute_security_events($input = null) {
		if (!$this->permission_check()) {
			return new WP_Error('userspn_ai_forbidden', __('Administrator access is required.', 'userspn'), ['status' => 403]);
		}
		$input = is_array($input) ? $input : [];

		$limit = isset($input['limit']) ? absint($input['limit']) : 20;
		$limit = max(1, min(100, $limit));

		$where = [];
		$values = [];

		if (!empty($input['event'])) {
			$where[] = 'event = %s';
			$values[] = sanitize_key($input['event']);
		}
		if (isset($input['user_id']) && $input['user_id'] !== '' && $input['user_id'] !== null) {
			$where[] = 'user_id = %d';
			$values[] = absint($input['user_id']);
		}
		if (!empty($input['since'])) {
			$since_ts = strtotime($input['since']);
			if ($since_ts === false) {
				return new WP_Error('userspn_ai_invalid_input', __('The "since" value must be a valid date-time.', 'userspn'), ['status' => 400]);
			}
			// created_at is stored in site time (current_time('mysql')),
			// so format the threshold in site time too.
			$where[] = 'created_at >= %s';
			$values[] = wp_date('Y-m-d H:i:s', $since_ts);
		}

		global $wpdb;
		$table = $wpdb->prefix . 'userspn_security_logs';
		if (!$this->table_exists($table)) {
			return ['events' => [], 'count' => 0];
		}

		// Only non-PII columns are selected: no email, ip_address,
		// user_agent or data payload ever leaves through this ability.
		$sql = "SELECT id, event, user_id, created_at, resolved FROM $table";
		if (!empty($where)) {
			$sql .= ' WHERE ' . implode(' AND ', $where);
		}
		$sql .= ' ORDER BY created_at DESC, id DESC LIMIT %d';
		$values[] = $limit;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $table uses $wpdb->prefix; WHERE fragments are hardcoded with placeholders.
		$rows = $wpdb->get_results($wpdb->prepare($sql, $values));

		$events = [];
		foreach ((array) $rows as $row) {
			$events[] = [
				'id' => (int) $row->id,
				'event' => $row->event,
				'user_id' => (int) $row->user_id,
				'created_at' => $row->created_at,
				'resolved' => (bool) $row->resolved,
			];
		}

		if (class_exists('USERSPN_Security')) {
			USERSPN_Security::log_audit_event('ai_security_events_read', 'Security events read via AI integrations', [
				'limit' => $limit,
				'event_filter' => !empty($input['event']) ? sanitize_key($input['event']) : '',
			], get_current_user_id());
		}

		return ['events' => $events, 'count' => count($events)];
	}

	/* ---------------------------------------------------------------------
	 * REST routes (pn/v1) — same execute callbacks as the abilities
	 * ------------------------------------------------------------------- */

	public function register_rest_routes() {
		register_rest_route(self::REST_NAMESPACE, '/user-lookup', [
			'methods' => 'GET',
			'callback' => [$this, 'rest_user_lookup'],
			'permission_callback' => [$this, 'permission_check'],
			'args' => [
				'user_id' => ['type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'],
				'email' => ['type' => 'string', 'format' => 'email', 'sanitize_callback' => 'sanitize_email'],
				'login' => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
			],
		]);

		register_rest_route(self::REST_NAMESPACE, '/security-events', [
			'methods' => 'GET',
			'callback' => [$this, 'rest_security_events'],
			'permission_callback' => [$this, 'permission_check'],
			'args' => [
				'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20, 'sanitize_callback' => 'absint'],
				'event' => ['type' => 'string', 'sanitize_callback' => 'sanitize_key'],
				'user_id' => ['type' => 'integer', 'minimum' => 0, 'sanitize_callback' => 'absint'],
				'since' => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
			],
		]);

		// Shared discovery: the first PN plugin to reach rest_api_init
		// registers it; the handlers below collect every plugin's
		// definitions through the pn_ai_abilities filter at request time.
		if (!apply_filters('pn_ai_discovery_registered', false)) {
			register_rest_route(self::REST_NAMESPACE, '/abilities', [
				'methods' => 'GET',
				'callback' => [$this, 'rest_abilities_index'],
				// Schemas only, no personal data: safe to discover publicly.
				'permission_callback' => '__return_true',
			]);
			register_rest_route(self::REST_NAMESPACE, '/openapi\.json', [
				'methods' => 'GET',
				'callback' => [$this, 'rest_openapi'],
				'permission_callback' => '__return_true',
			]);
			add_filter('pn_ai_discovery_registered', '__return_true');
		}
	}

	public function rest_user_lookup($request) {
		$input = [];
		foreach (['user_id', 'email', 'login'] as $key) {
			$value = $request->get_param($key);
			if ($value !== null && $value !== '') {
				$input[$key] = $value;
			}
		}
		$result = $this->execute_user_lookup($input);
		if (is_wp_error($result)) {
			return $result;
		}
		return new WP_REST_Response($result, 200);
	}

	public function rest_security_events($request) {
		$input = [];
		foreach (['limit', 'event', 'user_id', 'since'] as $key) {
			$value = $request->get_param($key);
			if ($value !== null && $value !== '') {
				$input[$key] = $value;
			}
		}
		$result = $this->execute_security_events($input);
		if (is_wp_error($result)) {
			return $result;
		}
		return new WP_REST_Response($result, 200);
	}

	/**
	 * GET /wp-json/pn/v1/abilities — index of every registered PN ability.
	 * Definitions only (id, label, description, schemas, REST route); no
	 * site or user data.
	 */
	public function rest_abilities_index($request) {
		$abilities = [];
		foreach ($this->collect_ability_definitions() as $definition) {
			$abilities[] = $this->public_ability_definition($definition);
		}
		return new WP_REST_Response([
			'abilities' => $abilities,
			'count' => count($abilities),
		], 200);
	}

	/**
	 * GET /wp-json/pn/v1/openapi.json — OpenAPI 3.0 generated from the
	 * shared pn_ai_abilities registry.
	 */
	public function rest_openapi($request) {
		$paths = [
			'/abilities' => [
				'get' => [
					'summary' => __('List PN Suite abilities', 'userspn'),
					'description' => __('Discovery index of registered PN Suite abilities (definitions and schemas only).', 'userspn'),
					'operationId' => 'pn_abilities_index',
					'responses' => ['200' => ['description' => 'OK']],
				],
			],
			'/openapi.json' => [
				'get' => [
					'summary' => __('PN Suite OpenAPI document', 'userspn'),
					'operationId' => 'pn_openapi',
					'responses' => ['200' => ['description' => 'OK']],
				],
			],
		];

		foreach ($this->collect_ability_definitions() as $definition) {
			if (empty($definition['rest_route'])) {
				continue;
			}
			$path = substr($this->normalize_ability_route($definition['rest_route']), strlen('/pn/v1'));
			$method = strtolower(isset($definition['rest_method']) ? $definition['rest_method'] : 'GET');
			$operation = [
				'summary' => isset($definition['label']) ? $definition['label'] : $definition['id'],
				'description' => isset($definition['description']) ? $definition['description'] : '',
				'operationId' => str_replace(['/', '-'], '_', $definition['id']),
				'responses' => [
					'200' => [
						'description' => 'OK',
						'content' => [
							'application/json' => [
								'schema' => isset($definition['output_schema']) ? $this->openapi_schema($definition['output_schema']) : ['type' => 'object'],
							],
						],
					],
					'401' => ['description' => 'Authentication required'],
					'403' => ['description' => 'Insufficient capability'],
				],
			];
			if (!empty($definition['requires_capability'])) {
				$operation['security'] = [['applicationPassword' => []]];
			}
			$input_schema = isset($definition['input_schema']) && is_array($definition['input_schema'])
				? $definition['input_schema']
				: [];
			if ($method === 'get') {
				$operation['parameters'] = $this->openapi_query_parameters($input_schema);
			} elseif (!empty($input_schema)) {
				$operation['requestBody'] = [
					'required' => true,
					'content' => [
						'application/json' => ['schema' => $this->openapi_schema($input_schema)],
					],
				];
			}
			$paths[$path][$method] = $operation;
		}

		return new WP_REST_Response([
			'openapi' => '3.0.3',
			'info' => [
				'title' => sprintf(
					/* translators: %s: site name. */
					__('%s — PN Suite API', 'userspn'),
					get_bloginfo('name')
				),
				'description' => __('PN Suite abilities exposed over REST. Authenticate with a WordPress Application Password (Users → Profile → Application Passwords) belonging to a user with the capability each operation requires.', 'userspn'),
				'version' => '1.0.0',
			],
			'servers' => [
				['url' => rest_url(self::REST_NAMESPACE)],
			],
			'paths' => $paths,
			'components' => [
				'securitySchemes' => [
					'applicationPassword' => [
						'type' => 'http',
						'scheme' => 'basic',
						'description' => __('WordPress Application Password for an administrator account.', 'userspn'),
					],
				],
			],
		], 200);
	}

	/* ---------------------------------------------------------------------
	 * Shared /llms.txt (claimed once across the PN Suite)
	 * ------------------------------------------------------------------- */

	/**
	 * Register the shared llms.txt endpoint, unless another PN plugin (or
	 * anything else using the shared flag) already claimed it. UsersPN only
	 * contributes its section through pn_ai_llms_txt_sections in that case.
	 */
	public function maybe_register_llms_txt() {
		if (apply_filters('pn_ai_llms_txt_registered', false)) {
			return;
		}
		add_filter('pn_ai_llms_txt_registered', '__return_true');
		add_rewrite_rule('^llms\.txt$', 'index.php?pn_llms_txt=1', 'top');
		add_filter('query_vars', [$this, 'add_llms_txt_query_var']);
		add_action('template_redirect', [$this, 'serve_llms_txt'], 1);
	}

	public function add_llms_txt_query_var($query_vars) {
		$query_vars[] = 'pn_llms_txt';
		return $query_vars;
	}

	/**
	 * This plugin's llms.txt section. Capability description only — no user
	 * data, no account information.
	 */
	public function add_llms_txt_section($sections) {
		if (!is_array($sections)) {
			$sections = [];
		}
		$sections[] = "## UsersPN — Login, Registration & 2FA\n\n"
			. "User registration and login for this site: custom forms, social login, "
			. "two-factor authentication, passkeys and session control.\n\n"
			. "- Login: " . wp_login_url() . "\n"
			. "- Register: " . wp_registration_url() . "\n\n"
			. "Administrator-only automation (authentication required, no public user data): "
			. "abilities `pn/user-lookup` and `pn/security-events`, REST routes "
			. "`GET /wp-json/pn/v1/user-lookup` and `GET /wp-json/pn/v1/security-events`.";
		return $sections;
	}

	/**
	 * Serve /llms.txt. Handles both the rewrite rule (pn_llms_txt query var,
	 * after rules are flushed) and a direct path match as fallback, so it
	 * works before the next rewrite flush. A physical llms.txt file in the
	 * web root still takes precedence at the server level.
	 */
	public function serve_llms_txt() {
		if (!get_query_var('pn_llms_txt') && !$this->is_llms_txt_request()) {
			return;
		}

		$lines = [];
		$lines[] = '# ' . get_bloginfo('name');
		$description = get_bloginfo('description');
		if ($description !== '') {
			$lines[] = '';
			$lines[] = '> ' . $description;
		}
		$lines[] = '';
		$lines[] = '## Key links';
		$lines[] = '';
		$lines[] = '- [Home](' . home_url('/') . ')';
		$lines[] = '- [Login](' . wp_login_url() . ')';
		$lines[] = '- [Register](' . wp_registration_url() . ')';
		$lines[] = '';
		$lines[] = '## PN Suite AI integrations';
		$lines[] = '';
		$lines[] = 'Machine-readable index of the automation abilities installed on this site (definitions and schemas only; abilities that touch personal data require an authenticated administrator):';
		$lines[] = '';
		$lines[] = '- Abilities index: ' . rest_url(self::REST_NAMESPACE . '/abilities');
		$lines[] = '- OpenAPI document: ' . rest_url(self::REST_NAMESPACE . '/openapi.json');
		$definitions = $this->collect_ability_definitions();
		if (!empty($definitions)) {
			$lines[] = '';
			foreach ($definitions as $definition) {
				$label = isset($definition['label']) ? $definition['label'] : $definition['id'];
				$lines[] = '- `' . $definition['id'] . '` — ' . $label;
			}
		}

		$sections = apply_filters('pn_ai_llms_txt_sections', []);
		foreach ((array) $sections as $section) {
			if (is_string($section) && trim($section) !== '') {
				$lines[] = '';
				$lines[] = trim($section);
			}
		}

		status_header(200);
		header('Content-Type: text/plain; charset=utf-8');
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text llms.txt document built from site options and plugin definitions.
		echo implode("\n", $lines) . "\n";
		exit;
	}

	private function is_llms_txt_request() {
		if (empty($_SERVER['REQUEST_URI'])) {
			return false;
		}
		$path = wp_parse_url(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), PHP_URL_PATH);
		if (!is_string($path)) {
			return false;
		}
		$request = trim($path, '/');
		$home_path = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
		if ($home_path !== '' && strpos($request, $home_path . '/') === 0) {
			$request = substr($request, strlen($home_path) + 1);
		} elseif ($home_path !== '' && $request === $home_path) {
			$request = '';
		}
		return $request === 'llms.txt';
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------- */

	/**
	 * Every PN plugin's definitions, from the shared filter. Malformed
	 * entries from other plugins are dropped rather than breaking discovery.
	 */
	private function collect_ability_definitions() {
		$definitions = apply_filters('pn_ai_abilities', []);
		$collected = [];
		foreach ((array) $definitions as $id => $definition) {
			if (!is_array($definition)) {
				continue;
			}
			if (empty($definition['id']) && is_string($id)) {
				$definition['id'] = $id;
			}
			if (empty($definition['id'])) {
				continue;
			}
			$collected[$definition['id']] = $definition;
		}
		return $collected;
	}

	/**
	 * Whitelisted, public-safe view of a definition for the discovery index.
	 */

	/** Canonical ability route: /pn/v1/... regardless of how a plugin declared it. */
	private function normalize_ability_route($route) {
	  $route = '/' . ltrim((string) $route, '/');
	  if (strpos($route, '/wp-json/') === 0) {
	    $route = substr($route, strlen('/wp-json'));
	  }
	  if ($route !== '/pn/v1' && strpos($route, '/pn/v1/') !== 0) {
	    $route = '/pn/v1' . $route;
	  }
	  return $route;
	}

	private function public_ability_definition($definition) {
		$public = [
			'id' => $definition['id'],
			'label' => isset($definition['label']) ? $definition['label'] : $definition['id'],
			'description' => isset($definition['description']) ? $definition['description'] : '',
			'category' => isset($definition['category']) ? $definition['category'] : self::ABILITY_CATEGORY,
			'plugin' => isset($definition['plugin']) ? $definition['plugin'] : '',
			'readonly' => !empty($definition['readonly']),
			'requires_capability' => isset($definition['requires_capability']) ? $definition['requires_capability'] : null,
			'input_schema' => isset($definition['input_schema']) ? $definition['input_schema'] : ['type' => 'object'],
			'output_schema' => isset($definition['output_schema']) ? $definition['output_schema'] : ['type' => 'object'],
		];
		if (!empty($definition['rest_route'])) {
			$public['rest'] = [
				'method' => isset($definition['rest_method']) ? strtoupper($definition['rest_method']) : 'GET',
				'route' => $this->normalize_ability_route($definition['rest_route']),
				'url' => rest_url(ltrim($this->normalize_ability_route($definition['rest_route']), '/')),
			];
		}
		return $public;
	}

	/**
	 * Convert a JSON Schema (as used by the Abilities API) to the OpenAPI
	 * 3.0 dialect: ["string", "null"] types become type + nullable, and
	 * null is dropped from enums.
	 */
	private function openapi_schema($schema) {
		if (!is_array($schema)) {
			return $schema;
		}
		if (isset($schema['type']) && is_array($schema['type']) && !isset($schema['properties'])) {
			// A list of type names, not a nested schema map.
			$types = array_values(array_diff(array_filter($schema['type'], 'is_string'), ['null']));
			if (count($types) !== count($schema['type'])) {
				$schema['nullable'] = true;
			}
			$schema['type'] = !empty($types) ? $types[0] : 'string';
		}
		if (isset($schema['enum']) && is_array($schema['enum']) && in_array(null, $schema['enum'], true)) {
			$schema['enum'] = array_values(array_filter($schema['enum'], function ($value) {
				return $value !== null;
			}));
			$schema['nullable'] = true;
		}
		foreach ($schema as $key => $value) {
			if (is_array($value)) {
				$schema[$key] = $this->openapi_schema($value);
			}
		}
		return $schema;
	}

	private function openapi_query_parameters($input_schema) {
		$parameters = [];
		if (empty($input_schema['properties']) || !is_array($input_schema['properties'])) {
			return $parameters;
		}
		$required = isset($input_schema['required']) && is_array($input_schema['required'])
			? $input_schema['required']
			: [];
		foreach ($input_schema['properties'] as $name => $schema) {
			$parameter = [
				'name' => $name,
				'in' => 'query',
				'required' => in_array($name, $required, true),
				'schema' => is_array($schema) ? $this->openapi_schema($schema) : ['type' => 'string'],
			];
			if (is_array($schema) && !empty($schema['description'])) {
				$parameter['description'] = $schema['description'];
			}
			$parameters[] = $parameter;
		}
		return $parameters;
	}

	/**
	 * Count only — credential IDs and public keys are never selected.
	 */
	private function count_user_passkeys($user_id) {
		global $wpdb;
		$table = $wpdb->prefix . 'userspn_passkeys';
		if (!$this->table_exists($table)) {
			return 0;
		}
		$count = $wpdb->get_var($wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table uses $wpdb->prefix.
			"SELECT COUNT(*) FROM $table WHERE user_id = %d",
			$user_id
		));
		return (int) $count;
	}

	private function table_exists($table) {
		global $wpdb;
		$found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
		return $found === $table;
	}

	/**
	 * userspn_user_last_login is stored as current_time('timestamp')
	 * (site-timezone shifted); convert back to a UTC ISO 8601 string.
	 */
	private function last_login_iso8601($user_id) {
		$last_login = get_user_meta($user_id, 'userspn_user_last_login', true);
		if (!is_numeric($last_login) || (int) $last_login <= 0) {
			return null;
		}
		$utc_timestamp = (int) $last_login - (int) (get_option('gmt_offset', 0) * HOUR_IN_SECONDS);
		return gmdate('c', $utc_timestamp);
	}

	/**
	 * user_registered is a MySQL datetime in GMT.
	 */
	private function mysql_gmt_to_iso8601($mysql_datetime) {
		$timestamp = strtotime($mysql_datetime . ' UTC');
		if ($timestamp === false) {
			return $mysql_datetime;
		}
		return gmdate('c', $timestamp);
	}
}
