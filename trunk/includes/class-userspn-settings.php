<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Plugin menus manager.
 *
 * This class defines plugin menus, both in dashboard or in front-end.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_Settings
{
  /**
   * Enqueue the lazy settings-sections script (settings page only).
   *
   * userspn-lazy-settings-sections-20261222: the script fetches each
   * deferred Forms section the first time it is opened and, before any
   * save, loads every section that has not been opened yet so the
   * settings request always carries the complete form. The nonce is
   * the private dispatcher's own ('userspn-nonce'), the same one the
   * deferred fields editor already posts with.
   */
  public function userspn_enqueue_settings_lazy() {
    wp_enqueue_script('userspn-settings-lazy', USERSPN_URL . 'assets/js/userspn-settings-lazy.js', ['jquery'], USERSPN_VERSION, true);
    wp_localize_script('userspn-settings-lazy', 'userspnSettingsLazy', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('userspn-nonce'),
      'mode' => 'dispatcher',
      'prefix' => 'userspn',
      'slug' => 'userspn',
      'saveSelector' => '#userspn-settings-save',
      'errorMessage' => __('An error has occurred. Please try again in a few minutes.', 'userspn'),
    ]);
  }

  public function get_options()
  {
    global $wp_roles;
    $userspn_roles = [];
    foreach ($wp_roles->roles as $role_key => $role_value) {
      if ($role_key != 'administrator') {
        $userspn_roles[$role_key] = $role_value['name'];
      }
    }

    $userspn_options = [];

    $userspn_options['userspn_preview_profile'] = [
      'id' => 'userspn_preview_profile',
      'input' => 'html',
      'html_content' => '<a href="#" class="userspn-btn userspn-btn-mini userspn-btn-transparent userspn-preview-profile-btn">' . esc_html(__('Preview profile', 'userspn')) . '</a>',
      'label' => __('Preview profile popup', 'userspn'),
      'description' => __('Opens your site in a new tab showing the profile popup as it appears to your visitors. Please save your settings before previewing.', 'userspn'),
    ];
    
    $userspn_options['userspn_section_user_popup_start'] = [
      'section' => 'start',
      'label' => __('Profile popup', 'userspn'),
    ];
    
    $userspn_options['userspn_disabled'] = [
      'id' => 'userspn_disabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Disable Profile popup', 'userspn'),
      'description' => __('You can disable the popup access temporarily by checking on this checkbox.', 'userspn'),
    ];
    $userspn_options['userspn_bubble_position_type'] = [
      'id' => 'userspn_bubble_position_type',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'value' => get_option('userspn_bubble_position_type', 'default'),
      'parent' => 'this',
      'label' => __('Profile bubble position', 'userspn'),
      'description' => __('Choose where to display the profile bubble.', 'userspn'),
      'options' => [
        'default' => __('Default (right side)', 'userspn'),
        'menu' => __('In menu', 'userspn'),
        'custom' => __('Custom position', 'userspn'),
      ],
    ];
    $userspn_options['userspn_menu_profile_icon_location'] = [
      'id' => 'userspn_menu_profile_icon_location',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'options' => $this->get_available_menus(),
      'parent' => 'userspn_bubble_position_type',
      'parent_option' => 'menu',
      'label' => __('Select menu location', 'userspn'),
      'description' => __('Choose the navigation menu where you want to add the profile icon.', 'userspn'),
    ];
    $userspn_options['userspn_hide_woocommerce_account_icon'] = [
      'id' => 'userspn_hide_woocommerce_account_icon',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_bubble_position_type',
      'parent_option' => 'menu',
      'label' => __('Hide WooCommerce account icon', 'userspn'),
      'description' => __('When the profile icon is shown in the navigation menu, hide the WooCommerce My Account icon/link in the header so only the Users Manager profile icon is visible.', 'userspn'),
    ];
    $userspn_options['userspn_bubble_position_x'] = [
      'id' => 'userspn_bubble_position_x',
      'class' => 'userspn-input',
      'input' => 'input',
      'type' => 'hidden',
      'value' => get_option('userspn_bubble_position_x', ''),
      'parent' => 'userspn_bubble_position_type',
      'parent_option' => 'custom',
    ];
    $userspn_options['userspn_bubble_position_y'] = [
      'id' => 'userspn_bubble_position_y',
      'class' => 'userspn-input',
      'input' => 'input',
      'type' => 'hidden',
      'value' => get_option('userspn_bubble_position_y', ''),
      'parent' => 'userspn_bubble_position_type',
      'parent_option' => 'custom',
    ];
    $userspn_options['userspn_bubble_custom_position'] = [
      'id' => 'userspn_bubble_custom_position',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_bubble_position_type',
      'parent_option' => 'custom',
      'label' => __('Set custom position', 'userspn'),
      'description' => __('Check to open the position editor. Drag the bubble to the desired location and confirm.', 'userspn'),
    ];
    $userspn_options['userspn_extended_registration'] = [
      'id' => 'userspn_extended_registration',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Extended registration', 'userspn'),
      'description' => __('If enabled, users must provide password and optional name/extra fields during registration. If disabled, only email is required and the user receives a password reset link by email.', 'userspn'),
    ];
    $userspn_options['userspn_user_name'] = [
      'id' => 'userspn_user_name',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this userspn_extended_registration',
      'parent_option' => 'on',
      'label' => __('Name and surname in profile', 'userspn'),
      'description' => __('If you check this option, the system will ask for the name and surname of the contact based on the WordPress custom database structure.', 'userspn'),
    ];
    $userspn_options['userspn_user_name_compulsory'] = [
      'id' => 'userspn_user_name_compulsory',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_user_name',
      'parent_option' => 'on',
      'label' => __('Name compulsory', 'userspn'),
    ];
    $userspn_options['userspn_user_surname_compulsory'] = [
      'id' => 'userspn_user_surname_compulsory',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_user_name',
      'parent_option' => 'on',
      'label' => __('Surname compulsory', 'userspn'),
    ];
    // The extra field editor as a conditional subsection since
    // 1.1.132, at Felix's request: it gets its own collapsible
    // subsection inside "Profile popup" and the whole subsection only
    // shows while "Extended registration" is on. This deliberately
    // reverses 1.1.115, which kept the editor always visible because
    // the fields are also asked in the profile popup; only the
    // editor's visibility in these settings changes, the fields keep
    // working in the profile popup, the registration form and the
    // admin user editor exactly as before. The conditioning uses this
    // page's own parent/parent_option mechanism: the section renderer
    // prints the keys as data attributes on the section wrapper and
    // userspn_form_update() shows and hides the subsection live with
    // the toggle, like any other conditioned field. The label and
    // description move to the subsection header (the section renderer
    // prints the description as its info block), so the editor itself
    // renders at full width inside the subsection.
    $userspn_options['userspn_section_user_register_fields_start'] = [
      'id' => 'userspn_section_user_register_fields_start',
      'section' => 'start',
      'parent' => 'userspn_extended_registration',
      'parent_option' => 'on',
      'label' => __('Extra fields in the user profile', 'userspn'),
      'description' => __('You can include the fields that will be asked in the profile popup. The base login or registration will include email and password. The fields that you add here will be included below the two base email and password fields.', 'userspn'),
    ];
    // userspn-deferred-field-editor-20261222: since 1.1.134 the
    // settings page renders only the deferred placeholder of the
    // editor (see USERSPN_Functions_User::userspn_user_register_fields_deferred()):
    // the full editor is ~290 KB of HTML generated eagerly at page
    // build, which stalled the settings load on mobile when opening
    // this subsection. The editor itself is fetched by AJAX the
    // first time the subsection is expanded; its own shortcode and
    // every other surface keep working unchanged.
    $userspn_options['userspn_user_register_fields'] = [
      'id' => 'userspn_user_register_fields',
      'input' => 'html',
      'html_content' => '[userspn-user-register-fields-deferred]',
    ];
    $userspn_options['userspn_section_user_register_fields_end'] = [
      'section' => 'end',
    ];
    $userspn_options['userspn_profile_completion'] = [
      'id' => 'userspn_profile_completion',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Show profile completion block', 'userspn'),
      'description' => __('If enabled, a profile completion block will be shown in the profile popup.', 'userspn'),
    ];
    $userspn_options['userspn_profile_completion_fields'] = [
      'id' => 'userspn_profile_completion_fields',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'html_multi',
      'parent' => 'userspn_profile_completion',
      'parent_option' => 'on',
      'label' => __('Profile completion field', 'userspn'),
      'description' => __('Select the page and meta key to track for profile completion.', 'userspn'),
      'html_multi_fields' => [
        $userspn_profile_completion_field_page_id = [
          'id' => 'userspn_profile_completion_field_page_id',
          'class' => 'userspn-input userspn-width-100-percent',
          'input' => 'input',
          'type' => 'number',
          'multiple' => true,
          'label' => __('Page ID', 'userspn'),
          'placeholder' => __('Enter page ID', 'userspn'),
        ],
        $userspn_profile_completion_field_meta_key = [
          'id' => 'userspn_profile_completion_field_meta_key',
          'class' => 'userspn-input userspn-width-100-percent',
          'input' => 'input',
          'type' => 'text',
          'multiple' => true,
          'label' => __('Meta key', 'userspn'),
          'placeholder' => __('Enter meta key', 'userspn'),
        ]
      ]
    ];
    $userspn_options['userspn_user_register'] = [
      'id' => 'userspn_user_register',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Front-end users registration', 'userspn'),
      'description' => __('This option allows users to create their account from the front-end profile popup.', 'userspn'),
    ];

    $userspn_options['userspn_profile_redirect_page'] = [
      'id' => 'userspn_profile_redirect_page',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Redirect profile icon to a page', 'userspn'),
      'description' => __('When enabled, clicking the profile icon will redirect non-logged-in users to a page instead of opening the popup. Create a page with the shortcodes [userspn-login] and [userspn-user-register-form] for the login and registration forms.', 'userspn'),
    ];

    // userspn-html-multi-selector-fix-20261220: page selector options
    $redirect_post_types = get_post_types(['public' => true], 'objects');
    unset($redirect_post_types['attachment']);
    $redirect_post_type_options = [];
    foreach ($redirect_post_types as $pt) {
      $redirect_post_type_options[$pt->name] = $pt->labels->singular_name;
    }

    $userspn_options['userspn_profile_redirect_post_type'] = [
      'id' => 'userspn_profile_redirect_post_type',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'options' => $redirect_post_type_options,
      'parent' => 'userspn_profile_redirect_page',
      'parent_option' => 'on',
      'label' => __('Content type', 'userspn'),
      'description' => __('Select the content type for the redirect page.', 'userspn'),
    ];

    $redirect_selected_post_type = get_option('userspn_profile_redirect_post_type', 'page');
    if (!is_string($redirect_selected_post_type) || !isset($redirect_post_type_options[$redirect_selected_post_type])) {
      $redirect_selected_post_type = 'page';
    }
    $redirect_pages = get_posts([
      'post_type' => $redirect_selected_post_type,
      'posts_per_page' => -1,
      'post_status' => ['publish', 'draft', 'pending', 'private'],
      'orderby' => 'title',
      'order' => 'ASC',
      'suppress_filters' => false,
    ]);
    $redirect_page_options = ['' => __('Select page', 'userspn')];
    foreach ($redirect_pages as $rp) {
      /* translators: %d: post ID. */
      $rp_title = $rp->post_title !== '' ? html_entity_decode($rp->post_title, ENT_QUOTES, 'UTF-8') : sprintf(__('(no title) #%d', 'userspn'), $rp->ID);
      if ($rp->post_status !== 'publish') {
        $rp_title .= ' (' . $rp->post_status . ')';
      }
      $redirect_page_options[$rp->ID] = $rp_title;
    }

    $userspn_options['userspn_profile_redirect_page_id'] = [
      'id' => 'userspn_profile_redirect_page_id',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'options' => $redirect_page_options,
      'parent' => 'userspn_profile_redirect_page',
      'parent_option' => 'on',
      'label' => __('Select page', 'userspn'),
      'description' => __('Select the page where non-logged-in users will be redirected.', 'userspn'),
    ];

    $userspn_options['userspn_tabs_section_start'] = [
      'id' => 'userspn_tabs_section_start',
      'input' => 'section',
      'section' => 'start',
      'label' => __('Tabs', 'userspn'),
      'description' => __('Manage tabs for the profile popup.', 'userspn'),
    ];

    $userspn_options['userspn_user_image'] = [
      'id' => 'userspn_user_image',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Custom Profile Picture - PFP', 'userspn'),
      'description' => __('This options allow contacts to include a custom Profile Pictures in their profiles.', 'userspn'),
    ];
    $userspn_options['userspn_image_custom'] = [
      'id' => 'userspn_image_custom',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Random images in avatar block', 'userspn'),
      'description' => __('This option allow you to include custom images to be shown randomly in the avatar image block.', 'userspn'),
    ];
    $userspn_options['userspn_image_custom_ids'] = [
      'id' => 'userspn_image_custom_ids',
      'class' => 'userspn-input userspn-width-100-percent userspn-pl-20',
      'input' => 'image',
      'multiple' => 'true',
      'parent' => 'userspn_image_custom',
      'parent_option' => 'on',
      'label' => __('Select avatar block images', 'userspn'),
      'placeholder' => __('Select avatar block images', 'userspn'),
      'description' => __('This option allow you to include custom images to be shown randomly in the avatar image block.', 'userspn'),
    ];
    $userspn_options['userspn_user_notifications'] = [
      'id' => 'userspn_user_notifications',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Contact notifications', 'userspn'),
      'description' => __('This option shows a notifications tab in the profile popup that allows users to manage their notifications.', 'userspn'),
    ];
    $userspn_options['userspn_user_files'] = [
      'id' => 'userspn_user_files',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Users files', 'userspn'),
      'description' => __('This option allows users to upload and manage their files to the system.', 'userspn') . ' ' . __('Current file max size allowed:', 'userspn') . ' ' . self::userspn_bytes_format(wp_max_upload_size()) . '.',
    ];
    $userspn_options['userspn_user_files_roles'] = [
      'id' => 'userspn_user_files_roles',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'options' => $userspn_roles,
      'multiple' => 'true',
      'parent' => 'userspn_user_files',
      'parent_option' => 'on',
      'label' => __('Roles allowed to upload files', 'userspn'),
      'placeholder' => __('Roles allowed to upload files', 'userspn'),
      'description' => __('This option allow only specific roles to have the option to upload files to the system. If this option is empty and "User files" field is on, all the roles will be able to upload files to the system. Administrators will be allways allowed.', 'userspn'),
    ];
    if (class_exists('WooCommerce')) {
      $userspn_options['userspn_woocommerce_tab'] = [
        'id' => 'userspn_woocommerce_tab',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('WooCommerce purchases tab', 'userspn'),
        'description' => __('This option shows a purchases tab in the profile popup that allows users to manage their WooCommerce orders, downloads and account details.', 'userspn'),
      ];
      $userspn_options['userspn_wc_orders'] = [
        'id' => 'userspn_wc_orders',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'userspn_woocommerce_tab',
        'parent_option' => 'on',
        'disabled' => 'true',
        'checked' => true,
        'label' => __('Orders', 'userspn'),
      ];
      $userspn_options['userspn_wc_downloads'] = [
        'id' => 'userspn_wc_downloads',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'userspn_woocommerce_tab',
        'parent_option' => 'on',
        'label' => __('Downloads', 'userspn'),
      ];
      $userspn_options['userspn_wc_edit_address'] = [
        'id' => 'userspn_wc_edit_address',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'userspn_woocommerce_tab',
        'parent_option' => 'on',
        'label' => __('Addresses', 'userspn'),
      ];
      $userspn_options['userspn_wc_payment_methods'] = [
        'id' => 'userspn_wc_payment_methods',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'userspn_woocommerce_tab',
        'parent_option' => 'on',
        'label' => __('Payment methods', 'userspn'),
      ];
      $userspn_options['userspn_wc_edit_account'] = [
        'id' => 'userspn_wc_edit_account',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'userspn_woocommerce_tab',
        'parent_option' => 'on',
        'label' => __('Account details', 'userspn'),
      ];
    }
    $userspn_options['userspn_user_advanced'] = [
      'id' => 'userspn_user_advanced',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Advanced options in profile', 'userspn'),
      'description' => __('This option allows users to do user from the advanced option in the profile popup.', 'userspn'),
    ];
    $userspn_options['userspn_user_change_password'] = [
      'id' => 'userspn_user_change_password',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'parent' => 'this userspn_user_advanced',
      'parent_option' => 'on',
      'type' => 'checkbox',
      'label' => __('Change password access', 'userspn'),
      'description' => __('This option allows users to access to the password change integrated function.', 'userspn'),
    ];
    $userspn_options['userspn_user_change_password_wp_defaults'] = [
      'id' => 'userspn_user_change_password_wp_defaults',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'parent' => 'userspn_user_change_password',
      'parent_option' => 'on',
      'type' => 'checkbox',
      'label' => __('Use WordPress password recovery system', 'userspn'),
      'description' => __('This option force system to use the password recovery WordPress tool by default. It will generate an unique nonce and will send it to the user to change password safely.', 'userspn'),
    ];
    $userspn_options['userspn_user_remove'] = [
      'id' => 'userspn_user_remove',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_user_advanced',
      'parent_option' => 'on',
      'label' => __('Front-end users removal', 'userspn'),
      'description' => __('This option allows users to remove their account from the advanced option in the profile popup.', 'userspn'),
    ];
    $userspn_options['userspn_tabs_section_end'] = [
      'id' => 'userspn_tabs_section_end',
      'input' => 'section',
      'section' => 'end',
    ];

    // Social Login subsection
    $userspn_options['userspn_subsection_social_login'] = [
      'id' => 'userspn_subsection_social_login',
      'input' => 'section',
      'section' => 'start',
      'label' => __('Social Login', 'userspn'),
      'description' => __('Allow users to register and login using their social accounts.', 'userspn'),
    ];

    // Google Login
    $userspn_options['userspn_google_login_enabled'] = [
      'id' => 'userspn_google_login_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable Google Login', 'userspn'),
      'description' => __('Allow users to register and login using their Google account.', 'userspn'),
    ];
    $userspn_options['userspn_google_client_id'] = [
      'id' => 'userspn_google_client_id',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_google_login_enabled',
      'parent_option' => 'on',
      'label' => __('Google Client ID', 'userspn'),
      'placeholder' => __('Enter your Google Client ID', 'userspn'),
      'description' => __('Get your credentials from the <a href="https://console.cloud.google.com/apis/credentials" target="_blank">Google Cloud Console</a>.', 'userspn'),
    ];
    $userspn_options['userspn_google_client_secret'] = [
      'id' => 'userspn_google_client_secret',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'parent' => 'userspn_google_login_enabled',
      'parent_option' => 'on',
      'label' => __('Google Client Secret', 'userspn'),
      'placeholder' => __('Enter your Google Client Secret', 'userspn'),
      'description' => __('This is your application secret key from Google Cloud Console.', 'userspn'),
    ];
    $userspn_options['userspn_google_custom_class'] = [
      'id' => 'userspn_google_custom_class',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_google_login_enabled',
      'parent_option' => 'on',
      'label' => __('Google Login CSS Class', 'userspn'),
      'placeholder' => 'userspn-trigger-google-login',
      'description' => __('Add this CSS class to any button or clickable element on your page to trigger Google login when clicked.', 'userspn'),
    ];
    $userspn_options['userspn_google_redirect_uri_info'] = [
      'id' => 'userspn_google_redirect_uri_info',
      'input' => 'html',
      'parent' => 'userspn_google_login_enabled',
      'parent_option' => 'on',
      'html_content' => '<div style="background: #f0f6fc; padding: 15px; border-left: 4px solid #0073aa; margin: 10px 0;"><strong>' . esc_html__('Authorized Redirect URIs (add BOTH):', 'userspn') . '</strong><br><br><strong style="font-size: 11px; color: #2271b1;">Primary:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(rest_url('userspn/v1/google-callback')) . '</code><br><br><strong style="font-size: 11px; color: #666;">Fallback:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(admin_url('admin-ajax.php?action=userspn_google_callback')) . '</code><br><br><small style="color: #d63638;">' . esc_html__('⚠️ Add BOTH URLs to Google Cloud Console. The system will try the primary URL first and use the fallback if needed.', 'userspn') . '</small></div>',
      'label' => __('Setup Instructions', 'userspn'),
      'description' => __('Copy both Redirect URIs above and add them to your Google Cloud Console in the "Authorized redirect URIs" section. This ensures compatibility with different server configurations.', 'userspn'),
    ];

    // Meta Login
    $userspn_options['userspn_facebook_login_enabled'] = [
      'id' => 'userspn_facebook_login_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable Meta Login', 'userspn'),
      'description' => __('Allow users to register and login using their Meta account.', 'userspn'),
    ];
    $userspn_options['userspn_facebook_app_id'] = [
      'id' => 'userspn_facebook_app_id',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_facebook_login_enabled',
      'parent_option' => 'on',
      'label' => __('Meta App ID', 'userspn'),
      'placeholder' => __('Enter your Meta App ID', 'userspn'),
      'description' => __('Get your credentials from <a href="https://developers.facebook.com/apps" target="_blank">Meta for Developers</a>.', 'userspn'),
    ];
    $userspn_options['userspn_facebook_app_secret'] = [
      'id' => 'userspn_facebook_app_secret',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'parent' => 'userspn_facebook_login_enabled',
      'parent_option' => 'on',
      'label' => __('Meta App Secret', 'userspn'),
      'placeholder' => __('Enter your Meta App Secret', 'userspn'),
      'description' => __('This is your application secret key from Meta for Developers.', 'userspn'),
    ];
    $userspn_options['userspn_facebook_custom_class'] = [
      'id' => 'userspn_facebook_custom_class',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_facebook_login_enabled',
      'parent_option' => 'on',
      'label' => __('Meta Login CSS Class', 'userspn'),
      'placeholder' => 'userspn-trigger-meta-login',
      'description' => __('Add this CSS class to any button or clickable element on your page to trigger Meta login when clicked.', 'userspn'),
    ];
    $userspn_options['userspn_facebook_redirect_uri_info'] = [
      'id' => 'userspn_facebook_redirect_uri_info',
      'input' => 'html',
      'parent' => 'userspn_facebook_login_enabled',
      'parent_option' => 'on',
      'html_content' => '<div style="background: #f0f6fc; padding: 15px; border-left: 4px solid #1877f2; margin: 10px 0;"><strong>' . esc_html__('Valid OAuth Redirect URIs (add BOTH):', 'userspn') . '</strong><br><br><strong style="font-size: 11px; color: #1877f2;">Primary:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(rest_url('userspn/v1/facebook-callback')) . '</code><br><br><strong style="font-size: 11px; color: #666;">Fallback:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(admin_url('admin-ajax.php?action=userspn_facebook_callback')) . '</code><br><br><small style="color: #d63638;">' . esc_html__('⚠️ Add BOTH URLs to Meta App Dashboard → Products → Facebook Login → Settings. The system will try the primary URL first and use the fallback if needed.', 'userspn') . '</small></div>',
      'label' => __('Setup Instructions', 'userspn'),
      'description' => __('Copy both Redirect URIs above and add them to your Meta App in the "Valid OAuth Redirect URIs" field. This ensures compatibility with different server configurations.', 'userspn'),
    ];

    // X Login
    $userspn_options['userspn_x_login_enabled'] = [
      'id' => 'userspn_x_login_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable X Login', 'userspn'),
      'description' => __('Allow users to register and login using their X account.', 'userspn'),
    ];
    $userspn_options['userspn_x_client_id'] = [
      'id' => 'userspn_x_client_id',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_x_login_enabled',
      'parent_option' => 'on',
      'label' => __('X Client ID', 'userspn'),
      'placeholder' => __('Enter your X Client ID', 'userspn'),
      'description' => __('Get your credentials from the <a href="https://developer.x.com/en/portal/dashboard" target="_blank">X Developer Portal</a>.', 'userspn'),
    ];
    $userspn_options['userspn_x_client_secret'] = [
      'id' => 'userspn_x_client_secret',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'parent' => 'userspn_x_login_enabled',
      'parent_option' => 'on',
      'label' => __('X Client Secret', 'userspn'),
      'placeholder' => __('Enter your X Client Secret', 'userspn'),
      'description' => __('This is your application secret from the X Developer Portal.', 'userspn'),
    ];
    $userspn_options['userspn_x_custom_class'] = [
      'id' => 'userspn_x_custom_class',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_x_login_enabled',
      'parent_option' => 'on',
      'label' => __('X Login CSS Class', 'userspn'),
      'placeholder' => 'userspn-trigger-x-login',
      'description' => __('Add this CSS class to any button or clickable element on your page to trigger X login when clicked.', 'userspn'),
    ];
    $userspn_options['userspn_x_redirect_uri_info'] = [
      'id' => 'userspn_x_redirect_uri_info',
      'input' => 'html',
      'parent' => 'userspn_x_login_enabled',
      'parent_option' => 'on',
      'html_content' => '<div style="background: #f0f6fc; padding: 15px; border-left: 4px solid #000; margin: 10px 0;"><strong>' . esc_html__('Callback URLs (add BOTH):', 'userspn') . '</strong><br><br><strong style="font-size: 11px; color: #000;">Primary:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(rest_url('userspn/v1/x-callback')) . '</code><br><br><strong style="font-size: 11px; color: #666;">Fallback:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(admin_url('admin-ajax.php?action=userspn_x_callback')) . '</code><br><br><small style="color: #d63638;">' . esc_html__('⚠️ Add BOTH URLs to your X App in the Developer Portal. The system will try the primary URL first and use the fallback if needed.', 'userspn') . '</small></div>',
      'label' => __('Setup Instructions', 'userspn'),
      'description' => __('Copy both Callback URLs above and add them to your X App configuration in the Developer Portal. This ensures compatibility with different server configurations.', 'userspn'),
    ];

    // GitHub Login
    $userspn_options['userspn_github_login_enabled'] = [
      'id' => 'userspn_github_login_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable GitHub Login', 'userspn'),
      'description' => __('Allow users to register and login using their GitHub account.', 'userspn'),
    ];
    $userspn_options['userspn_github_client_id'] = [
      'id' => 'userspn_github_client_id',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_github_login_enabled',
      'parent_option' => 'on',
      'label' => __('GitHub Client ID', 'userspn'),
      'placeholder' => __('Enter your GitHub Client ID', 'userspn'),
      'description' => __('Get your credentials from <a href="https://github.com/settings/developers" target="_blank">GitHub Developer Settings</a>.', 'userspn'),
    ];
    $userspn_options['userspn_github_client_secret'] = [
      'id' => 'userspn_github_client_secret',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'parent' => 'userspn_github_login_enabled',
      'parent_option' => 'on',
      'label' => __('GitHub Client Secret', 'userspn'),
      'placeholder' => __('Enter your GitHub Client Secret', 'userspn'),
      'description' => __('This is your application secret from GitHub Developer Settings.', 'userspn'),
    ];
    $userspn_options['userspn_github_custom_class'] = [
      'id' => 'userspn_github_custom_class',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_github_login_enabled',
      'parent_option' => 'on',
      'label' => __('GitHub Login CSS Class', 'userspn'),
      'placeholder' => 'userspn-trigger-github-login',
      'description' => __('Add this CSS class to any button or clickable element on your page to trigger GitHub login when clicked.', 'userspn'),
    ];
    $userspn_options['userspn_github_redirect_uri_info'] = [
      'id' => 'userspn_github_redirect_uri_info',
      'input' => 'html',
      'parent' => 'userspn_github_login_enabled',
      'parent_option' => 'on',
      'html_content' => '<div style="background: #f0f6fc; padding: 15px; border-left: 4px solid #24292e; margin: 10px 0;"><strong>' . esc_html__('Authorization Callback URLs (add BOTH):', 'userspn') . '</strong><br><br><strong style="font-size: 11px; color: #24292e;">Primary:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(rest_url('userspn/v1/github-callback')) . '</code><br><br><strong style="font-size: 11px; color: #666;">Fallback:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(admin_url('admin-ajax.php?action=userspn_github_callback')) . '</code><br><br><small style="color: #d63638;">' . esc_html__('⚠️ Add BOTH URLs when creating your GitHub OAuth App. The system will try the primary URL first and use the fallback if needed.', 'userspn') . '</small></div>',
      'label' => __('Setup Instructions', 'userspn'),
      'description' => __('Copy both Callback URLs above and add them to your GitHub OAuth App configuration. This ensures compatibility with different server configurations.', 'userspn'),
    ];

    // Apple Sign In
    $userspn_options['userspn_apple_login_enabled'] = [
      'id' => 'userspn_apple_login_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable Apple Sign In', 'userspn'),
      'description' => __('Allow users to register and login using their Apple ID.', 'userspn'),
    ];
    $userspn_options['userspn_apple_service_id'] = [
      'id' => 'userspn_apple_service_id',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_apple_login_enabled',
      'parent_option' => 'on',
      'label' => __('Apple Service ID', 'userspn'),
      'placeholder' => __('Enter your Apple Service ID (Client ID)', 'userspn'),
      'description' => __('Get your credentials from <a href="https://developer.apple.com/account/resources/identifiers/list/serviceId" target="_blank">Apple Developer</a>.', 'userspn'),
    ];
    $userspn_options['userspn_apple_team_id'] = [
      'id' => 'userspn_apple_team_id',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_apple_login_enabled',
      'parent_option' => 'on',
      'label' => __('Apple Team ID', 'userspn'),
      'placeholder' => __('Enter your Apple Team ID', 'userspn'),
      'description' => __('Find this in your Apple Developer account.', 'userspn'),
    ];
    $userspn_options['userspn_apple_key_id'] = [
      'id' => 'userspn_apple_key_id',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_apple_login_enabled',
      'parent_option' => 'on',
      'label' => __('Apple Key ID', 'userspn'),
      'placeholder' => __('Enter your Apple Key ID', 'userspn'),
      'description' => __('The ID of your Sign In with Apple private key.', 'userspn'),
    ];
    $userspn_options['userspn_apple_private_key'] = [
      'id' => 'userspn_apple_private_key',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'textarea',
      'parent' => 'userspn_apple_login_enabled',
      'parent_option' => 'on',
      'label' => __('Apple Private Key', 'userspn'),
      'placeholder' => __('Paste the content of your .p8 private key file', 'userspn'),
      'description' => __('The private key from your Sign In with Apple key (.p8 file). Keep this secure!', 'userspn'),
    ];
    $userspn_options['userspn_apple_custom_class'] = [
      'id' => 'userspn_apple_custom_class',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_apple_login_enabled',
      'parent_option' => 'on',
      'label' => __('Apple Login CSS Class', 'userspn'),
      'placeholder' => 'userspn-trigger-apple-login',
      'description' => __('Add this CSS class to any button or clickable element on your page to trigger Apple login when clicked.', 'userspn'),
    ];
    $userspn_options['userspn_apple_redirect_uri_info'] = [
      'id' => 'userspn_apple_redirect_uri_info',
      'input' => 'html',
      'parent' => 'userspn_apple_login_enabled',
      'parent_option' => 'on',
      'html_content' => '<div style="background: #f0f6fc; padding: 15px; border-left: 4px solid #000; margin: 10px 0;"><strong>' . esc_html__('Return URLs (add BOTH):', 'userspn') . '</strong><br><br><strong style="font-size: 11px; color: #000;">Primary:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(rest_url('userspn/v1/apple-callback')) . '</code><br><br><strong style="font-size: 11px; color: #666;">Fallback:</strong><br><code style="background: #fff; padding: 5px 10px; display: inline-block; margin: 5px 0; word-break: break-all;">' . esc_url(admin_url('admin-ajax.php?action=userspn_apple_callback')) . '</code><br><br><small style="color: #d63638;">' . esc_html__('⚠️ Add BOTH URLs when configuring your Apple Service ID. The system will try the primary URL first and use the fallback if needed.', 'userspn') . '</small></div>',
      'label' => __('Setup Instructions', 'userspn'),
      'description' => __('Copy both Return URLs above and add them to your Apple Service ID configuration. This ensures compatibility with different server configurations.', 'userspn'),
    ];

    $userspn_options['userspn_subsection_social_login_end'] = [
      'id' => 'userspn_subsection_social_login_end',
      'input' => 'section',
      'section' => 'end',
    ];

    $userspn_options['userspn_section_user_popup_end'] = [
      'section' => 'end',
    ];

    $userspn_options['userspn_section_dashboard_start'] = [
      'section' => 'start',
      'label' => __('Dashboard', 'userspn'),
    ];
    $userspn_options['userspn_admin_page'] = [
      'id' => 'userspn_admin_page',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Dashboard main login page', 'userspn'),
      'description' => __('This option will modify the dashboard main login page aspect.', 'userspn') . ' (<a target="_blank" href="' . home_url('wp-login.php') . '">' . home_url('wp-login.php') . '</a>)',
    ];
    $userspn_options['userspn_admin_page_logo'] = [
      'id' => 'userspn_admin_page_logo',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'image',
      'parent' => 'userspn_admin_page',
      'parent_option' => 'on',
      'label' => __('Dashboard main login page logo', 'userspn'),
      'description' => __('This option changes the main login page logo.', 'userspn'),
    ];
    $userspn_options['userspn_admin_page_logo_link_text'] = [
      'id' => 'userspn_admin_page_logo_link_text',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'value' => get_bloginfo('name'),
      'parent' => 'userspn_admin_page',
      'parent_option' => 'on',
      'label' => __('Dashboard main login page logo link text', 'userspn'),
      'placeholder' => __('Dashboard main login page header logo link text', 'userspn'),
      'description' => __('This option changes your main login page header logo link text. By default "Powered by WordPress".', 'userspn'),
    ];
    $userspn_options['userspn_admin_page_logo_link'] = [
      'id' => 'userspn_admin_page_logo_link',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'url',
      'value' => get_bloginfo('url'),
      'parent' => 'userspn_admin_page',
      'parent_option' => 'on',
      'label' => __('Dashboard main login page logo link', 'userspn'),
      'placeholder' => __('Dashboard main login page logo link', 'userspn'),
      'description' => __('This option changes your main login page logo link. By default https://wordpress.org/.', 'userspn'),
    ];
    $userspn_options['userspn_admin_page_logo_css'] = [
      'id' => 'userspn_admin_page_logo_css',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'textarea',
      'parent' => 'userspn_admin_page',
      'parent_option' => 'on',
      'label' => __('Dashboard main login page CSS', 'userspn'),
      'placeholder' => __('Dashboard main login page CSS', 'userspn'),
    ];
    $userspn_options['userspn_login_custom_style'] = [
      'id' => 'userspn_login_custom_style',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_admin_page',
      'parent_option' => 'on',
      'label' => __('Custom login page style', 'userspn'),
      'description' => __('Apply a modern custom style to the login and password reset pages to replace the default WordPress appearance.', 'userspn'),
    ];
    $userspn_options['userspn_dashboard_logo'] = [
      'id' => 'userspn_dashboard_logo',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_admin_page',
      'parent_option' => 'on',
      'label' => __('Dashboard main logo', 'userspn'),
      'description' => __('This option will modify also the dashboard main top left logo using the image set above.', 'userspn'),
    ];
    $userspn_options['userspn_dashboard_logo_link'] = [
      'id' => 'userspn_dashboard_logo_link',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_admin_page',
      'parent_option' => 'on',
      'label' => __('Dashboard main logo link', 'userspn'),
      'description' => __('This option will modify also the dashboard main top left logo link using the link and text set above.', 'userspn'),
    ];
    $userspn_options['userspn_admin_access_removal'] = [
      'id' => 'userspn_admin_access_removal',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Disable dashboard access', 'userspn'),
      'description' => __('You can revoke the accesss to certain roles to the administrator dashboard completely.', 'userspn'),
    ];
    $userspn_options['userspn_admin_access_roles'] = [
      'id' => 'userspn_admin_access_roles',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'options' => $userspn_roles,
      'multiple' => 'true',
      'parent' => 'userspn_admin_access_removal',
      'parent_option' => 'on',
      'label' => __('Enabled roles', 'userspn'),
      'description' => __('Set up the roles to get dashboard access. This option takes priority over the previous one. If a role appears in both fields, this "Enabled roles" field will be the one taken into account and the access will be provided.', 'userspn'),
    ];
    $userspn_options['userspn_admin_bar_removal'] = [
      'id' => 'userspn_admin_bar_removal',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Disable admin bar', 'userspn'),
      'description' => __('You can remove the front-end admin bar by contacts role.', 'userspn'),
    ];
    $userspn_options['userspn_admin_bar_access_roles'] = [
      'id' => 'userspn_admin_bar_access_roles',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'options' => $userspn_roles,
      'multiple' => 'true',
      'parent' => 'userspn_admin_bar_removal',
      'parent_option' => 'on',
      'label' => __('Enabled roles', 'userspn'),
      'description' => __('Set up the roles to get the admin bar. This option takes priority over the previous one. If a role appears in both fields, this "Enabled roles" field will be the one taken into account and the administration bar will be displayed.', 'userspn'),
    ];
    $userspn_options['userspn_user_register_fields_dashboard'] = [
      'id' => 'userspn_user_register_fields_dashboard',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Add extra profile fields on admin dashboard', 'userspn'),
      'description' => __('If you check this option, admin dashboard user edition and creation pages will show the added profile extra fields at the bottom. Administrators and roles with access to this dashboard pages will be able to edit or add them on the creation of new contacts.', 'userspn') . '<br>' . esc_url(admin_url('/user-edit.php?user_id=' . get_current_user_id())),
    ];
    $userspn_options['userspn_auto_login'] = [
      'id' => 'userspn_auto_login',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Users auto-login', 'userspn'),
      'description' => __('This option will allow administrators to login as any user on the platform with no administrator role. Please use this option with caution and responsibility, always with the consent of the users. It carries privacy and security risks.', 'userspn'),
    ];
    $userspn_options['userspn_section_dashboard_end'] = [
      'section' => 'end',
    ];

    $userspn_options['userspn_section_newsletter_start'] = [
      'section' => 'start',
      'label' => __('Newsletter', 'userspn'),
    ];
    $userspn_options['userspn_newsletter'] = [
      'id' => 'userspn_newsletter',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Newsletter', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_message'] = [
      'id' => 'userspn_newsletter_message',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'editor',
      'parent' => 'userspn_newsletter',
      'parent_option' => 'on',
      'label' => __('Newsletter message', 'userspn'),
      'description' => __('Create a message that will be shown just above of the Newsletter registration form.', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_exit_popup'] = [
      'id' => 'userspn_newsletter_exit_popup',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this userspn_newsletter',
      'parent_option' => 'on',
      'label' => __('Newsletter exit popup', 'userspn'),
      'description' => __('When this option is active, the system shows a popup when a contact tries to exit page without completing the newsletter registration form.', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_exit_popup_empty'] = [
      'id' => 'userspn_newsletter_exit_popup_empty',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_newsletter_exit_popup',
      'parent_option' => 'on',
      'label' => __('Newsletter is already loaded', 'userspn'),
      'description' => __('Check this option if you already have a newsletter form loaded in the page. For example, if you are using the shortcode [userspn-newsletter] in the page footer, you should check this option.', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_activation'] = [
      'id' => 'userspn_newsletter_activation',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this userspn_newsletter',
      'parent_option' => 'on',
      'label' => __('Newsletter activation required', 'userspn'),
      'description' => __('When this option is active, the system asks contacts to verify their emails via a link sent to their email address as they register in the platform.', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_activation_max'] = [
      'id' => 'userspn_newsletter_activation_max',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_newsletter_activation',
      'parent_option' => 'on',
      'label' => __('Maximum number of activation emails', 'userspn'),
      'placeholder' => __('Maximum number of activation emails', 'userspn'),
      'description' => __('This option set up the maximum numer of activating emails allowed to be sent from the platform.', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_activation_delete_inactive'] = [
      'id' => 'userspn_newsletter_activation_delete_inactive',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this userspn_newsletter',
      'parent_option' => 'on',
      'label' => __('Delete unactivated accounts', 'userspn'),
      'description' => __('When this option is active, the system will automatically delete user accounts that have registered for the newsletter but have not activated their account after a specified number of days.', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_activation_delete_days'] = [
      'id' => 'userspn_newsletter_activation_delete_days',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_newsletter_activation_delete_inactive',
      'parent_option' => 'on',
      'label' => __('Days to delete unactivated account', 'userspn'),
      'placeholder' => '5',
      'value' => '5',
      'min' => '1',
      'description' => __('Number of days that must pass since registration for the account to be deleted if it has not been activated. Default: 5 days.', 'userspn'),
    ];
    $userspn_options['userspn_section_newsletter_end'] = [
      'section' => 'end',
    ];

    $userspn_options['userspn_section_security_start'] = [
      'section' => 'start',
      'label' => __('Security Settings', 'userspn'),
    ];

    // 2FA Settings
    $userspn_options['userspn_2fa_enabled'] = [
      'id' => 'userspn_2fa_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable Two-Factor Authentication (2FA)', 'userspn'),
      'description' => __('Enable two-factor authentication to add an extra layer of security to user accounts.', 'userspn'),
    ];

    $userspn_options['userspn_2fa_method'] = [
      'id' => 'userspn_2fa_method',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'value' => get_option('userspn_2fa_method', 'app'),
      'parent' => 'userspn_2fa_enabled',
      'parent_option' => 'on',
      'label' => __('2FA Method', 'userspn'),
      'description' => __('Choose the two-factor authentication method.', 'userspn'),
      'options' => [
        'app' => __('Authenticator App (Google Authenticator, Authy, etc.)', 'userspn'),
        'email' => __('Email verification code', 'userspn'),
      ],
    ];

    $userspn_options['userspn_2fa_force_roles'] = [
      'id' => 'userspn_2fa_force_roles',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this userspn_2fa_enabled',
      'parent_option' => 'on',
      'label' => __('Specify roles to which 2FA will apply', 'userspn'),
      'description' => __('When enabled, you can select specific user roles that will be required to use 2FA.', 'userspn'),
    ];

    // Get WordPress roles
    global $wp_roles;
    if (!isset($wp_roles)) {
      $wp_roles = new WP_Roles();
    }
    $all_roles = $wp_roles->get_names();
    $role_options = [];
    foreach ($all_roles as $role_key => $role_name) {
      $role_options[$role_key] = translate_user_role($role_name);
    }

    $userspn_options['userspn_2fa_roles'] = [
      'id' => 'userspn_2fa_roles',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'type' => 'multiselect',
      'parent' => 'userspn_2fa_force_roles',
      'parent_option' => 'on',
      'label' => __('Select roles for 2FA', 'userspn'),
      'description' => __('Select the user roles that will be required to use two-factor authentication. Hold Ctrl (Windows) or Cmd (Mac) to select multiple roles.', 'userspn'),
      'options' => $role_options,
      'multiple' => true,
      'size' => min(count($role_options), 6),
    ];

    $userspn_options['userspn_2fa_grace_period'] = [
      'id' => 'userspn_2fa_grace_period',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_2fa_enabled',
      'parent_option' => 'on',
      'label' => __('2FA Setup Grace Period (days)', 'userspn'),
      'placeholder' => '7',
      'min' => '0',
      'max' => '30',
      'description' => __('Number of days users have to set up 2FA after it becomes required. Set to 0 to require immediate setup.', 'userspn'),
    ];

    $userspn_options['userspn_email_code_login_enabled'] = [
      'id' => 'userspn_email_code_login_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Enable email code login', 'userspn'),
      'description' => __('Allow users to login using a verification code sent to their email address.', 'userspn'),
    ];
    $userspn_options['userspn_strong_password'] = [
      'id' => 'userspn_strong_password',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable strong password', 'userspn'),
      'description' => __('Enable strong password check for user registration forms.', 'userspn'),
    ];
    $userspn_options['userspn_inactive_deletion_enabled'] = [
      'id' => 'userspn_inactive_deletion_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Delete inactive users', 'userspn'),
      'description' => __('Automatically delete users who have not logged in for a specified number of days. Administrators are always excluded from deletion.', 'userspn'),
    ];
    $userspn_options['userspn_inactive_deletion_days'] = [
      'id' => 'userspn_inactive_deletion_days',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_inactive_deletion_enabled',
      'parent_option' => 'on',
      'label' => __('Days of inactivity before deletion', 'userspn'),
      'placeholder' => '365',
      'min' => '1',
      'description' => __('Number of days without login before a user account is deleted.', 'userspn'),
    ];
    $userspn_options['userspn_inactive_deletion_warning_enabled'] = [
      'id' => 'userspn_inactive_deletion_warning_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this userspn_inactive_deletion_enabled',
      'parent_option' => 'on',
      'label' => __('Send warning before deletion', 'userspn'),
      'description' => __('Send an email notification to users before their account is deleted due to inactivity.', 'userspn'),
    ];
    $userspn_options['userspn_inactive_deletion_warning_days'] = [
      'id' => 'userspn_inactive_deletion_warning_days',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_inactive_deletion_warning_enabled',
      'parent_option' => 'on',
      'label' => __('Days before deletion to send warning', 'userspn'),
      'placeholder' => '30',
      'min' => '1',
      'description' => __('Number of days before account deletion to send the warning email. Must be less than the inactivity days.', 'userspn'),
    ];
    $mailpn_active = class_exists('MAILPN') || defined('MAILPN_VERSION');
    $userspn_inactive_warning_method_options = [
      'default' => __('Default template', 'userspn'),
      'custom' => __('Custom message', 'userspn'),
    ];
    if ($mailpn_active) {
      $userspn_inactive_warning_method_options['mailpn'] = __('MailPN template', 'userspn');
    }
    $userspn_options['userspn_inactive_warning_method'] = [
      'id' => 'userspn_inactive_warning_method',
      'class' => 'userspn-select userspn-width-100-percent',
      'input' => 'select',
      'value' => get_option('userspn_inactive_warning_method', 'default'),
      'parent' => 'this userspn_inactive_deletion_warning_enabled',
      'parent_option' => 'on',
      'label' => __('Warning notification method', 'userspn'),
      'description' => $mailpn_active
        ? __('Choose how to send the inactivity warning: a built-in default template, a custom message or a MailPN email template.', 'userspn')
        : __('Choose how to send the inactivity warning. Install and activate MailPN to use email templates.', 'userspn'),
      'options' => $userspn_inactive_warning_method_options,
    ];
    $userspn_options['userspn_inactive_warning_subject'] = [
      'id' => 'userspn_inactive_warning_subject',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_inactive_warning_method',
      'parent_option' => 'custom',
      'label' => __('Warning email subject', 'userspn'),
      'placeholder' => __('Your account will be deleted due to inactivity', 'userspn'),
      'description' => __('Subject line for the inactivity warning email. You can use [site_name], [user_name], [days_remaining] and [deletion_date] as placeholders.', 'userspn'),
    ];
    $userspn_options['userspn_inactive_warning_message'] = [
      'id' => 'userspn_inactive_warning_message',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'textarea',
      'parent' => 'userspn_inactive_warning_method',
      'parent_option' => 'custom',
      'label' => __('Warning email message', 'userspn'),
      'placeholder' => __('Hello [user_name], your account at [site_name] will be deleted on [deletion_date] due to inactivity. Please log in to keep your account active.', 'userspn'),
      'description' => __('Message body for the inactivity warning email. You can use [site_name], [user_name], [days_remaining], [deletion_date] and [login_url] as placeholders.', 'userspn'),
    ];
    if ($mailpn_active) {
      $mailpn_templates = get_posts([
        'post_type' => 'mailpn_mail',
        'posts_per_page' => -1,
        'post_status' => 'publish',
      ]);
      $mailpn_template_options = ['' => __('— Select a template —', 'userspn')];
      foreach ($mailpn_templates as $tpl) {
        $mailpn_template_options[$tpl->ID] = $tpl->post_title;
      }
      $userspn_options['userspn_inactive_warning_mailpn_template'] = [
        'id' => 'userspn_inactive_warning_mailpn_template',
        'class' => 'userspn-select userspn-width-100-percent',
        'input' => 'select',
        'value' => get_option('userspn_inactive_warning_mailpn_template', ''),
        'parent' => 'userspn_inactive_warning_method',
        'parent_option' => 'mailpn',
        'label' => __('MailPN email template', 'userspn'),
        'description' => __('Select the MailPN email template to use for the inactivity warning notification.', 'userspn'),
        'options' => $mailpn_template_options,
      ];
    }
    $userspn_options['userspn_recaptcha_enabled'] = [
      'id' => 'userspn_recaptcha_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable Google reCAPTCHA v3', 'userspn'),
      'description' => __('Enable Google reCAPTCHA v3 protection for user registration forms.', 'userspn'),
    ];
    $userspn_options['userspn_recaptcha_site_key'] = [
      'id' => 'userspn_recaptcha_site_key',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'userspn_recaptcha_enabled',
      'parent_option' => 'on',
      'label' => __('reCAPTCHA Site Key', 'userspn'),
      'placeholder' => __('Enter your reCAPTCHA Site Key', 'userspn'),
      'description' => __('Get your Site Key from Google reCAPTCHA console.', 'userspn'),
    ];
    $userspn_options['userspn_recaptcha_secret_key'] = [
      'id' => 'userspn_recaptcha_secret_key',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'parent' => 'userspn_recaptcha_enabled',
      'parent_option' => 'on',
      'label' => __('reCAPTCHA Secret Key', 'userspn'),
      'placeholder' => __('Enter your reCAPTCHA Secret Key', 'userspn'),
      'description' => __('Get your Secret Key from Google reCAPTCHA console.', 'userspn'),
    ];
    // userspn-recaptcha-settings-test-20261224: if what is stored as
    // the Secret Key cannot be a real Google key (too short, or the
    // masked value itself, as happened in PN on 2026-12-24), say so
    // right under the field instead of letting every registration
    // fail silently.
    if (class_exists('USERSPN_Security')) {
      $userspn_recaptcha_secret_status = USERSPN_Security::recaptcha_secret_status();
      if ($userspn_recaptcha_secret_status['state'] === 'suspicious') {
        $userspn_options['userspn_recaptcha_secret_warning'] = [
          'id' => 'userspn_recaptcha_secret_warning',
          'input' => 'html',
          'parent' => 'userspn_recaptcha_enabled',
          'parent_option' => 'on',
          'html_content' => '<p><i class="material-icons-outlined">warning</i> <strong>' . esc_html__('The saved Secret Key does not look like a real Google key.', 'userspn') . '</strong> ' . esc_html($userspn_recaptcha_secret_status['reason']) . ' ' . esc_html__('Google will reject registrations until the real Secret Key from the Google reCAPTCHA console is pasted into the field above and saved.', 'userspn') . '</p>',
          'label' => __('Secret Key warning', 'userspn'),
        ];
      }
    }
    $userspn_options['userspn_recaptcha_threshold'] = [
      'id' => 'userspn_recaptcha_threshold',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_recaptcha_enabled',
      'parent_option' => 'on',
      'label' => __('reCAPTCHA Score Threshold', 'userspn'),
      'placeholder' => '0.5',
      'min' => '0.1',
      'max' => '1.0',
      'step' => '0.1',
      'description' => __('Score threshold for blocking (0.1 = very strict, 1.0 = very permissive). Recommended: 0.5', 'userspn'),
    ];
    $userspn_options['userspn_recaptcha_block_suspicious'] = [
      'id' => 'userspn_recaptcha_block_suspicious',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_recaptcha_enabled',
      'parent_option' => 'on',
      'label' => __('Block Suspicious Scores', 'userspn'),
      'description' => __('When enabled, registrations with reCAPTCHA scores below the threshold will be blocked. When disabled, they will be logged but allowed.', 'userspn'),
    ];
    // userspn-recaptcha-settings-test-20261224: recent-block status
    // line and the end-to-end test, right where the keys are set.
    $userspn_recaptcha_block_stats = class_exists('USERSPN_Security') ? USERSPN_Security::get_recaptcha_block_stats(7) : ['count' => 0, 'last' => null];
    if ($userspn_recaptcha_block_stats['count'] > 0 && !empty($userspn_recaptcha_block_stats['last'])) {
      $userspn_recaptcha_last_block = $userspn_recaptcha_block_stats['last'];
      $userspn_recaptcha_last_reason = !empty($userspn_recaptcha_last_block['google_error_codes'])
        ? implode(' ', USERSPN_Security::describe_recaptcha_error_codes($userspn_recaptcha_last_block['google_error_codes']))
        : $userspn_recaptcha_last_block['message'];
      $userspn_recaptcha_status_text = sprintf(
        // translators: %1$d is the number of blocked registrations, %2$s the date and time of the most recent one, %3$s its reason.
        __('reCAPTCHA has blocked %1$d registration(s) in the last 7 days. Most recent: %2$s — %3$s', 'userspn'),
        $userspn_recaptcha_block_stats['count'],
        $userspn_recaptcha_last_block['created_at'],
        $userspn_recaptcha_last_reason
      );
    } else {
      $userspn_recaptcha_status_text = __('reCAPTCHA has not blocked any registration in the last 7 days.', 'userspn');
    }
    $userspn_options['userspn_recaptcha_block_status'] = [
      'id' => 'userspn_recaptcha_block_status',
      'input' => 'html',
      'parent' => 'userspn_recaptcha_enabled',
      'parent_option' => 'on',
      'html_content' => '<p>' . esc_html($userspn_recaptcha_status_text) . '</p>',
      'label' => __('Recent blocks', 'userspn'),
      'description' => __('Counted from this plugin\'s security log. If real users are being blocked by a misconfigured key, the most recent block and Google\'s reason appear here.', 'userspn'),
    ];
    $userspn_options['userspn_recaptcha_test_button'] = [
      'id' => 'userspn_recaptcha_test_button',
      'class' => 'userspn-btn userspn-btn-primary',
      'input' => 'input',
      'type' => 'button',
      'parent' => 'userspn_recaptcha_enabled',
      'parent_option' => 'on',
      'label' => __('Test reCAPTCHA', 'userspn'),
      'value' => __('Test reCAPTCHA', 'userspn'),
      'onclick' => 'userspn_test_recaptcha()',
      'description' => __('Runs a real end-to-end check with the saved keys: your browser asks Google for a fresh token and this site verifies it with the saved Secret Key. If you just changed the keys, save the settings first. No user account is created.', 'userspn'),
    ];
    $userspn_options['userspn_recaptcha_test_result'] = [
      'id' => 'userspn_recaptcha_test_result',
      'input' => 'html',
      'parent' => 'userspn_recaptcha_enabled',
      'parent_option' => 'on',
      // Same markup USERSPN_Data::userspn_loader() prints, built as a
      // string because the Forms 'html' field takes content, not calls.
      'html_content' => '<div id="userspn-recaptcha-test-loader" class="userspn-waiting userspn-display-inline userspn-display-none"><div class="userspn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div><div id="userspn-recaptcha-test-result"></div>',
    ];
    if (function_exists('akismet_http_post')) {
      $userspn_options['userspn_akismet_enabled'] = [
        'id' => 'userspn_akismet_enabled',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('Enable Akismet Protection', 'userspn'),
        'description' => __('Enable Akismet spam protection for user registration (requires Akismet plugin).', 'userspn'),
      ];
    }
    $userspn_options['userspn_honeypot_enabled'] = [
      'id' => 'userspn_honeypot_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Enable Honeypot Protection', 'userspn'),
      'description' => __('Add hidden honeypot field to catch bots.', 'userspn'),
    ];
    $userspn_options['userspn_rate_limiting_enabled'] = [
      'id' => 'userspn_rate_limiting_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable Rate Limiting', 'userspn'),
      'description' => __('Limit registration attempts per IP address.', 'userspn'),
    ];
    $userspn_options['userspn_rate_limit_attempts'] = [
      'id' => 'userspn_rate_limit_attempts',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_rate_limiting_enabled',
      'parent_option' => 'on',
      'label' => __('Max Registration Attempts', 'userspn'),
      'placeholder' => '5',
      'min' => '1',
      'max' => '50',
      'description' => __('Maximum registration attempts per IP per hour.', 'userspn'),
    ];
    $userspn_options['userspn_rate_limit_window'] = [
      'id' => 'userspn_rate_limit_window',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_rate_limiting_enabled',
      'parent_option' => 'on',
      'label' => __('Rate Limit Window (hours)', 'userspn'),
      'placeholder' => '1',
      'min' => '1',
      'max' => '24',
      'description' => __('Time window in hours for rate limiting.', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_rate_limit_attempts'] = [
      'id' => 'userspn_newsletter_rate_limit_attempts',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_rate_limiting_enabled',
      'parent_option' => 'on',
      'label' => __('Newsletter Max Attempts', 'userspn'),
      'placeholder' => '3',
      'min' => '1',
      'description' => __('Maximum newsletter subscription attempts per IP (more strict than general rate limit). Leave empty to use general rate limit.', 'userspn'),
    ];
    $userspn_options['userspn_newsletter_rate_limit_window'] = [
      'id' => 'userspn_newsletter_rate_limit_window',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'userspn_rate_limiting_enabled',
      'parent_option' => 'on',
      'label' => __('Newsletter Rate Limit Window (hours)', 'userspn'),
      'placeholder' => '1',
      'min' => '1',
      'description' => __('Time window in hours for newsletter rate limiting. Leave empty to use general rate limit.', 'userspn'),
    ];
    $userspn_options['userspn_bot_analysis_button'] = [
      'id' => 'userspn_bot_analysis_button',
      'class' => 'userspn-btn userspn-btn-primary',
      'input' => 'input',
      'type' => 'button',
      'label' => __('Bot Analysis Tool', 'userspn'),
      'value' => __('Analyze Existing Users for Bots', 'userspn'),
      'onclick' => 'userspn_open_bot_analysis_popup()',
      'description' => __('This tool analyzes existing users to identify potential bots based on various patterns and behaviors such as suspicious email patterns, bot-like usernames, empty profiles, multiple registrations from same IP, and lack of activity.', 'userspn'),
    ];
    $userspn_options['userspn_audit_log_retention_days'] = [
      'id' => 'userspn_audit_log_retention_days',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'label' => __('Audit log retention (days)', 'userspn'),
      'description' => __('Number of days to keep audit log entries. Older entries are automatically deleted. Set 0 to keep forever.', 'userspn'),
      'default' => '365',
    ];

    $userspn_options['userspn_sessions_enabled'] = [
      'id' => 'userspn_sessions_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Enable session management', 'userspn'),
      'description' => __('Allow users and admins to view and revoke active login sessions.', 'userspn'),
      'default' => 'on',
    ];

    $userspn_options['userspn_passkeys_enabled'] = [
      'id' => 'userspn_passkeys_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Enable Passkeys (WebAuthn)', 'userspn'),
      'description' => __('Allow users to register and login with passkeys (biometric/device-based authentication). Requires HTTPS.', 'userspn'),
    ];

    $userspn_options['userspn_passkey_require_uv'] = [
      'id' => 'userspn_passkey_require_uv',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'userspn_passkeys_enabled',
      'parent_option' => 'on',
      'label' => __('Require user verification for passkeys', 'userspn'),
      'description' => __('Require biometric or PIN verification (UV flag) for passkey sign-in. Recommended when passkeys are used as the only sign-in factor.', 'userspn'),
    ];

    $userspn_options['userspn_section_security_end'] = [
      'section' => 'end',
    ];

    $userspn_options['userspn_section_ai_start'] = [
      'id' => 'userspn_section_ai_start',
      'section' => 'start',
      'label' => __('AI integrations', 'userspn'),
      'description' => __('Let AI agents and automation tools discover and safely use UsersPN. Abilities and REST routes that touch user or security data always require an authenticated administrator (WordPress Application Passwords); only the ability index, the OpenAPI document and /llms.txt are public, and they contain definitions only, never user data. UsersPN sends no outgoing webhooks: identity and security events are never pushed to third parties.', 'userspn'),
    ];

    $userspn_options['userspn_ai_integrations_enabled'] = [
      'id' => 'userspn_ai_integrations_enabled',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Enable AI integrations', 'userspn'),
      'description' => __('Register the pn/user-lookup and pn/security-events abilities (WordPress Abilities API), the /wp-json/pn/v1/ REST routes and discovery index, and contribute to the shared PN Suite /llms.txt. Turning this off removes all of them. Administrator access is always required for user and security data.', 'userspn'),
      // 'value' is what the form builder falls back to when the option has
      // never been saved, so the switch renders on (the functional default).
      'value' => 'on',
      'default' => 'on',
    ];

    $userspn_options['userspn_section_ai_end'] = [
      'section' => 'end',
    ];

    $userspn_options['userspn_system_section_start'] = [
      'id' => 'userspn_system_section_start',
      'section' => 'start',
      'label' => __('System', 'userspn'),
      'description' => __('Manage system settings for this plugin.', 'userspn'),
    ];

    $userspn_options['userspn_show_banner'] = [
      'id' => 'userspn_show_banner',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Show settings banner image', 'userspn'),
      'description' => __('Show the banner image at the top of the settings page.', 'userspn'),
      'default' => 'on',
    ];

    $userspn_options['userspn_section_design_start'] = [
      'section' => 'start',
      'label' => __('Design', 'userspn'),
    ];
    $userspn_options['userspn_color_main'] = [
      'id' => 'userspn_color_main',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'value' => get_option('userspn_color_main', '#00aa44'),
      'label' => __('Main Color', 'userspn'),
      'description' => __('Main color used throughout the plugin interface.', 'userspn'),
    ];
    $userspn_options['userspn_bg_color_main'] = [
      'id' => 'userspn_bg_color_main',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'value' => get_option('userspn_bg_color_main', '#00aa44'),
      'label' => __('Main Background Color', 'userspn'),
      'description' => __('Main background color used throughout the plugin interface.', 'userspn'),
    ];
    $userspn_options['userspn_border_color_main'] = [
      'id' => 'userspn_border_color_main',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'value' => get_option('userspn_border_color_main', '#00aa44'),
      'label' => __('Main Border Color', 'userspn'),
      'description' => __('Main border color used throughout the plugin interface.', 'userspn'),
    ];
    $userspn_options['userspn_color_main_alt'] = [
      'id' => 'userspn_color_main_alt',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'value' => get_option('userspn_color_main_alt', '#232323'),
      'label' => __('Alternative Main Color', 'userspn'),
      'description' => __('Alternative main color used throughout the plugin interface.', 'userspn'),
    ];
    $userspn_options['userspn_bg_color_main_alt'] = [
      'id' => 'userspn_bg_color_main_alt',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'value' => get_option('userspn_bg_color_main_alt', '#232323'),
      'label' => __('Alternative Main Background Color', 'userspn'),
      'description' => __('Alternative main background color used throughout the plugin interface.', 'userspn'),
    ];
    $userspn_options['userspn_border_color_main_alt'] = [
      'id' => 'userspn_border_color_main_alt',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'value' => get_option('userspn_border_color_main_alt', '#232323'),
      'label' => __('Alternative Main Border Color', 'userspn'),
      'description' => __('Alternative main border color used throughout the plugin interface.', 'userspn'),
    ];
    $userspn_options['userspn_color_main_blue'] = [
      'id' => 'userspn_color_main_blue',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'color',
      'value' => get_option('userspn_color_main_blue', '#6e6eff'),
      'label' => __('Main Blue Color', 'userspn'),
      'description' => __('Main blue color used throughout the plugin interface.', 'userspn'),
    ];
    $userspn_options['userspn_section_design_end'] = [
      'section' => 'end',
    ];

    $userspn_options['userspn_role_section_start'] = [
      'id' => 'userspn_role_section_start',
      'section' => 'start',
      'label' => __('User Roles', 'userspn'),
      'description' => __('Manage user role assignments for this plugin.', 'userspn'),
    ];

    $userspn_options['userspn_role_selector_subscriber'] = [
      'id' => 'userspn_role_selector_subscriber',
      'input' => 'user_role_selector',
      'label' => __('Newsletter Subscriber', 'userspn'),
      'role' => 'userspn_newsletter_subscriber',
      'role_label' => __('Newsletter Subscriber', 'userspn'),
    ];

    $userspn_options['userspn_role_section_end'] = [
      'id' => 'userspn_role_section_end',
      'section' => 'end',
    ];

    // Seasonal decorations (shared component): master switch and per-period modes.
    $userspn_options = array_merge($userspn_options, USERSPN_Seasonal::settings_fields());

    $userspn_options['userspn_system_section_end'] = [
      'id' => 'userspn_system_section_end',
      'section' => 'end',
    ];

    return $userspn_options;
  }

  /**
   * Administrator menu.
   *
   * @since    1.0.0
   */
  public function userspn_admin_menu()
  {
    // PN suite menu block (keep consecutive in every PN plugin):
    // 80.1 PN Customers Manager, 80.2 MailPN, 80.3 UsersPN,
    // 80.4 PN Tasks Manager, 80.5 PN Cookies Manager, 80.6 PN Learning Manager.
    add_menu_page(__('Users Manager', 'userspn'), __('Users Manager', 'userspn'), 'administrator', 'userspn_options', [$this, 'userspn_options'], esc_url(USERSPN_URL . 'assets/media/userspn-menu-icon.svg'), 80.3);

    // First submenu is Settings, like the rest of the PN suite: without an
    // explicit submenu using the parent slug, WordPress repeats the parent
    // title ("Users Manager") as the first submenu item.
    add_submenu_page(
      'userspn_options',
      __('Settings', 'userspn'),
      __('Settings', 'userspn'),
      'administrator',
      'userspn_options',
      [$this, 'userspn_options']
    );

    // Add Statistics submenu under UsersPN
    add_submenu_page(
      'userspn_options',
      __('Statistics', 'userspn'),
      __('Statistics', 'userspn'),
      'administrator',
      'userspn_dashboard',
      [$this, 'userspn_dashboard_page']
    );

    // Add Security Logs submenu
    add_submenu_page(
      'userspn_options',
      __('Security Logs', 'userspn'),
      __('Security Logs', 'userspn'),
      'administrator',
      'userspn_security_logs',
      [$this, 'userspn_security_logs_page']
    );

    if (is_admin() && !defined('DOING_AJAX') && !current_user_can('administrator') && get_option('userspn_admin_access_removal') == 'on') {
      $user = new WP_User(get_current_user_id());
      $userspn_admin_access_roles = get_option('userspn_admin_access_roles') ?? [];

      if (!array_intersect($user->roles, $userspn_admin_access_roles)) {
        wp_safe_redirect(esc_url(home_url()));
        exit;
      }
    }
  }

  /**
   * Render the "Suite Pro" section at the bottom of the settings screen.
   *
   * Upsell only, on this plugin's own settings screen: no locked or
   * time/quota-limited features, no Pro code, no tracking, and this
   * plugin never downloads, installs or updates Pro (WordPress.org
   * guidelines 5, 8 and 11). When the separate PN Suite Pro add-on is
   * active it defines PN_SUITE_PRO_VERSION / PN_SUITE_PRO_ACTIVE or the
   * PN_Suite_Pro class, and this section just reports "Pro active".
   *
   * @since 1.1.85
   */
  private function userspn_render_suite_pro_section()
  {
    if (!current_user_can('manage_options')) {
      return;
    }
    $userspn_suite_pro_active = (defined('PN_SUITE_PRO_VERSION') && PN_SUITE_PRO_VERSION)
      || (defined('PN_SUITE_PRO_ACTIVE') && PN_SUITE_PRO_ACTIVE)
      || class_exists('PN_Suite_Pro', false);
    ?>
    <section class="userspn-suite-pro" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px 24px;margin:0 0 30px;">
      <h2 style="margin:0 0 8px;"><?php esc_html_e('Suite Pro', 'userspn'); ?></h2>
      <?php if ($userspn_suite_pro_active): ?>
        <p><strong><?php esc_html_e('Pro active', 'userspn'); ?></strong></p>
        <p><?php esc_html_e('PN Suite Pro is active on this site, so there is nothing to upgrade here.', 'userspn'); ?></p>
      <?php else: ?>
        <p><?php esc_html_e('PN Suite Pro is a separate add-on for the whole PN suite, sold and installed outside WordPress.org. For UsersPN it adds:', 'userspn'); ?></p>
        <ul style="list-style:disc;padding-left:20px;">
          <li><?php esc_html_e('Generic OpenID Connect single sign-on (authorization code + PKCE) for Microsoft Entra ID, Google Workspace, Okta, Keycloak, Auth0 and similar', 'userspn'); ?></li>
          <li><?php esc_html_e('Conditional CRM automations, agency reports and white-label branding across the suite', 'userspn'); ?></li>
          <li><?php esc_html_e('One licence for the whole suite (1, 5 or unlimited sites), with signed updates from padresenlanube.com', 'userspn'); ?></li>
          <li><?php esc_html_e('Priority support', 'userspn'); ?></li>
        </ul>
        <p><a class="button button-secondary" href="<?php echo esc_url('https://padresenlanube.com/'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See PN Suite Pro at padresenlanube.com', 'userspn'); ?></a></p>
        <p><em><?php esc_html_e('Pricing placeholder: plans and pricing will be published at padresenlanube.com.', 'userspn'); ?></em></p>
      <?php endif; ?>
      <p><?php esc_html_e('UsersPN free stays complete: every current feature keeps working without Pro, with nothing locked, time-limited or quota-limited.', 'userspn'); ?></p>
    </section>
    <?php
  }

  public function userspn_options()
  {
    $user_id = get_current_user_id();
    ?>
    <div class="userspn-options userspn-max-width-1000 userspn-margin-auto userspn-mt-50 userspn-mb-50">
      <?php if (get_option('userspn_show_banner', 'on') === 'on'): ?>
      <div class="userspn-banner-wrapper">
        <img src="<?php echo esc_url(USERSPN_URL . 'assets/media/banner-1544x500.png'); ?>"
          alt="<?php esc_html_e('Plugin main Banner', 'userspn'); ?>"
          title="<?php esc_html_e('Plugin main Banner', 'userspn'); ?>"
          class="userspn-banner-img userspn-width-100-percent userspn-border-radius-20 userspn-mb-30">
        <button type="button" id="userspn-banner-hide-btn" class="userspn-banner-hide-btn userspn-tooltip" title="<?php esc_attr_e('Hide image', 'userspn'); ?>" aria-label="<?php esc_attr_e('Hide image', 'userspn'); ?>">
          <i class="material-icons-outlined">close</i>
        </button>
      </div>
      <?php endif; ?>

      <h1 class="userspn-mb-30"><?php esc_html_e('Users Manager Settings', 'userspn'); ?></h1>
      <div class="userspn-options-fields userspn-mb-30 userspn-settings-pb-80">
        <form action="" method="post" id="userspn_form" class="userspn-form">
          <?php // userspn-lazy-settings-sections-20261222: render the sections deferred (header + loader only); each section's fields are fetched by AJAX the first time it is opened, and the settings-lazy script loads any section still pending before a save. ?>
          <?php USERSPN_Forms::userspn_set_deferred_sections(true); ?>
          <?php $this->userspn_enqueue_settings_lazy(); ?>
          <?php foreach ($this->get_options() as $userspn_option_key => $userspn_option): ?>
            <?php // A lazy section is addressed by its start marker's 'id'; a few starts (e.g. "Profile popup") only carry their options-array key, so copy the key in as the id for this render. ?>
            <?php if (isset($userspn_option['section']) && $userspn_option['section'] === 'start' && empty($userspn_option['id'])) { $userspn_option['id'] = $userspn_option_key; } ?>
            <?php USERSPN_Forms::userspn_input_wrapper_builder($userspn_option, 'option'); ?>
          <?php endforeach ?>
          <?php USERSPN_Forms::userspn_set_deferred_sections(false); ?>
          <?php // pn-suite-integrations-settings-section-20261220: integrations live inside the settings form ?>
          <?php USERSPN_Notifications::render_integrations_section(); ?>
          <input type="submit" name="userspn_submit" id="userspn_submit" class="userspn-settings-hidden-submit" data-userspn-type="option" value="<?php esc_attr_e('Save', 'userspn'); ?>">
        </form>
      </div>
      <?php $this->userspn_render_suite_pro_section(); ?>
    </div>

    <?php
    // --- Recommended plugins ---
    $pn_family = [
      'userspn' => [
        'name' => 'UsersPN – Login, Registration & 2FA',
        'file' => 'userspn/userspn.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M234-276q51-39 114-61.5T480-360q69 0 132 22.5T726-276q35-41 54.5-93T800-480q0-133-93.5-226.5T480-800q-133 0-226.5 93.5T160-480q0 59 19.5 111t54.5 93Zm246-164q-59 0-99.5-40.5T340-580q0-59 40.5-99.5T480-720q59 0 99.5 40.5T620-580q0 59-40.5 99.5T480-440Zm0 360q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q53 0 100-15.5t86-44.5q-39-29-86-44.5T480-280q-53 0-100 15.5T294-220q39 29 86 44.5T480-160Zm0-360q26 0 43-17t17-43q0-26-17-43t-43-17q-26 0-43 17t-17 43q0 26 17 43t43 17Zm0-60Zm0 360Z" fill="#00aa44"/></svg>',
        'settings_page' => 'userspn_options',
        'desc' => __('Login, registration, social login, 2FA and passkeys.', 'userspn'),
      ],
      'pn-customers-manager' => [
        'name' => 'PN Customers Manager',
        'file' => 'pn-customers-manager/pn-customers-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 800 720"><path d="m 360,-240 v -80 H 680 V -604 Q 680,-721 598.5,-802.5 517,-884 400,-884 283,-884 201.5,-802.5 120,-721 120,-604 v 244 H 80 Q 47,-360 23.5,-383.5 0,-407 0,-440 v -80 Q 0,-541 10.5,-559.5 21,-578 40,-589 l 3,-53 q 8,-68 39.5,-126 31.5,-58 79,-101 47.5,-43 109,-67 61.5,-24 129.5,-24 68,0 129,24 61,24 109,66.5 48,42.5 79,100.5 31,58 40,126 l 3,52 q 19,9 29.5,27 10.5,18 10.5,38 v 92 q 0,20 -10.5,38 -10.5,18 -29.5,27 v 49 q 0,33 -23.5,56.5 Q 713,-240 680,-240 Z m -80,-280 q -17,0 -28.5,-11.5 Q 240,-543 240,-560 q 0,-17 11.5,-28.5 11.5,-11.5 28.5,-11.5 17,0 28.5,11.5 11.5,11.5 11.5,28.5 0,17 -11.5,28.5 Q 297,-520 280,-520 Z m 240,0 q -17,0 -28.5,-11.5 Q 480,-543 480,-560 q 0,-17 11.5,-28.5 11.5,-11.5 28.5,-11.5 17,0 28.5,11.5 11.5,11.5 11.5,28.5 0,17 -11.5,28.5 Q 537,-520 520,-520 Z m -359,-62 q -7,-106 64,-182 71,-76 177,-76 89,0 156.5,56.5 Q 626,-727 640,-639 549,-640 472.5,-688 396,-736 355,-818 339,-738 287.5,-675.5 236,-613 161,-582 Z" fill="#0000aa"/></svg>',
        'settings_page' => 'pn_customers_manager_options',
        'desc' => __('CRM with AI-powered WhatsApp and Instagram chat.', 'userspn'),
      ],
      'mailpn' => [
        'name' => 'MailPN',
        'file' => 'mailpn/mailpn.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 840 720"><path d="m558-240-170-170 56-56 114 114 226-226 56 56zM400-680 720-880H80zm0 80-320-200v400h206l80 80H80Q47-320 23.5-343.5 0-367 0-400V-880Q0-913 23.5-936.5 47-960 80-960h640q33 0 56.5 23.5 23.5 23.5 56.5v174l-80 80v-174zm0 0zm0-80zm0 80z" fill="#ffcc00"/></svg>',
        'settings_page' => 'mailpn_options',
        'desc' => __('Email marketing and newsletter campaigns.', 'userspn'),
      ],
      'pn-tasks-manager' => [
        'name' => 'PN Tasks Manager',
        'file' => 'pn-tasks-manager/pn-tasks-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="m438-240 226-226-58-58-169 169-84-84-57 57 142 142ZM240-80q-33 0-56.5-23.5T160-160v-640q0-33 23.5-56.5T240-880h320l240 240v480q0 33-23.5 56.5T720-80H240Zm280-520v-200H240v640h480v-440H520ZM240-800v200-200 640-640Z" fill="#552200"/></svg>',
        'settings_page' => 'pn_tasks_manager_options',
        'desc' => __('Task and project management.', 'userspn'),
      ],
      'pn-cookies-manager' => [
        'name' => 'PN Cookies Manager',
        'file' => 'pn-cookies-manager/pn-cookies-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-80Q397-80 324-111.5 251-143 197-197 143-251 111.5-324 80-397 80-480q0-75 29-147 29-72 81-128.5 52-56.5 125-91 73-34.5 160-34.5 21 0 43 2 22 2 45 7-9 45 6 85 15 40 45 66.5 30 26.5 71.5 36.5 41.5 10 85.5-5-26 59 7.5 113 33.5 54 99.5 56 1 11 1.5 20.5.5 9.5.5 20.5 0 82-31.5 154.5-31.5 72.5-85.5 127-54 54.5-127 86Q563-80 480-80Zm-60-480q25 0 42.5-17.5Q480-595 480-620q0-25-17.5-42.5T420-680q-25 0-42.5 17.5T360-620q0 25 17.5 42.5T420-560Zm-80 200q25 0 42.5-17.5Q400-395 400-420q0-25-17.5-42.5T340-480q-25 0-42.5 17.5T280-420q0 25 17.5 42.5T340-360Zm260 40q17 0 28.5-11.5Q640-343 640-360q0-17-11.5-28.5T600-400q-17 0-28.5 11.5T560-360q0 17 11.5 28.5T600-320ZM480-160q122 0 216.5-84 94.5-84 103.5-214-50-22-78.5-60-28.5-38-38.5-85-77-11-132-66-55-55-68-132-80-2-140.5 29-60.5 31-101 79.5-40.5 48.5-61 105.5-20.5 57-20.5 107 0 133 93.5 226.5T480-160Zm0-324Z" fill="#803300"/></svg>',
        'settings_page' => 'pn_cookies_manager_options',
        'desc' => __('Cookie consent and GDPR compliance.', 'userspn'),
      ],
      'pn-learning-manager' => [
        'name' => 'PN Learning Manager',
        'file' => 'pn-learning-manager/pn-learning-manager.php',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3 1 9l11 6 9-4.91V17h2V9L12 3z" fill="#16ecff"/></svg>',
        'settings_page' => 'pn-learning-manager-options',
        'desc' => __('Online courses, lessons, quizzes and certificates.', 'userspn'),
      ],
    ];
    $pn_recommended = ['mailpn'];
    if (!function_exists('get_plugins')) {
      require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $pn_installed = get_plugins();
    $pn_rp_badge = 0;
    foreach ($pn_recommended as $pn_s) {
      if (isset($pn_family[$pn_s]) && !isset($pn_installed[$pn_family[$pn_s]['file']])) {
        $pn_rp_badge++;
      }
    }
    ?>

    <!-- Sticky settings footer bar -->
    <div id="userspn-settings-footer" class="userspn-settings-footer">
      <div class="userspn-settings-footer-inner">
        <div class="userspn-settings-footer-left">
          <span class="userspn-settings-footer-plugin-name">UsersPN</span>
          <span class="userspn-settings-footer-version">v<?php echo esc_html(USERSPN_VERSION); ?></span>
        </div>
        <div class="userspn-settings-footer-right">
          <button type="button" id="userspn-settings-repeat-tutorial" class="userspn-settings-footer-icon-btn userspn-settings-footer-labelled-btn userspn-tooltip" title="<?php esc_attr_e('Repeat tutorial', 'userspn'); ?>" aria-label="<?php esc_attr_e('Repeat tutorial', 'userspn'); ?>">
            <span class="material-icons-outlined">school</span>
          </button>
          <button type="button" id="userspn-settings-recommended" class="userspn-settings-footer-icon-btn userspn-settings-footer-labelled-btn pn-cm-rp-btn userspn-tooltip" title="<?php esc_attr_e('Recommended plugins', 'userspn'); ?>" aria-label="<?php esc_attr_e('Recommended plugins', 'userspn'); ?>">
            <span class="material-icons-outlined">extension</span>
            <?php if ($pn_rp_badge > 0) : ?>
              <span class="pn-cm-rp-badge"><?php echo (int) $pn_rp_badge; ?></span>
            <?php endif; ?>
          </button>
          <input type="file" id="userspn-settings-import-file" class="userspn-settings-hidden-input" accept=".json" aria-label="<?php esc_attr_e( 'Import settings file', 'userspn' ); ?>">
          <button type="button" id="userspn-settings-import" class="userspn-settings-footer-icon-btn userspn-settings-footer-labelled-btn userspn-tooltip" title="<?php esc_attr_e('Import settings', 'userspn'); ?>" aria-label="<?php esc_attr_e('Import settings', 'userspn'); ?>">
            <span class="material-icons-outlined">file_upload</span>
          </button>
          <button type="button" id="userspn-settings-export" class="userspn-settings-footer-icon-btn userspn-settings-footer-labelled-btn userspn-tooltip" title="<?php esc_attr_e('Export settings', 'userspn'); ?>" aria-label="<?php esc_attr_e('Export settings', 'userspn'); ?>">
            <span class="material-icons-outlined">file_download</span>
          </button>
          <?php USERSPN_Data::userspn_loader(); ?>
          <button type="button" id="userspn-settings-save" class="userspn-btn userspn-btn-mini">
            <?php esc_html_e('Save', 'userspn'); ?>
          </button>
        </div>
      </div>
    </div>

    <!-- Recommended plugins popup -->
    <div id="userspn-recommended-plugins" class="userspn-popup userspn-popup-size-medium userspn-display-none-soft" role="dialog" aria-modal="true" aria-labelledby="userspn-recommended-plugins-title">
      <div class="userspn-popup-content userspn-p-30">
        <h3 id="userspn-recommended-plugins-title" style="margin:0 0 8px;"><?php esc_html_e('Recommended Plugins', 'userspn'); ?></h3>
        <p style="color:#787c82;margin:0 0 20px;"><?php esc_html_e('Enhance your workflow with these companion plugins.', 'userspn'); ?></p>
        <div class="pn-cm-rp-list">
          <?php foreach ($pn_family as $pn_slug => $pn_pl) :
            $pn_is_installed = isset($pn_installed[$pn_pl['file']]);
            $pn_is_active    = $pn_is_installed && is_plugin_active($pn_pl['file']);
            $pn_is_rec       = in_array($pn_slug, $pn_recommended, true);
          ?>
          <div class="pn-cm-rp-card" data-slug="<?php echo esc_attr($pn_slug); ?>">
            <div class="pn-cm-rp-icon"><?php echo wp_kses_post( $pn_pl['icon'] ); ?></div>
            <div class="pn-cm-rp-info">
              <div class="pn-cm-rp-name">
                <?php echo esc_html($pn_pl['name']); ?>
                <?php if ($pn_is_rec) : ?>
                  <span class="pn-cm-rp-recommended"><?php esc_html_e('Recommended', 'userspn'); ?></span>
                <?php endif; ?>
              </div>
              <div class="pn-cm-rp-desc"><?php echo esc_html($pn_pl['desc']); ?></div>
            </div>
            <div class="pn-cm-rp-action">
              <?php if ($pn_is_active) : ?>
                <span class="pn-cm-rp-active-badge"><?php esc_html_e('Active', 'userspn'); ?></span>
              <?php elseif ($pn_is_installed) : ?>
                <button type="button" class="userspn-btn userspn-btn-mini userspn-btn-transparent pn-cm-rp-activate" data-slug="<?php echo esc_attr($pn_slug); ?>"><?php esc_html_e('Activate', 'userspn'); ?></button>
              <?php else : ?>
                <button type="button" class="userspn-btn userspn-btn-mini userspn-btn-transparent pn-cm-rp-install" data-slug="<?php echo esc_attr($pn_slug); ?>"><?php esc_html_e('Install', 'userspn'); ?></button>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <?php
    wp_enqueue_style('userspn-tooltips', USERSPN_URL . 'assets/css/userspn-tooltips.css', [], USERSPN_VERSION);
    wp_enqueue_script('userspn-popups', USERSPN_URL . 'assets/js/userspn-popups.js', ['jquery'], USERSPN_VERSION, true);
    wp_enqueue_script('userspn-tooltips', USERSPN_URL . 'assets/js/userspn-tooltips.js', ['jquery'], USERSPN_VERSION, true);
    wp_enqueue_script(
      'userspn-settings-footer',
      USERSPN_URL . 'assets/js/admin/userspn-settings-footer.js',
      ['userspn-popups'],
      USERSPN_VERSION,
      true
    );

    $pn_rp_settings = [];
    foreach ($pn_family as $pn_slug => $pn_pl) {
      $pn_rp_settings[$pn_slug] = admin_url('admin.php?page=' . $pn_pl['settings_page']);
    }

    wp_localize_script('userspn-settings-footer', 'userspnSettingsFooter', [
      'ajaxUrl'       => admin_url('admin-ajax.php'),
      'nonce'         => wp_create_nonce('userspn-nonce'),
      'settingsPages' => $pn_rp_settings,
      'i18n'          => [
        'confirmHideBanner' => __('Are you sure you want to hide the banner image? You can re-enable it in System settings.', 'userspn'),
        'confirmImport'  => __('This will overwrite your current settings. Continue?', 'userspn'),
        'importSuccess'  => __('Settings imported successfully. Reloading...', 'userspn'),
        'importError'    => __('Error importing settings.', 'userspn'),
        'invalidFile'    => __('Invalid JSON file.', 'userspn'),
        'exportError'    => __('Error exporting settings.', 'userspn'),
        'installing'     => __('Installing...', 'userspn'),
        'activating'     => __('Activating...', 'userspn'),
        'installError'   => __('Error installing plugin.', 'userspn'),
        'activateError'  => __('Error activating plugin.', 'userspn'),
        'active'         => __('Active', 'userspn'),
        'activate'       => __('Activate', 'userspn'),
      ],
    ]);
    ?>

    <?php if (is_user_logged_in()): ?>
      <a href="#" class="userspn-profile-popup-btn" style="display:none;">
        <?php echo do_shortcode('[userspn-get-avatar user_id="' . $user_id . '" size="50"]'); ?>
      </a>

      <?php
        if (class_exists('USERSPN_Functions_Attachment')) {
          $functions_attachment = new USERSPN_Functions_Attachment();
        } else {
          $functions_attachment = null;
        }
      ?>
      <div id="userspn-profile-popup" class="userspn-popup userspn-popup-size-medium userspn-display-none-soft" role="dialog" aria-modal="true">
        <div class="userspn-popup-content">
          <div class="userspn-profile-wrapper" data-user-id="<?php echo esc_attr($user_id); ?>">
            <div class="userspn-tabs-wrapper">
              <div class="userspn-tabs">
                <div class="userspn-tab-links active" data-userspn-id="userspn-tab-edit"><?php esc_html_e('Profile', 'userspn'); ?></div>

                <?php if (get_option('userspn_user_image') == 'on'): ?>
                  <div class="userspn-tab-links" data-userspn-id="userspn-tab-image"><?php esc_html_e('Image', 'userspn'); ?></div>
                <?php endif ?>

                <?php if (get_option('userspn_user_notifications') == 'on'): ?>
                  <div class="userspn-tab-links" data-userspn-id="userspn-tab-notifications"><?php esc_html_e('Notifications', 'userspn'); ?></div>
                <?php endif ?>

                <?php if ($functions_attachment && $functions_attachment->userspn_user_files_allowed($user_id)): ?>
                  <div class="userspn-tab-links" data-userspn-id="userspn-tab-files"><?php esc_html_e('Files', 'userspn'); ?></div>
                <?php endif ?>

                <?php if (get_option('userspn_user_advanced') == 'on'): ?>
                  <div class="userspn-tab-links" data-userspn-id="userspn-tab-advanced"><?php esc_html_e('Advanced', 'userspn'); ?></div>
                <?php endif ?>
              </div>

              <div id="userspn-tab-edit" class="userspn-tab-content">
                <?php echo do_shortcode('[userspn-profile-edit]'); ?>
              </div>

              <?php if (get_option('userspn_user_image') == 'on'): ?>
                <div id="userspn-tab-image" class="userspn-tab-content userspn-display-none">
                  <?php echo do_shortcode('[userspn-profile-image]'); ?>
                </div>
              <?php endif ?>

              <?php if (get_option('userspn_user_notifications') == 'on'): ?>
                  <div id="userspn-tab-notifications" class="userspn-tab-content userspn-display-none">
                    <?php echo do_shortcode('[userspn-notifications]'); ?>
                  </div>
              <?php endif ?>

              <?php if ($functions_attachment && $functions_attachment->userspn_user_files_allowed($user_id)): ?>
                <div id="userspn-tab-files" class="userspn-tab-content userspn-display-none">
                  <?php echo do_shortcode('[userspn-user-files]'); ?>
                </div>
              <?php endif ?>

              <?php if (get_option('userspn_user_advanced') == 'on'): ?>
                <div id="userspn-tab-advanced" class="userspn-tab-content userspn-display-none">
                  <div class="userspn-display-table userspn-width-100-percent userspn-mt-30 userspn-mb-30 userspn-p-10">
                    <div class="userspn-display-inline-table userspn-width-100-percent">
                      <div class="userspn-toggle-wrapper userspn-position-relative userspn-mb-10">
                        <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
                          <div class="userspn-display-table userspn-width-100-percent">
                            <div class="userspn-display-inline-table userspn-width-80-percent userspn-vertical-align-middle">
                              <label class="userspn-display-block"><?php esc_html_e('Disconnect account', 'userspn'); ?></label>
                            </div>
                            <div class="userspn-display-inline-table userspn-width-10-percent userspn-vertical-align-middle userspn-text-align-right">
                              <i class="material-icons-outlined userspn-cursor-pointer userspn-vertical-align-middle userspn-color-main-0">add</i>
                            </div>
                          </div>
                        </a>
                        <div class="userspn-toggle-content userspn-display-none-soft">
                          <small><?php esc_html_e('Disconnect your user from the system. You will need to log in again.', 'userspn'); ?></small>
                        </div>
                      </div>
                    </div>
                    <div class="userspn-display-inline-table userspn-width-100-percent userspn-text-align-right">
                      <a href="<?php echo esc_url(wp_logout_url(get_permalink())); ?>" class="userspn-btn userspn-btn-transparent userspn-btn-mini"><?php esc_html_e('Log out', 'userspn'); ?></a>
                    </div>
                  </div>

                  <?php if (get_option('userspn_user_change_password') == 'on'): ?>
                    <?php echo do_shortcode('[userspn-user-change-password-btn]'); ?>
                  <?php endif ?>

                  <?php if (get_option('userspn_user_remove') == 'on'): ?>
                    <?php echo do_shortcode('[userspn-user-remove-form]'); ?>
                  <?php endif ?>
                </div>
              <?php endif ?>
            </div>
          </div>
        </div>
      </div>
    <?php endif ?>
    <?php
    // Render tutorial if not completed
    USERSPN_Tutorial::render();
  }

  public function userspn_dashboard_page()
  {
    // Load scripts and styles
    wp_enqueue_style('userspn-admin', USERSPN_URL . 'assets/css/admin/userspn-admin.css', [], ( defined( 'USERSPN_DIR' ) && file_exists( USERSPN_DIR . 'assets/css/admin/userspn-admin.css' ) ? filemtime( USERSPN_DIR . 'assets/css/admin/userspn-admin.css' ) : ( USERSPN_VERSION ) ));
    wp_enqueue_script('userspn-popups', USERSPN_URL . 'assets/js/userspn-popups.js', ['jquery'], USERSPN_VERSION, true);

    // Period selector
    $allowed_periods = ['day', 'week', 'month', 'year', 'all'];
    $period = isset($_GET['period']) ? sanitize_text_field(wp_unslash($_GET['period'])) : 'week';
    if (!in_array($period, $allowed_periods, true)) {
      $period = 'week';
    }

    $period_labels = [
      'day'   => __('24h', 'userspn'),
      'week'  => __('7 days', 'userspn'),
      'month' => __('30 days', 'userspn'),
      'year'  => __('1 year', 'userspn'),
      'all'   => __('total', 'userspn'),
    ];
    $period_label = $period_labels[$period];

    $period_select_labels = [
      'day'   => __('Last day', 'userspn'),
      'week'  => __('Last week', 'userspn'),
      'month' => __('Last month', 'userspn'),
      'year'  => __('Last year', 'userspn'),
      'all'   => __('All time', 'userspn'),
    ];

    $period_chart_titles = [
      'day'   => __('Evolution last 24 hours', 'userspn'),
      'week'  => __('Evolution last 7 days', 'userspn'),
      'month' => __('Evolution last 30 days', 'userspn'),
      'year'  => __('Evolution last year', 'userspn'),
      'all'   => __('Historical evolution', 'userspn'),
    ];

    $period_popup_titles = [
      'users' => [
        'day'   => __('New users in the last 24h', 'userspn'),
        'week'  => __('New users in the last week', 'userspn'),
        'month' => __('New users in the last month', 'userspn'),
        'year'  => __('New users in the last year', 'userspn'),
        'all'   => __('All users', 'userspn'),
      ],
      'newsletter' => [
        'day'   => __('Newsletter registrations in the last 24 hours', 'userspn'),
        'week'  => __('Newsletter registrations in the last week', 'userspn'),
        'month' => __('Newsletter registrations in the last month', 'userspn'),
        'year'  => __('Newsletter registrations in the last year', 'userspn'),
        'all'   => __('All Newsletter registrations', 'userspn'),
      ],
      'logins' => [
        'day'   => __('Logins in the last 24h', 'userspn'),
        'week'  => __('Logins in the last week', 'userspn'),
        'month' => __('Logins in the last month', 'userspn'),
        'year'  => __('Logins in the last year', 'userspn'),
        'all'   => __('All logins', 'userspn'),
      ],
    ];

    // Get analytics data
    $users_last_week = $this->get_userspn_users_last_week($period);
    $newsletter_last_week = $this->get_userspn_newsletter_last_week($period);
    $last_logins = $this->get_userspn_last_logins($period);
    $charts_data = $this->get_userspn_charts_data($period);

    ?>
    <div class="userspn-dashboard userspn-max-width-1000 userspn-margin-auto userspn-mt-50 userspn-mb-50">
      <div class="userspn-dashboard-header">
        <h1><?php esc_html_e('Statistics', 'userspn'); ?></h1>
        <div class="userspn-period-selector">
          <label for="userspn-period-select"><i class="material-icons-outlined userspn-vertical-align-middle">date_range</i> <?php esc_html_e('Period:', 'userspn'); ?></label>
          <select id="userspn-period-select">
            <?php foreach ($period_select_labels as $value => $label): ?>
              <option value="<?php echo esc_attr($value); ?>" <?php selected($period, $value); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="userspn-dashboard-widgets" style="display:flex;gap:30px;margin-bottom:30px;">
        <div class="userspn-dashboard-widget userspn-bg-primary" data-popup="userspn-users-week" data-widget="users"
          style="flex:1;cursor:pointer;">
          <div class="userspn-dashboard-widget-title"><?php
									// translators: %s is the period label (e.g. "Last week").
									echo esc_html( str_replace( '%s', $period_label, __( 'New users (%s)', 'userspn' ) ) ); ?></div>
          <div class="userspn-dashboard-widget-value" style="font-size:2em;font-weight:bold;">
            <?php echo esc_html($users_last_week['count']); ?></div>
        </div>
        <div class="userspn-dashboard-widget userspn-bg-secondary" data-popup="userspn-newsletter-week" data-widget="newsletter"
          style="flex:1;cursor:pointer;">
          <div class="userspn-dashboard-widget-title"><?php
									// translators: %s is the period label (e.g. "Last week").
									echo esc_html( str_replace( '%s', $period_label, __( 'Newsletter (%s)', 'userspn' ) ) ); ?></div>
          <div class="userspn-dashboard-widget-value" style="font-size:2em;font-weight:bold;">
            <?php echo esc_html($newsletter_last_week['count']); ?></div>
        </div>
        <div class="userspn-dashboard-widget userspn-bg-accent" data-popup="userspn-last-logins" data-widget="logins"
          style="flex:1;cursor:pointer;">
          <div class="userspn-dashboard-widget-title"><?php
									// translators: %s is the period label (e.g. "Last week").
									echo esc_html( str_replace( '%s', $period_label, __( 'Logins (%s)', 'userspn' ) ) ); ?></div>
          <div class="userspn-dashboard-widget-value" style="font-size:2em;font-weight:bold;">
            <?php echo esc_html($last_logins['count']); ?></div>
        </div>
      </div>
      <!-- Charts -->
      <div class="userspn-charts-section">
        <div class="userspn-charts-grid">
          <div class="userspn-chart-card userspn-chart-card-wide">
            <h3 id="userspn-chart-combined-title"><i class="material-icons-outlined userspn-vertical-align-middle">show_chart</i> <span><?php echo esc_html($period_chart_titles[$period]); ?></span></h3>
            <div class="userspn-chart-canvas-wrap"><canvas id="userspn-chart-combined"></canvas></div>
          </div>
          <div class="userspn-chart-card">
            <h3><i class="material-icons-outlined userspn-vertical-align-middle">person_add</i> <?php esc_html_e('New users', 'userspn'); ?></h3>
            <div class="userspn-chart-canvas-wrap"><canvas id="userspn-chart-users"></canvas></div>
          </div>
          <div class="userspn-chart-card">
            <h3><i class="material-icons-outlined userspn-vertical-align-middle">mark_email_read</i> <?php esc_html_e('Newsletter', 'userspn'); ?></h3>
            <div class="userspn-chart-canvas-wrap"><canvas id="userspn-chart-newsletter"></canvas></div>
          </div>
        </div>
      </div>

      <!-- Hidden popups -->
      <div id="userspn-popup-userspn-users-week" class="userspn-popup userspn-popup-size-large userspn-display-none-soft" data-popup-type="users" role="dialog" aria-modal="true" aria-labelledby="userspn-popup-userspn-users-week-title">
        <div class="userspn-popup-content">
          <div class="userspn-p-30">
            <h2 id="userspn-popup-userspn-users-week-title"><?php echo esc_html($period_popup_titles['users'][$period]); ?></h2>
            <div class="userspn-popup-body"><?php echo wp_kses_post( $users_last_week['html'] ); ?></div>
          </div>
        </div>
      </div>
      <div id="userspn-popup-userspn-newsletter-week"
        class="userspn-popup userspn-popup-size-large userspn-display-none-soft" data-popup-type="newsletter" role="dialog" aria-modal="true" aria-labelledby="userspn-popup-userspn-newsletter-week-title">
        <div class="userspn-popup-content">
          <div class="userspn-p-30">
            <h2 id="userspn-popup-userspn-newsletter-week-title"><?php echo esc_html($period_popup_titles['newsletter'][$period]); ?></h2>
            <div class="userspn-popup-body"><?php echo wp_kses_post( $newsletter_last_week['html'] ); ?></div>
          </div>
        </div>
      </div>
      <div id="userspn-popup-userspn-last-logins" class="userspn-popup userspn-popup-size-large userspn-display-none-soft" data-popup-type="logins" role="dialog" aria-modal="true">
        <div class="userspn-popup-content">
          <div class="userspn-p-30">
            <h2 id="userspn-popup-userspn-last-logins-title"><?php echo esc_html($period_popup_titles['logins'][$period]); ?></h2>
            <div class="userspn-popup-body"><?php echo wp_kses_post( $last_logins['html'] ); ?></div>
          </div>
        </div>
      </div>
    </div>
    <script>
      jQuery(function ($) {
        $('.userspn-dashboard-widget').on('click', function () {
          var popup = $(this).data('popup');
          USERSPN_Popups.open('userspn-popup-' + popup);
        });

        // Chart defaults
        var chartDefaults = {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: 'rgba(0,0,0,0.8)',
              cornerRadius: 8,
              padding: 10,
              titleFont: { size: 13 },
              bodyFont: { size: 12 }
            }
          },
          scales: {
            x: {
              grid: { display: false },
              ticks: { font: { size: 11 }, maxRotation: 45, maxTicksLimit: 10 }
            },
            y: {
              beginAtZero: true,
              grid: { color: 'rgba(0,0,0,0.04)' },
              ticks: { font: { size: 11 }, stepSize: 1 }
            }
          }
        };

        // Chart labels
        var chartLabelUsers = '<?php echo esc_js(__('New users', 'userspn')); ?>';
        var chartLabelNewsletter = '<?php echo esc_js(__('Newsletter', 'userspn')); ?>';
        var chartLabelLogins = '<?php echo esc_js(__('Logins', 'userspn')); ?>';

        // Widget label templates
        <?php // translators: %s is the period label (e.g. "Last week"). ?>
        var widgetLabelUsers = '<?php echo esc_js(__('New users (%s)', 'userspn')); ?>';
        <?php // translators: %s is the period label (e.g. "Last week"). ?>
        var widgetLabelNewsletter = '<?php echo esc_js(__('Newsletter (%s)', 'userspn')); ?>';
        <?php // translators: %s is the period label (e.g. "Last week"). ?>
        var widgetLabelLogins = '<?php echo esc_js(__('Logins (%s)', 'userspn')); ?>';

        // Chart creation functions
        function createCombinedChart(chartsData) {
          return new Chart(document.getElementById('userspn-chart-combined'), {
            type: 'line',
            data: {
              labels: chartsData.labels,
              datasets: [
                {
                  label: chartLabelUsers,
                  data: chartsData.users,
                  borderColor: '#5c6bc0',
                  backgroundColor: 'rgba(92,107,192,0.1)',
                  fill: true,
                  tension: 0.4,
                  borderWidth: 2,
                  pointRadius: 3,
                  pointHoverRadius: 6
                },
                {
                  label: chartLabelNewsletter,
                  data: chartsData.newsletter,
                  borderColor: '#26a69a',
                  backgroundColor: 'rgba(38,166,154,0.1)',
                  fill: true,
                  tension: 0.4,
                  borderWidth: 2,
                  pointRadius: 3,
                  pointHoverRadius: 6
                },
                {
                  label: chartLabelLogins,
                  data: chartsData.logins,
                  borderColor: '#ffb74d',
                  backgroundColor: 'rgba(255,183,77,0.1)',
                  fill: true,
                  tension: 0.4,
                  borderWidth: 2,
                  pointRadius: 3,
                  pointHoverRadius: 6
                }
              ]
            },
            options: Object.assign({}, chartDefaults, {
              plugins: {
                legend: {
                  display: true,
                  position: 'top',
                  labels: { usePointStyle: true, padding: 20, font: { size: 13 } }
                },
                tooltip: chartDefaults.plugins.tooltip
              }
            })
          });
        }

        function createUsersChart(chartsData) {
          return new Chart(document.getElementById('userspn-chart-users'), {
            type: 'bar',
            data: {
              labels: chartsData.labels,
              datasets: [{
                label: chartLabelUsers,
                data: chartsData.users,
                backgroundColor: 'rgba(92,107,192,0.7)',
                borderColor: '#5c6bc0',
                borderWidth: 1,
                borderRadius: 4
              }]
            },
            options: chartDefaults
          });
        }

        function createNewsletterChart(chartsData) {
          return new Chart(document.getElementById('userspn-chart-newsletter'), {
            type: 'bar',
            data: {
              labels: chartsData.labels,
              datasets: [{
                label: chartLabelNewsletter,
                data: chartsData.newsletter,
                backgroundColor: 'rgba(38,166,154,0.7)',
                borderColor: '#26a69a',
                borderWidth: 1,
                borderRadius: 4
              }]
            },
            options: chartDefaults
          });
        }

        // Initial chart rendering
        var chartsData = <?php echo wp_json_encode($charts_data); ?>;
        var chartCombined = createCombinedChart(chartsData);
        var chartUsers = createUsersChart(chartsData);
        var chartNewsletter = createNewsletterChart(chartsData);

        // Period selector via AJAX
        $('#userspn-period-select').on('change', function () {
          var period = this.value;
          var $dashboard = $('.userspn-dashboard');
          $dashboard.addClass('userspn-loading');

          $.post(ajaxurl, {
            action: 'userspn_ajax',
            userspn_ajax_type: 'userspn_dashboard_period',
            userspn_ajax_nonce: '<?php echo esc_js(wp_create_nonce('userspn-nonce')); ?>',
            period: period
          }, function (raw) {
            var res = typeof raw === 'string' ? JSON.parse(raw) : raw;
            if (res.error_key !== '') {
              $dashboard.removeClass('userspn-loading');
              return;
            }

            // Update widget counts
            $('[data-widget="users"] .userspn-dashboard-widget-value').text(res.widgets.users.count);
            $('[data-widget="newsletter"] .userspn-dashboard-widget-value').text(res.widgets.newsletter.count);
            $('[data-widget="logins"] .userspn-dashboard-widget-value').text(res.widgets.logins.count);

            // Update widget titles
            $('[data-widget="users"] .userspn-dashboard-widget-title').text(widgetLabelUsers.replace('%s', res.labels.widget_period));
            $('[data-widget="newsletter"] .userspn-dashboard-widget-title').text(widgetLabelNewsletter.replace('%s', res.labels.widget_period));
            $('[data-widget="logins"] .userspn-dashboard-widget-title').text(widgetLabelLogins.replace('%s', res.labels.widget_period));

            // Update popup titles and content
            $('[data-popup-type="users"] h2').text(res.popups.users.title);
            $('[data-popup-type="users"] .userspn-popup-body').html(res.popups.users.html);
            $('[data-popup-type="newsletter"] h2').text(res.popups.newsletter.title);
            $('[data-popup-type="newsletter"] .userspn-popup-body').html(res.popups.newsletter.html);
            $('[data-popup-type="logins"] h2').text(res.popups.logins.title);
            $('[data-popup-type="logins"] .userspn-popup-body').html(res.popups.logins.html);

            // Update combined chart title
            $('#userspn-chart-combined-title span').text(res.labels.chart_title);

            // Destroy and recreate charts
            chartCombined.destroy();
            chartUsers.destroy();
            chartNewsletter.destroy();
            chartCombined = createCombinedChart(res.charts);
            chartUsers = createUsersChart(res.charts);
            chartNewsletter = createNewsletterChart(res.charts);

            // Update browser URL without reload
            var url = new URL(window.location.href);
            url.searchParams.set('period', period);
            history.replaceState(null, '', url.toString());

            $dashboard.removeClass('userspn-loading');
          }).fail(function () {
            $dashboard.removeClass('userspn-loading');
          });
        });
      });
    </script>
    <?php
  }

  public function userspn_security_logs_page()
  {
    global $wpdb;
    $table_name = $wpdb->prefix . 'userspn_security_logs';

    // Check if table exists
    $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name));

    wp_enqueue_style('userspn-admin', USERSPN_URL . 'assets/css/admin/userspn-admin.css', [], ( defined( 'USERSPN_DIR' ) && file_exists( USERSPN_DIR . 'assets/css/admin/userspn-admin.css' ) ? filemtime( USERSPN_DIR . 'assets/css/admin/userspn-admin.css' ) : ( USERSPN_VERSION ) ));

    // Get logs and stats
    $logs = [];
    $stats = ['total' => 0, 'open' => 0, 'blocked' => 0, 'success' => 0];
    if ($table_exists) {
      // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
      $logs = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC LIMIT 500");
      foreach ($logs as $log) {
        $stats['total']++;
        if (!$log->resolved) { $stats['open']++; }
        if (strpos($log->event, 'blocked') !== false || strpos($log->event, 'error') !== false || strpos($log->event, 'failed') !== false) { $stats['blocked']++; }
        if (strpos($log->event, 'success') !== false) { $stats['success']++; }
      }
    }

    // Event config: icon, color, label
    $event_config = [
      'registration_success'    => ['dashicons-yes-alt',    '#00a32a', __('Success', 'userspn')],
      'registration_blocked'    => ['dashicons-shield',     '#d63638', __('Blocked', 'userspn')],
      'registration_failed'     => ['dashicons-warning',    '#dba617', __('Failed', 'userspn')],
      'recaptcha_token_missing' => ['dashicons-info-outline','#72aee6', __('Info', 'userspn')],
      'recaptcha_suspicious'    => ['dashicons-visibility', '#d63638', __('Suspicious', 'userspn')],
      'suspicious_registration' => ['dashicons-visibility', '#d63638', __('Suspicious', 'userspn')],
      'suspicious_email_pattern'=> ['dashicons-email',      '#dba617', __('Warning', 'userspn')],
      'wp_create_user_error'    => ['dashicons-dismiss',    '#d63638', __('Error', 'userspn')],
      'rate_limit_exceeded'     => ['dashicons-clock',      '#dba617', __('Rate limit', 'userspn')],
      'login_success'           => ['dashicons-yes-alt',    '#00a32a', __('Login', 'userspn')],
      'login_failed'            => ['dashicons-lock',       '#d63638', __('Login Failed', 'userspn')],
      'logout'                  => ['dashicons-migrate',    '#72aee6', __('Logout', 'userspn')],
      'user_registered'         => ['dashicons-admin-users','#00a32a', __('Registered', 'userspn')],
      'user_deleted'            => ['dashicons-trash',      '#d63638', __('Deleted', 'userspn')],
      'profile_updated'         => ['dashicons-edit',       '#72aee6', __('Updated', 'userspn')],
      'role_changed'            => ['dashicons-groups',     '#dba617', __('Role Changed', 'userspn')],
      'password_changed'        => ['dashicons-lock',       '#72aee6', __('Password', 'userspn')],
      '2fa_enabled'             => ['dashicons-shield',     '#00a32a', __('2FA On', 'userspn')],
      '2fa_disabled'            => ['dashicons-shield',     '#dba617', __('2FA Off', 'userspn')],
      'settings_changed'        => ['dashicons-admin-settings','#72aee6', __('Settings', 'userspn')],
      'session_revoked'         => ['dashicons-dismiss',    '#dba617', __('Session', 'userspn')],
      'passkey_registered'      => ['dashicons-admin-network','#00a32a', __('Passkey', 'userspn')],
      'passkey_deleted'         => ['dashicons-admin-network','#d63638', __('Passkey', 'userspn')],
    ];
    $default_event = ['dashicons-marker', '#787c82', __('Event', 'userspn')];

    ?>
    <style>
      .userspn-sl-wrap { max-width: 1200px; margin: 30px auto; padding: 0 20px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
      .userspn-sl-header { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
      .userspn-sl-header h1 { margin: 0; font-size: 23px; font-weight: 600; color: #1d2327; }
      .userspn-sl-header .dashicons { font-size: 28px; width: 28px; height: 28px; color: #3f51b5; }

      .userspn-sl-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
      .userspn-sl-stat { border-radius: 12px; padding: 24px 20px; text-align: center; transition: all 0.3s ease; color: #fff; border: none; }
      .userspn-sl-stat:hover { transform: translateY(-2px); box-shadow: 0 4px 16px rgba(0,0,0,0.18); }
      .userspn-sl-stat-total { background: linear-gradient(135deg, #3f51b5 0%, #5c6bc0 100%); }
      .userspn-sl-stat-open { background: linear-gradient(135deg, #c62828 0%, #e53935 100%); }
      .userspn-sl-stat-blocked { background: linear-gradient(135deg, #e65100 0%, #f57c00 100%); }
      .userspn-sl-stat-success { background: linear-gradient(135deg, #2e7d32 0%, #43a047 100%); }
      .userspn-sl-stat-value { font-size: 42px; font-weight: 800; line-height: 1; }
      .userspn-sl-stat-label { font-size: 13px; text-transform: uppercase; letter-spacing: 0.6px; margin-top: 8px; opacity: 0.85; }

      .userspn-sl-toolbar { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 12px 16px; }
      .userspn-sl-toolbar .dashicons { color: #787c82; }
      .userspn-sl-filter { border: 1px solid #ddd; border-radius: 4px; padding: 4px 8px; font-size: 13px; }

      .userspn-sl-table-wrap { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden; }
      .userspn-sl-table { width: 100%; border-collapse: collapse; font-size: 13px; }
      .userspn-sl-table thead th { background: #f6f7f7; padding: 10px 14px; text-align: left; font-weight: 600; color: #1d2327; border-bottom: 1px solid #e0e0e0; font-size: 12px; text-transform: uppercase; letter-spacing: 0.3px; white-space: nowrap; }
      .userspn-sl-table tbody tr { border-bottom: 1px solid #f0f0f1; transition: background 0.15s; }
      .userspn-sl-table tbody tr:last-child { border-bottom: none; }
      .userspn-sl-table tbody tr:hover { background: #f6f7f7; }
      .userspn-sl-table tbody td { padding: 12px 14px; vertical-align: top; color: #50575e; }

      .userspn-sl-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; white-space: nowrap; line-height: 1.5; }
      .userspn-sl-badge .dashicons { font-size: 14px; width: 14px; height: 14px; }

      .userspn-sl-event-name { display: block; font-size: 11px; color: #787c82; margin-top: 2px; font-family: monospace; }

      .userspn-sl-email { font-weight: 500; color: #2271b1; }
      .userspn-sl-ip { font-family: monospace; font-size: 12px; color: #787c82; }
      .userspn-sl-date { white-space: nowrap; font-size: 12px; }
      .userspn-sl-date-time { display: block; color: #787c82; font-size: 11px; }

      .userspn-sl-msg { max-width: 260px; line-height: 1.4; }
      .userspn-sl-data-toggle { background: none; border: 1px solid #ddd; border-radius: 4px; padding: 2px 8px; font-size: 11px; color: #2271b1; cursor: pointer; display: inline-flex; align-items: center; gap: 3px; }
      .userspn-sl-data-toggle:hover { background: #f0f6fc; border-color: #2271b1; }
      .userspn-sl-data-toggle .dashicons { font-size: 14px; width: 14px; height: 14px; transition: transform 0.2s; }
      .userspn-sl-data-toggle.open .dashicons { transform: rotate(180deg); }
      .userspn-sl-data-content { display: none; margin-top: 8px; background: #f6f7f7; border-radius: 4px; padding: 8px 10px; font-family: monospace; font-size: 11px; line-height: 1.6; white-space: pre-wrap; word-break: break-all; max-width: 300px; }
      .userspn-sl-data-content.open { display: block; }

      .userspn-sl-status-open { display: inline-flex; align-items: center; gap: 4px; color: #d63638; font-weight: 600; font-size: 12px; }
      .userspn-sl-status-open::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: #d63638; display: inline-block; }
      .userspn-sl-status-resolved { display: inline-flex; align-items: center; gap: 4px; color: #00a32a; font-weight: 600; font-size: 12px; }
      .userspn-sl-status-resolved::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: #00a32a; display: inline-block; }

      .userspn-sl-btn-resolve { background: #f6f7f7; border: 1px solid #ddd; border-radius: 4px; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #2271b1; transition: all 0.15s; display: inline-flex; align-items: center; gap: 4px; }
      .userspn-sl-btn-resolve:hover { background: #2271b1; color: #fff; border-color: #2271b1; }
      .userspn-sl-btn-resolve .dashicons { font-size: 16px; width: 16px; height: 16px; }

      .userspn-sl-btn-danger { background: #fff; border: 1px solid #d63638; border-radius: 4px; padding: 6px 14px; font-size: 13px; cursor: pointer; color: #d63638; transition: all 0.15s; display: inline-flex; align-items: center; gap: 6px; }
      .userspn-sl-btn-danger:hover { background: #d63638; color: #fff; }
      .userspn-sl-btn-danger .dashicons { font-size: 16px; width: 16px; height: 16px; }

      .userspn-sl-empty { text-align: center; padding: 60px 20px; color: #787c82; }
      .userspn-sl-empty .dashicons { font-size: 48px; width: 48px; height: 48px; color: #ddd; display: block; margin: 0 auto 12px; }

      @media (max-width: 782px) {
        .userspn-sl-stats { grid-template-columns: repeat(2, 1fr); }
        .userspn-sl-toolbar { flex-wrap: wrap; }
        .userspn-sl-toolbar .userspn-sl-filter { flex: 1 1 100%; }
        .userspn-sl-toolbar .userspn-sl-btn-danger { flex: 1 1 100%; justify-content: center; }
        .userspn-sl-table-wrap { overflow-x: auto; }
      }
    </style>

    <div class="userspn-sl-wrap">
      <div class="userspn-sl-header">
        <span class="dashicons dashicons-shield-alt"></span>
        <h1><?php esc_html_e('Security Logs', 'userspn'); ?></h1>
      </div>

      <?php if (!$table_exists): ?>
        <div style="background:#fef0f0;border:1px solid #d63638;border-radius:8px;padding:16px;color:#d63638;">
          <span class="dashicons dashicons-warning" style="margin-right:6px;"></span>
          <?php esc_html_e('Security logs table not found. Please deactivate and reactivate the plugin to create it.', 'userspn'); ?>
        </div>
        <?php return; ?>
      <?php endif; ?>

      <!-- Stats widgets -->
      <div class="userspn-sl-stats">
        <div class="userspn-sl-stat userspn-sl-stat-total">
          <div class="userspn-sl-stat-value"><?php echo esc_html($stats['total']); ?></div>
          <div class="userspn-sl-stat-label"><?php esc_html_e('Total events', 'userspn'); ?></div>
        </div>
        <div class="userspn-sl-stat userspn-sl-stat-open">
          <div class="userspn-sl-stat-value"><?php echo esc_html($stats['open']); ?></div>
          <div class="userspn-sl-stat-label"><?php esc_html_e('Open', 'userspn'); ?></div>
        </div>
        <div class="userspn-sl-stat userspn-sl-stat-blocked">
          <div class="userspn-sl-stat-value"><?php echo esc_html($stats['blocked']); ?></div>
          <div class="userspn-sl-stat-label"><?php esc_html_e('Blocked / Errors', 'userspn'); ?></div>
        </div>
        <div class="userspn-sl-stat userspn-sl-stat-success">
          <div class="userspn-sl-stat-value"><?php echo esc_html($stats['success']); ?></div>
          <div class="userspn-sl-stat-label"><?php esc_html_e('Successful', 'userspn'); ?></div>
        </div>
      </div>

      <!-- Toolbar -->
      <div class="userspn-sl-toolbar">
        <select id="userspn-sl-filter-event" class="userspn-sl-filter" aria-label="<?php esc_attr_e( 'Filter by event', 'userspn' ); ?>">
          <option value=""><?php esc_html_e('All events', 'userspn'); ?></option>
          <?php
          $unique_events = [];
          foreach ($logs as $log) {
            if (!in_array($log->event, $unique_events, true)) {
              $unique_events[] = $log->event;
            }
          }
          foreach ($unique_events as $evt): ?>
            <option value="<?php echo esc_attr($evt); ?>"><?php echo esc_html($evt); ?></option>
          <?php endforeach; ?>
        </select>

        <select id="userspn-sl-filter-status" class="userspn-sl-filter" aria-label="<?php esc_attr_e( 'Filter by status', 'userspn' ); ?>">
          <option value=""><?php esc_html_e('All statuses', 'userspn'); ?></option>
          <option value="open"><?php esc_html_e('Open', 'userspn'); ?></option>
          <option value="resolved"><?php esc_html_e('Resolved', 'userspn'); ?></option>
        </select>

        <input type="text" id="userspn-sl-filter-user" class="userspn-sl-filter" aria-label="<?php esc_attr_e( 'Filter by user ID', 'userspn' ); ?>" placeholder="<?php esc_attr_e('Filter by user ID...', 'userspn'); ?>" style="width:130px;">
        <input type="text" id="userspn-sl-filter-ip" class="userspn-sl-filter" aria-label="<?php esc_attr_e( 'Filter by IP', 'userspn' ); ?>" placeholder="<?php esc_attr_e('Filter by IP...', 'userspn'); ?>" style="width:130px;">
        <input type="date" id="userspn-sl-filter-date" class="userspn-sl-filter" title="<?php esc_attr_e('Filter by date', 'userspn'); ?>">

        <div style="flex:1;"></div>

        <button type="button" id="userspn-logs-delete-old" class="userspn-sl-btn-danger">
          
          <?php esc_html_e('Delete logs older than 30 days', 'userspn'); ?>
        </button>
      </div>

      <!-- Table -->
      <div class="userspn-sl-table-wrap">
        <table class="userspn-sl-table" id="userspn-security-logs-table">
          <thead>
            <tr>
              <th><?php esc_html_e('Date', 'userspn'); ?></th>
              <th><?php esc_html_e('User', 'userspn'); ?></th>
              <th><?php esc_html_e('Event', 'userspn'); ?></th>
              <th><?php esc_html_e('Email', 'userspn'); ?></th>
              <th><?php esc_html_e('IP', 'userspn'); ?></th>
              <th><?php esc_html_e('Message', 'userspn'); ?></th>
              <th><?php esc_html_e('Details', 'userspn'); ?></th>
              <th><?php esc_html_e('Status', 'userspn'); ?></th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($logs)): ?>
              <?php foreach ($logs as $log):
                $evt = isset($event_config[$log->event]) ? $event_config[$log->event] : $default_event;
                $badge_bg = $evt[1] . '15';
              ?>
                <?php
                  $log_user_id = isset($log->user_id) ? intval($log->user_id) : 0;
                  $log_date_str = wp_date('Y-m-d', strtotime($log->created_at));
                ?>
                <tr id="userspn-log-row-<?php echo esc_attr($log->id); ?>"
                    data-event="<?php echo esc_attr($log->event); ?>"
                    data-status="<?php echo $log->resolved ? 'resolved' : 'open'; ?>"
                    data-user-id="<?php echo esc_attr($log_user_id); ?>"
                    data-ip="<?php echo esc_attr($log->ip_address); ?>"
                    data-date="<?php echo esc_attr($log_date_str); ?>">
                  <td class="userspn-sl-date">
                    <?php
                      $dt = strtotime($log->created_at);
                      echo esc_html(wp_date('M j, Y', $dt));
                    ?>
                    <span class="userspn-sl-date-time"><?php echo esc_html(wp_date('H:i:s', $dt)); ?></span>
                  </td>
                  <td>
                    <?php if ($log_user_id > 0):
                      $log_user_data = get_userdata($log_user_id);
                    ?>
                      <a href="<?php echo esc_url(get_edit_user_link($log_user_id)); ?>" style="font-weight:500;color:#2271b1;">
                        <?php echo esc_html($log_user_data ? $log_user_data->display_name : '#' . $log_user_id); ?>
                      </a>
                      <span style="display:block;font-size:11px;color:#787c82;">ID: <?php echo esc_html($log_user_id); ?></span>
                    <?php else: ?>
                      <span style="color:#ccc;">&mdash;</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="userspn-sl-badge" style="background:<?php echo esc_attr($badge_bg); ?>;color:<?php echo esc_attr($evt[1]); ?>;">
                      <span class="dashicons <?php echo esc_attr($evt[0]); ?>"></span>
                      <?php echo esc_html($evt[2]); ?>
                    </span>
                    <span class="userspn-sl-event-name"><?php echo esc_html($log->event); ?></span>
                  </td>
                  <td>
                    <?php if (!empty($log->email)): ?>
                      <span class="userspn-sl-email"><?php echo esc_html($log->email); ?></span>
                    <?php else: ?>
                      <span style="color:#ccc;">&mdash;</span>
                    <?php endif; ?>
                  </td>
                  <td><span class="userspn-sl-ip"><?php echo esc_html($log->ip_address); ?></span></td>
                  <td class="userspn-sl-msg"><?php echo esc_html($log->message); ?></td>
                  <td>
                    <?php
                      $decoded = json_decode($log->data, true);
                      if (is_array($decoded) && !empty($decoded)):
                    ?>
                      <button type="button" class="userspn-sl-data-toggle" data-target="userspn-sl-data-<?php echo esc_attr($log->id); ?>">
                        <span class="dashicons dashicons-arrow-down-alt2"></span>
                        <?php echo esc_html(count($decoded)); ?> <?php esc_html_e('fields', 'userspn'); ?>
                      </button>
                      <div class="userspn-sl-data-content" id="userspn-sl-data-<?php echo esc_attr($log->id); ?>"><?php
                        foreach ($decoded as $k => $v) {
                          $val = is_array($v) ? wp_json_encode($v) : $v;
                          echo esc_html($k) . ': ' . esc_html($val) . "\n";
                        }
                      ?></div>
                    <?php else: ?>
                      <span style="color:#ccc;">&mdash;</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($log->resolved): ?>
                      <span class="userspn-sl-status-resolved"><?php esc_html_e('Resolved', 'userspn'); ?></span>
                    <?php else: ?>
                      <span class="userspn-sl-status-open"><?php esc_html_e('Open', 'userspn'); ?></span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (!$log->resolved): ?>
                      <button type="button" class="userspn-sl-btn-resolve userspn-log-resolve" data-id="<?php echo esc_attr($log->id); ?>">
                        
                        <?php esc_html_e('Resolve', 'userspn'); ?>
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="8">
                  <div class="userspn-sl-empty">
                    <span class="dashicons dashicons-shield-alt"></span>
                    <p><?php esc_html_e('No security logs found. All clear!', 'userspn'); ?></p>
                    <p><a href="<?php echo esc_url(admin_url('admin.php?page=userspn_options')); ?>"><?php esc_html_e('Review security settings', 'userspn'); ?></a></p>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <script>
    jQuery(function($) {
      // Toggle data details
      $(document).on('click', '.userspn-sl-data-toggle', function() {
        var target = $('#' + $(this).data('target'));
        $(this).toggleClass('open');
        target.toggleClass('open');
      });

      // Filter by event
      function userspnFilterLogs() {
        var eventFilter = $('#userspn-sl-filter-event').val();
        var statusFilter = $('#userspn-sl-filter-status').val();
        var userFilter = $('#userspn-sl-filter-user').val().trim();
        var ipFilter = $('#userspn-sl-filter-ip').val().trim().toLowerCase();
        var dateFilter = $('#userspn-sl-filter-date').val();
        $('#userspn-security-logs-table tbody tr').each(function() {
          var row = $(this);
          var showEvent = !eventFilter || row.data('event') === eventFilter;
          var showStatus = !statusFilter || row.data('status') === statusFilter;
          var showUser = !userFilter || String(row.data('user-id')) === userFilter;
          var showIp = !ipFilter || (row.data('ip') || '').toLowerCase().indexOf(ipFilter) !== -1;
          var showDate = !dateFilter || row.data('date') === dateFilter;
          row.toggle(showEvent && showStatus && showUser && showIp && showDate);
        });
      }
      $('#userspn-sl-filter-event, #userspn-sl-filter-status').on('change', userspnFilterLogs);
      $('#userspn-sl-filter-user, #userspn-sl-filter-ip').on('input', userspnFilterLogs);
      $('#userspn-sl-filter-date').on('change', userspnFilterLogs);

      // Resolve a log entry
      $(document).on('click', '.userspn-log-resolve', function() {
        var btn = $(this);
        var logId = btn.data('id');
        btn.prop('disabled', true).find('.dashicons').removeClass('dashicons-saved').addClass('dashicons-update');

        $.post(ajaxurl, {
          action: 'userspn_ajax',
          userspn_ajax_type: 'userspn_security_log_resolve',
          userspn_ajax_nonce: '<?php echo esc_js(wp_create_nonce('userspn-nonce')); ?>',
          log_id: logId
        }, function(response) {
          try {
            var data = typeof response === 'string' ? JSON.parse(response) : response;
            if (data.error_key === '') {
              var row = $('#userspn-log-row-' + logId);
              row.data('status', 'resolved');
              row.find('.userspn-sl-status-open').replaceWith('<span class="userspn-sl-status-resolved"><?php echo esc_js(__('Resolved', 'userspn')); ?></span>');
              btn.fadeOut(200, function() { $(this).remove(); });
            } else {
              btn.prop('disabled', false).find('.dashicons').removeClass('dashicons-update').addClass('dashicons-saved');
            }
          } catch(e) {
            btn.prop('disabled', false).find('.dashicons').removeClass('dashicons-update').addClass('dashicons-saved');
          }
        });
      });

      // Delete old logs
      $('#userspn-logs-delete-old').on('click', function() {
        if (!confirm('<?php echo esc_js(__('Are you sure you want to delete logs older than 30 days?', 'userspn')); ?>')) return;

        var btn = $(this);
        btn.prop('disabled', true);

        $.post(ajaxurl, {
          action: 'userspn_ajax',
          userspn_ajax_type: 'userspn_security_log_delete_old',
          userspn_ajax_nonce: '<?php echo esc_js(wp_create_nonce('userspn-nonce')); ?>',
          days: 30
        }, function(response) {
          try {
            var data = typeof response === 'string' ? JSON.parse(response) : response;
            if (data.error_key === '') {
              location.reload();
            } else {
              btn.prop('disabled', false);
            }
          } catch(e) {
            btn.prop('disabled', false);
          }
        });
      });
    });
    </script>
    <?php
  }

  public function get_userspn_users_last_week($period = 'week')
  {
    $period_after = [
      'day'   => '1 day ago',
      'week'  => '1 week ago',
      'month' => '1 month ago',
      'year'  => '1 year ago',
    ];

    $args = [
      'fields' => ['ID', 'user_login', 'user_email', 'user_registered'],
    ];
    if ($period !== 'all' && isset($period_after[$period])) {
      $args['date_query'] = [
        [
          'after' => $period_after[$period],
        ],
      ];
    }
    $users = get_users($args);
    $auto_login_on = get_option('userspn_auto_login') === 'on';
    $user_functions = $auto_login_on ? new USERSPN_Functions_User() : null;
    $html = '';
    if (!empty($users)) {
      $html .= '<table class="userspn-analytics-table">';
      $html .= '<thead><tr>';
      $html .= '<th>' . esc_html__('User', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Email', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Registration data', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Actions', 'userspn') . '</th>';
      $html .= '</tr></thead><tbody>';
      foreach ($users as $user) {
        $edit_url = admin_url('user-edit.php?user_id=' . $user->ID);
        $html .= '<tr>';
        $html .= '<td><a href="' . esc_url($edit_url) . '" target="_blank" class="userspn-analytics-link">';
        $html .= '';
        $html .= esc_html($user->user_login);
        $html .= '</a></td>';
        $html .= '<td><a href="mailto:' . esc_attr($user->user_email) . '" class="userspn-analytics-link">';
        $html .= '';
        $html .= esc_html($user->user_email);
        $html .= '</a></td>';
        $html .= '<td>';

        // Get registration page
        $registration_page = get_user_meta($user->ID, 'userspn_registration_page', true);

        if (!empty($registration_page)) {
          $parsed_url = wp_parse_url($registration_page);
          $display_url = isset($parsed_url['path']) ? $parsed_url['path'] : '/';

          if (isset($parsed_url['query'])) {
            $display_url .= '?' . $parsed_url['query'];
          }

          $html .= '<div style="margin-bottom: 4px;">';
          $html .= '<i class="material-icons-outlined userspn-analytics-icon" style="font-size: 14px; vertical-align: middle;">link</i>';
          $html .= '<span style="font-size: 11px; color: #666;" title="' . esc_attr($registration_page) . '">';
          $html .= esc_html($display_url);
          $html .= '</span>';
          $html .= '</div>';
        }

        // Registration date
        $html .= '<div>';
        $html .= '<i class="material-icons-outlined userspn-analytics-icon" style="font-size: 14px; vertical-align: middle;">calendar_today</i>';
        $html .= '<span style="font-size: 11px;">';
        $html .= esc_html(date_i18n(get_option('date_format') . ' H:i', strtotime($user->user_registered)));
        $html .= '</span>';
        $html .= '</div>';

        $html .= '</td>';
        $html .= '<td class="userspn-analytics-actions">';
        $html .= '<a href="' . esc_url($edit_url) . '" target="_blank" class="userspn-tooltip" title="' . esc_attr__('Edit profile', 'userspn') . '">';
        $html .= '</a>';
        $html .= '<a href="mailto:' . esc_attr($user->user_email) . '" class="userspn-tooltip" title="' . esc_attr__('Send email', 'userspn') . '">';
        $html .= '</a>';
        if ($auto_login_on && !user_can($user->ID, 'administrator')) {
          $login_url = $user_functions->userspn_link_magic($user->ID, home_url());
          $html .= '<a href="' . esc_url($login_url) . '" target="_blank" class="userspn-tooltip" title="' . esc_attr__('Login as user', 'userspn') . '">';
          $html .= '</a>';
        }
        $html .= '</td>';
        $html .= '</tr>';
      }
      $html .= '</tbody></table>';
    } else {
      $html .= '<p class="userspn-analytics-empty"><i class="material-icons-outlined userspn-analytics-icon">info</i>' . esc_html__('There are no new users during this period', 'userspn') . ' <a href="' . esc_url(admin_url('admin.php?page=userspn_options')) . '">' . esc_html__('Set up registration', 'userspn') . '</a></p>';
    }
    return [
      'count' => count($users),
      'html' => $html,
    ];
  }

  public function get_userspn_newsletter_last_week($period = 'week')
  {
    $period_after = [
      'day'   => '1 day ago',
      'week'  => '1 week ago',
      'month' => '1 month ago',
      'year'  => '1 year ago',
    ];

    $args = [
      'meta_key' => 'userspn_newsletter_active',
      'meta_value' => '',
      'meta_compare' => '!=',
      'fields' => ['ID', 'user_login', 'user_email', 'user_registered'],
      'role__in' => ['userspn_newsletter_subscriber'],
    ];
    if ($period !== 'all' && isset($period_after[$period])) {
      $args['date_query'] = [
        [
          'after' => $period_after[$period],
          'column' => 'user_registered',
        ],
      ];
    }
    $users = get_users($args);
    $auto_login_on = get_option('userspn_auto_login') === 'on';
    $user_functions = $auto_login_on ? new USERSPN_Functions_User() : null;
    $html = '';
    if (!empty($users)) {
      $html .= '<table class="userspn-analytics-table">';
      $html .= '<thead><tr>';
      $html .= '<th>' . esc_html__('User', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Email', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Registration date', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Actions', 'userspn') . '</th>';
      $html .= '</tr></thead><tbody>';
      foreach ($users as $user) {
        $edit_url = admin_url('user-edit.php?user_id=' . $user->ID);
        $html .= '<tr>';
        $html .= '<td><a href="' . esc_url($edit_url) . '" target="_blank" class="userspn-analytics-link">';
        $html .= '';
        $html .= esc_html($user->user_login);
        $html .= '</a></td>';
        $html .= '<td><a href="mailto:' . esc_attr($user->user_email) . '" class="userspn-analytics-link">';
        $html .= '';
        $html .= esc_html($user->user_email);
        $html .= '</a></td>';
        $html .= '<td><i class="material-icons-outlined userspn-analytics-icon">calendar_today</i>';
        $html .= esc_html(date_i18n(get_option('date_format') . ' H:i', strtotime($user->user_registered)));
        $html .= '</td>';
        $html .= '<td class="userspn-analytics-actions">';
        $html .= '<a href="' . esc_url($edit_url) . '" target="_blank" class="userspn-tooltip" title="' . esc_attr__('Edit profile', 'userspn') . '">';
        $html .= '</a>';
        $html .= '<a href="mailto:' . esc_attr($user->user_email) . '" class="userspn-tooltip" title="' . esc_attr__('Send email', 'userspn') . '">';
        $html .= '</a>';
        if ($auto_login_on && !user_can($user->ID, 'administrator')) {
          $login_url = $user_functions->userspn_link_magic($user->ID, home_url());
          $html .= '<a href="' . esc_url($login_url) . '" target="_blank" class="userspn-tooltip" title="' . esc_attr__('Login as user', 'userspn') . '">';
          $html .= '</a>';
        }
        $html .= '</td>';
        $html .= '</tr>';
      }
      $html .= '</tbody></table>';
    } else {
      $html .= '<p class="userspn-analytics-empty"><i class="material-icons-outlined userspn-analytics-icon">info</i>' . esc_html__('There were no newsletter sign-ups during this period.', 'userspn') . ' <a href="' . esc_url(admin_url('admin.php?page=userspn_options')) . '">' . esc_html__('Configure the newsletter form', 'userspn') . '</a></p>';
    }
    return [
      'count' => count($users),
      'html' => $html,
    ];
  }

  public function get_userspn_last_logins($period = 'week')
  {
    $period_seconds = [
      'day'   => DAY_IN_SECONDS,
      'week'  => WEEK_IN_SECONDS,
      'month' => 30 * DAY_IN_SECONDS,
      'year'  => YEAR_IN_SECONDS,
    ];

    $args = [
      'meta_key' => 'userspn_user_last_login',
      'orderby' => 'meta_value_num',
      'order' => 'DESC',
      'fields' => ['ID', 'user_login', 'user_email'],
    ];
    if ($period !== 'all' && isset($period_seconds[$period])) {
      $timestamp_from = time() - $period_seconds[$period];
      $args['meta_query'] = [
        [
          'key' => 'userspn_user_last_login',
          'value' => $timestamp_from,
          'compare' => '>=',
          'type' => 'NUMERIC',
        ],
      ];
    }
    $users = get_users($args);
    $auto_login_on = get_option('userspn_auto_login') === 'on';
    $user_functions = $auto_login_on ? new USERSPN_Functions_User() : null;
    $html = '';
    $login_count = 0;
    if (!empty($users)) {
      $html .= '<table class="userspn-analytics-table">';
      $html .= '<thead><tr>';
      $html .= '<th>' . esc_html__('User', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Email', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Last login', 'userspn') . '</th>';
      $html .= '<th>' . esc_html__('Actions', 'userspn') . '</th>';
      $html .= '</tr></thead><tbody>';
      foreach ($users as $user) {
        $last_login = get_user_meta($user->ID, 'userspn_user_last_login', true);
        if (!empty($last_login)) {
          $login_count++;
          $edit_url = admin_url('user-edit.php?user_id=' . $user->ID);
          $html .= '<tr>';
          $html .= '<td><a href="' . esc_url($edit_url) . '" target="_blank" class="userspn-analytics-link">';
          $html .= '';
          $html .= esc_html($user->user_login);
          $html .= '</a></td>';
          $html .= '<td><a href="mailto:' . esc_attr($user->user_email) . '" class="userspn-analytics-link">';
          $html .= '';
          $html .= esc_html($user->user_email);
          $html .= '</a></td>';
          $html .= '<td><i class="material-icons-outlined userspn-analytics-icon">login</i>';
          $html .= esc_html(date_i18n(get_option('date_format') . ' H:i', intval($last_login)));
          $html .= '</td>';
          $html .= '<td class="userspn-analytics-actions">';
          $html .= '<a href="' . esc_url($edit_url) . '" target="_blank" class="userspn-tooltip" title="' . esc_attr__('Edit profile', 'userspn') . '">';
          $html .= '</a>';
          $html .= '<a href="mailto:' . esc_attr($user->user_email) . '" class="userspn-tooltip" title="' . esc_attr__('Send email', 'userspn') . '">';
          $html .= '</a>';
          if ($auto_login_on && !user_can($user->ID, 'administrator')) {
            $login_url = $user_functions->userspn_link_magic($user->ID, home_url());
            $html .= '<a href="' . esc_url($login_url) . '" target="_blank" class="userspn-tooltip" title="' . esc_attr__('Login as user', 'userspn') . '">';
            $html .= '</a>';
          }
          $html .= '</td>';
          $html .= '</tr>';
        }
      }
      $html .= '</tbody></table>';
    } else {
      $html .= '<p class="userspn-analytics-empty"><i class="material-icons-outlined userspn-analytics-icon">info</i>' . esc_html__('There are no access records for this period', 'userspn') . ' <a href="' . esc_url(wp_login_url()) . '" target="_blank" rel="noopener">' . esc_html__('Test your login', 'userspn') . '</a></p>';
    }
    return [
      'count' => $login_count ?: count($users),
      'html' => $html,
    ];
  }

  public function get_userspn_charts_data($period = 'month')
  {
    global $wpdb;

    $labels = [];
    $users_data = [];
    $newsletter_data = [];
    $logins_data = [];

    if ($period === 'day') {
      // Hourly grouping for 24 hours
      for ($i = 23; $i >= 0; $i--) {
        $hour_key = gmdate('Y-m-d H', strtotime("-$i hours"));
        $labels[] = date_i18n('H:i', strtotime("-$i hours"));
        $users_data[$hour_key] = 0;
        $newsletter_data[$hour_key] = 0;
        $logins_data[$hour_key] = 0;
      }

      $date_from = gmdate('Y-m-d H:i:s', strtotime('-1 day'));

      // Users per hour
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE_FORMAT(user_registered, '%%Y-%%m-%%d %%H') as reg_hour, COUNT(*) as total
         FROM {$wpdb->users}
         WHERE user_registered >= %s
         GROUP BY reg_hour",
        $date_from
      ));
      foreach ($results as $row) {
        if (isset($users_data[$row->reg_hour])) {
          $users_data[$row->reg_hour] = (int) $row->total;
        }
      }

      // Newsletter per hour
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE_FORMAT(u.user_registered, '%%Y-%%m-%%d %%H') as reg_hour, COUNT(*) as total
         FROM {$wpdb->users} u
         INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
         WHERE um.meta_key = %s
           AND um.meta_value LIKE %s
           AND u.user_registered >= %s
         GROUP BY reg_hour",
        $wpdb->prefix . 'capabilities',
        '%userspn_newsletter_subscriber%',
        $date_from
      ));
      foreach ($results as $row) {
        if (isset($newsletter_data[$row->reg_hour])) {
          $newsletter_data[$row->reg_hour] = (int) $row->total;
        }
      }

      // Logins per hour
      $timestamp_from = strtotime($date_from);
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE_FORMAT(FROM_UNIXTIME(CAST(meta_value AS UNSIGNED)), '%%Y-%%m-%%d %%H') as login_hour, COUNT(*) as total
         FROM {$wpdb->usermeta}
         WHERE meta_key = 'userspn_user_last_login'
           AND CAST(meta_value AS UNSIGNED) >= %d
         GROUP BY login_hour",
        $timestamp_from
      ));
      foreach ($results as $row) {
        if (isset($logins_data[$row->login_hour])) {
          $logins_data[$row->login_hour] = (int) $row->total;
        }
      }

    } elseif ($period === 'year' || $period === 'all') {
      // Monthly grouping
      if ($period === 'all') {
        $oldest_user = $wpdb->get_var("SELECT MIN(user_registered) FROM {$wpdb->users}");
        $start_date = $oldest_user ? gmdate('Y-m-01', strtotime($oldest_user)) : gmdate('Y-m-01', strtotime('-1 year'));
      } else {
        $start_date = gmdate('Y-m-01', strtotime('-1 year'));
      }

      $current = strtotime($start_date);
      $now = time();
      while ($current <= $now) {
        $month_key = gmdate('Y-m', $current);
        $labels[] = date_i18n('M Y', $current);
        $users_data[$month_key] = 0;
        $newsletter_data[$month_key] = 0;
        $logins_data[$month_key] = 0;
        $current = strtotime('+1 month', $current);
      }

      // Users per month
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE_FORMAT(user_registered, '%%Y-%%m') as reg_month, COUNT(*) as total
         FROM {$wpdb->users}
         WHERE user_registered >= %s
         GROUP BY reg_month",
        $start_date
      ));
      foreach ($results as $row) {
        if (isset($users_data[$row->reg_month])) {
          $users_data[$row->reg_month] = (int) $row->total;
        }
      }

      // Newsletter per month
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE_FORMAT(u.user_registered, '%%Y-%%m') as reg_month, COUNT(*) as total
         FROM {$wpdb->users} u
         INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
         WHERE um.meta_key = %s
           AND um.meta_value LIKE %s
           AND u.user_registered >= %s
         GROUP BY reg_month",
        $wpdb->prefix . 'capabilities',
        '%userspn_newsletter_subscriber%',
        $start_date
      ));
      foreach ($results as $row) {
        if (isset($newsletter_data[$row->reg_month])) {
          $newsletter_data[$row->reg_month] = (int) $row->total;
        }
      }

      // Logins per month
      $timestamp_from = strtotime($start_date);
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE_FORMAT(FROM_UNIXTIME(CAST(meta_value AS UNSIGNED)), '%%Y-%%m') as login_month, COUNT(*) as total
         FROM {$wpdb->usermeta}
         WHERE meta_key = 'userspn_user_last_login'
           AND CAST(meta_value AS UNSIGNED) >= %d
         GROUP BY login_month",
        $timestamp_from
      ));
      foreach ($results as $row) {
        if (isset($logins_data[$row->login_month])) {
          $logins_data[$row->login_month] = (int) $row->total;
        }
      }

    } else {
      // Daily grouping for week/month
      $days = ($period === 'week') ? 7 : 30;

      for ($i = $days - 1; $i >= 0; $i--) {
        $date = gmdate('Y-m-d', strtotime("-$i days"));
        $labels[] = date_i18n('d M', strtotime($date));
        $users_data[$date] = 0;
        $newsletter_data[$date] = 0;
        $logins_data[$date] = 0;
      }

      $date_from = gmdate('Y-m-d', strtotime("-$days days"));

      // New users per day
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE(user_registered) as reg_date, COUNT(*) as total
         FROM {$wpdb->users}
         WHERE user_registered >= %s
         GROUP BY DATE(user_registered)",
        $date_from
      ));
      foreach ($results as $row) {
        if (isset($users_data[$row->reg_date])) {
          $users_data[$row->reg_date] = (int) $row->total;
        }
      }

      // Newsletter subscribers per day
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE(u.user_registered) as reg_date, COUNT(*) as total
         FROM {$wpdb->users} u
         INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
         WHERE um.meta_key = %s
           AND um.meta_value LIKE %s
           AND u.user_registered >= %s
         GROUP BY DATE(u.user_registered)",
        $wpdb->prefix . 'capabilities',
        '%userspn_newsletter_subscriber%',
        $date_from
      ));
      foreach ($results as $row) {
        if (isset($newsletter_data[$row->reg_date])) {
          $newsletter_data[$row->reg_date] = (int) $row->total;
        }
      }

      // Logins per day
      $timestamp_from = strtotime($date_from);
      $results = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE(FROM_UNIXTIME(CAST(meta_value AS UNSIGNED))) as login_date, COUNT(*) as total
         FROM {$wpdb->usermeta}
         WHERE meta_key = 'userspn_user_last_login'
           AND CAST(meta_value AS UNSIGNED) >= %d
         GROUP BY login_date",
        $timestamp_from
      ));
      foreach ($results as $row) {
        if (isset($logins_data[$row->login_date])) {
          $logins_data[$row->login_date] = (int) $row->total;
        }
      }
    }

    return [
      'labels' => array_values($labels),
      'users' => array_values($users_data),
      'newsletter' => array_values($newsletter_data),
      'logins' => array_values($logins_data),
    ];
  }

  public function userspn_bytes_format($size, $precision = 2)
  {
    $base = log($size, 1024);
    $suffixes = ['B', 'KB', 'MB', 'GB', 'TB'];

    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
  }

  public function userspn_login_headerurl()
  {
    if (!empty(get_option('userspn_admin_page_logo_link'))) {
      return esc_url(get_option('userspn_admin_page_logo_link'));
    }
  }

  public function userspn_login_headertext()
  {
    if (!empty(get_option('userspn_admin_page_logo_link_text'))) {
      return esc_html(__('Powered by', 'userspn') . ' ' . get_option('userspn_admin_page_logo_link_text'));
    }
  }

  public function userspn_login_logo()
  {
    $userspn_admin_page_logo = get_option('userspn_admin_page_logo');
    if (!empty($userspn_admin_page_logo)) {
      $userspn_admin_page_logo_base_css = '#login h1 a{background-image:url(' . esc_url(wp_get_attachment_image_src($userspn_admin_page_logo, 'large')[0]) . ');width:' . esc_url(wp_get_attachment_image_src($userspn_admin_page_logo, 'large')[1]) . 'px;height:' . esc_url(wp_get_attachment_image_src($userspn_admin_page_logo, 'large')[2]) . 'px;background-repeat:no-repeat;max-width:300px;max-height:300px;background-size:contain;background-position:center center;}';

      wp_register_style('userspn-admin-page-logo-base-css', false, [], USERSPN_VERSION);
      wp_enqueue_style('userspn-admin-page-logo-base-css');
      wp_add_inline_style('userspn-admin-page-logo-base-css', $userspn_admin_page_logo_base_css);
    }

    $userspn_admin_page_logo_css = get_option('userspn_admin_page_logo_css');
    if (!empty($userspn_admin_page_logo_css)) {
      wp_register_style('userspn-admin-page-logo-css', false, [], USERSPN_VERSION);
      wp_enqueue_style('userspn-admin-page-logo-css');
      wp_add_inline_style('userspn-admin-page-logo-css', wp_strip_all_tags($userspn_admin_page_logo_css));
    }

    if (get_option('userspn_login_custom_style') === 'on') {
      wp_enqueue_style('userspn-login-custom-style', USERSPN_URL . 'assets/css/userspn-login-style.css', [], USERSPN_VERSION);

      // Inject CSS color variables so the login stylesheet can use them
      $color_vars = [
        'userspn_color_main'            => '#00aa44',
        'userspn_bg_color_main'         => '#00aa44',
        'userspn_border_color_main'     => '#00aa44',
        'userspn_color_main_alt'        => '#232323',
        'userspn_bg_color_main_alt'     => '#232323',
        'userspn_border_color_main_alt' => '#232323',
        'userspn_color_main_blue'       => '#6e6eff',
      ];

      $vars_css  = ':root {';
      foreach ($color_vars as $option_key => $default) {
        $value = get_option($option_key, $default);
        // Validate CSS color value (hex, rgb, hsl, named colors)
        if (!preg_match('/^(#[0-9a-fA-F]{3,8}|rgb\(|rgba\(|hsl\(|hsla\(|[a-zA-Z]+)/', $value)) {
          $value = $default;
        }
        $css_var = str_replace('userspn_', '--userspn-', str_replace('_', '-', $option_key));
        $vars_css .= $css_var . ':' . esc_attr($value) . ';';
      }
      $vars_css .= '}';

      wp_add_inline_style('userspn-login-custom-style', $vars_css);
    }
  }

  public function userspn_wp_before_admin_bar_render()
  {
    // Don't run if admin bar is disabled for current user
    if (!$this->userspn_should_show_admin_bar()) {
      return;
    }

    if (get_option('userspn_dashboard_logo') == 'on') {
      $userspn_admin_bar_render_css = '#wpadminbar #wp-admin-bar-wp-logo{background-color:#ffffff;}#wpadminbar #wp-admin-bar-wp-logo > .ab-item {padding:0 7px;background-image:url(' . esc_url(wp_get_attachment_image_src(get_option('userspn_admin_page_logo'), 'large')[0]) . ')!important;background-size:70%;background-color:#ffffff;background-position:center;background-repeat:no-repeat;opacity:0.8;} #wpadminbar #wp-admin-bar-wp-logo > .ab-item .ab-icon:before {content:" ";top:2px;}#wpadminbar #wp-admin-bar-wp-logo{background-color:#ffffff;}';

      wp_register_style('userspn-admin-bar-render-css', false, [], USERSPN_VERSION);
      wp_enqueue_style('userspn-admin-bar-render-css');
      wp_add_inline_style('userspn-admin-bar-render-css', $userspn_admin_bar_render_css);
    }
  }

  public function userspn_admin_bar_wp_menu($wp_admin_bar)
  {
    if (get_option('userspn_dashboard_logo_link') == 'on') {
      $wp_logo_node = $wp_admin_bar->get_node('wp-logo');

      $wp_logo_node->href = get_option('userspn_admin_page_logo_link');
      $wp_logo_node->meta['title'] = get_option('userspn_admin_page_logo_link_text');

      $wp_admin_bar->add_node($wp_logo_node);

      $wp_admin_bar->remove_menu('about');
      $wp_admin_bar->remove_menu('contribute');
      $wp_admin_bar->remove_menu('wporg');
      $wp_admin_bar->remove_menu('documentation');
      $wp_admin_bar->remove_menu('learn');
      $wp_admin_bar->remove_menu('support-forums');
      $wp_admin_bar->remove_menu('feedback');
    }
  }

  public function userspn_lostpassword_url($lostpassword_url, $redirect)
  {
    static $filtering = false;
    if ($filtering) {
      return $lostpassword_url;
    }
    $filtering = true;
    $nonce = wp_create_nonce('userspn-nonce');
    $result = add_query_arg('userspn_ajax_nopriv_nonce', $nonce, $lostpassword_url);
    $filtering = false;
    return $result;
  }

  public function userspn_add_nonce_to_lostpassword_form()
  {
    // Skip adding nonce to lost password form
    return;
  }

  /**
   * Check if admin bar should be shown for current user
   */
  private function userspn_should_show_admin_bar()
  {
    // Only run on front-end
    if (is_admin()) {
      return true;
    }

    // Check if admin bar removal is enabled
    if (get_option('userspn_admin_bar_removal') != 'on') {
      return true;
    }

    // Always allow administrators
    if (current_user_can('administrator')) {
      return true;
    }

    // Get current user and their roles
    $user = wp_get_current_user();
    if (!$user || !$user->exists()) {
      return false;
    }

    // Get allowed roles for admin bar
    $userspn_admin_bar_access_roles = get_option('userspn_admin_bar_access_roles') ?? [];

    // If no specific roles are set, hide admin bar for all non-administrators
    if (empty($userspn_admin_bar_access_roles)) {
      return false;
    }

    // Check if user has any of the allowed roles
    $user_roles = $user->roles;
    if (!is_array($user_roles)) {
      $user_roles = [];
    }

    return !empty(array_intersect($user_roles, $userspn_admin_bar_access_roles));
  }

  public function userspn_remove_admin_bar()
  {
    if (!$this->userspn_should_show_admin_bar()) {
      show_admin_bar(false);
    }
  }

  /**
   * Filter to control admin bar visibility
   */
  public function userspn_show_admin_bar_filter($show)
  {
    return $this->userspn_should_show_admin_bar() ? $show : false;
  }

  public function userspn_activated_plugin($plugin)
  {
    if ($plugin == 'userspn/userspn.php') {
      wp_safe_redirect(esc_url(admin_url('admin.php?page=userspn_options')));
      exit();
    }
  }

  /**
   * Add Settings link to plugin actions
   */
  public function userspn_add_settings_link($links)
  {
    $settings_link = '<a href="' . admin_url('admin.php?page=userspn_options') . '">' . __('Settings', 'userspn') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
  }

  /**
   * Get available navigation menus
   *
   * @return array
   */
  private function get_available_menus()
  {
    $menus = [];

    // Check if current theme is a block theme
    $is_block_theme = wp_is_block_theme();

    if ($is_block_theme) {
      // For block themes, get all navigation menus
      $nav_menus = wp_get_nav_menus();
      if (!empty($nav_menus)) {
        foreach ($nav_menus as $menu) {
          $menus[$menu->term_id] = $menu->name;
        }
      }
    } else {
      // For classic themes, use registered nav menus
      $registered_menus = get_registered_nav_menus();

      if (!empty($registered_menus)) {
        foreach ($registered_menus as $location => $description) {
          $menus[$location] = $description;
        }
      }

      // Add theme locations if no registered menus
      if (empty($menus)) {
        $theme_locations = get_nav_menu_locations();
        if (!empty($theme_locations)) {
          foreach ($theme_locations as $location => $menu_id) {
            $menu = wp_get_nav_menu_object($menu_id);
            if ($menu) {
              $menus[$location] = $menu->name;
            }
          }
        }
      }
    }

    // If still empty, add default options
    if (empty($menus)) {
      if ($is_block_theme) {
        $menus['default'] = __('Default Menu', 'userspn');
      } else {
        $menus['primary'] = __('Primary Menu', 'userspn');
        $menus['secondary'] = __('Secondary Menu', 'userspn');
        $menus['footer'] = __('Footer Menu', 'userspn');
      }
    }

    return $menus;
  }
}

/**
 * Add Settings link to plugin actions - standalone function
 */
function userspn_add_settings_link_standalone($links)
{
  $settings_link = '<a href="' . admin_url('admin.php?page=userspn_options') . '">' . __('Settings', 'userspn') . '</a>';
  array_unshift($links, $settings_link);
  return $links;
}