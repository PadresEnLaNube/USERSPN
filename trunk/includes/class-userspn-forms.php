<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Fired from activate() function.
 *
 * This class defines all post types necessary to run during the plugin's life cycle.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_Forms {
  // -- Lazy settings sections (AJAX on first open) -------------------------
  // userspn-lazy-settings-sections-20261222: opt-in mode used only by the
  // settings page, replicating the suite pattern (BasePN 1.1.15 and
  // siblings): when enabled, the wrapper renders each top-level
  // collapsible section as header + official Data loader and skips its
  // fields; the fields are rendered later, per section, by
  // userspn_render_settings_section() in reply to the
  // 'userspn_settings_section_load' AJAX action. Default off, so every
  // other form (frontend, popups, the profile fields editor) renders
  // exactly as before.
  public static $userspn_deferred_sections = false;
  public static $userspn_deferred_depth = 0;
  public static $userspn_deferred_top = 0;
  public static $userspn_deferred_current = '';
  public static $userspn_deferred_autoload = false;

  public static function userspn_set_deferred_sections($on) {
    self::$userspn_deferred_sections = (bool) $on;
    self::$userspn_deferred_depth = 0;
    self::$userspn_deferred_top = 0;
    self::$userspn_deferred_current = '';
    self::$userspn_deferred_autoload = false;
  }

  /**
   * Render only the fields of one top-level settings section (the slice
   * between its 'start' marker and its matching 'end', nested sections
   * included), with the normal wrapper machinery and saved values. The
   * section is matched by its 'id' when the start marker carries one and
   * by its options-array key otherwise (a few starts, e.g. "Profile
   * popup", only carry the key; the settings page loop copies the key
   * into 'id' before rendering, so both names address the same section).
   */
  public static function userspn_render_settings_section($options, $section_id) {
    $previous = self::$userspn_deferred_sections;
    self::$userspn_deferred_sections = false;
    $html = '';
    $depth = 0;
    $inside = false;
    $top = 0;
    $found = false;
    foreach ((array) $options as $userspn_option_key => $option) {
      if (!is_array($option)) {
        continue;
      }
      $marker = isset($option['section']) ? $option['section'] : '';
      if (!$inside) {
        if ($marker === 'start') {
          if ($depth === 0) {
            $top++;
            // The settings page emits the array key for id-less starts
            // (its loop copies the key into 'id' before rendering), so
            // the key is the canonical name here; the positional
            // 'userspn_auto_section_N' name the deferred builder falls
            // back to when no key was copied is accepted as an alias.
            $userspn_option_section_id = !empty($option['id']) ? $option['id'] : $userspn_option_key;
            if ($userspn_option_section_id === $section_id || 'userspn_auto_section_' . $top === $section_id) {
              $inside = true;
              $found = true;
              $depth = 1;
              continue;
            }
          } elseif ((!empty($option['id']) && $option['id'] === $section_id) || (empty($option['id']) && $userspn_option_key === $section_id)) {
            $inside = true;
            $found = true;
            $depth = 1;
            continue;
          }
          $depth++;
        } elseif ($marker === 'end' && $depth > 0) {
          $depth--;
        }
        continue;
      }
      if ($marker === 'start') {
        $depth++;
      } elseif ($marker === 'end') {
        $depth--;
        if ($depth === 0) {
          break;
        }
      }
      ob_start();
      $returned = self::userspn_input_wrapper_builder($option, 'option', 0, 0, 'half');
      $captured = ob_get_clean();
      $html .= $captured;
      if (is_string($returned)) {
        $html .= $returned;
      }
    }
    self::$userspn_deferred_sections = $previous;
    return $found ? $html : null;
  }

  /**
   * Plaform forms.
   *
   * @since    1.0.0
   */

  /**
   * Get the current value of a field based on its type and storage
   * 
   * @param string $field_id The field ID
   * @param string $userspn_type The type of field (user, post, option)
   * @param int $userspn_id The ID of the user/post/option
   * @param int $userspn_meta_array Whether the field is part of a meta array
   * @param int $userspn_array_index The index in the meta array
   * @param array $userspn_input The input array containing field configuration
   * @return mixed The current value of the field
   */
  // userspn-html-multi-selector-fix-20261220: html_multi rows are positional arrays per sibling field.
  // A stored value may be an array, a scalar (legacy/partial save) or a
  // nested array; rendering must always end up with one scalar per row,
  // never "Array to string conversion" inside the input.
  private static function userspn_scalar_value($value) {
    while (is_array($value)) {
      if (empty($value)) {
        return '';
      }
      $value = reset($value);
    }
    if (!is_scalar($value)) {
      return '';
    }
    // A previous render bug saved the PHP warning itself as the value;
    // never show or re-save it.
    if (is_string($value) && preg_match('/^(<br \/>)?(<b>)?Warning(<\/b>)?: Array to string conversion/', $value)) {
      return '';
    }
    return $value;
  }

  private static function userspn_html_multi_length($userspn_input, $userspn_type, $userspn_id = 0) {
    $length = 0;
    foreach ((array) ($userspn_input['html_multi_fields'] ?? []) as $field) {
      if (empty($field['id'])) {
        continue;
      }
      switch ($userspn_type) {
        case 'user':
          $stored = get_user_meta($userspn_id, $field['id'], true);
          break;
        case 'post':
          $stored = get_post_meta($userspn_id, $field['id'], true);
          break;
        default:
          $stored = get_option($field['id']);
          break;
      }
      if (is_array($stored)) {
        $length = max($length, count($stored));
      } elseif ($stored !== false && $stored !== null && $stored !== '') {
        $length = max($length, 1);
      }
    }
    return $length;
  }

  private static function userspn_get_field_value($field_id, $userspn_type, $userspn_id = 0, $userspn_meta_array = 0, $userspn_array_index = 0, $userspn_input = []) {
    $current_value = '';

    if ($userspn_meta_array) {
      switch ($userspn_type) {
        case 'user':
          $stored = get_user_meta($userspn_id, $field_id, true);
          break;
        case 'post':
          $stored = get_post_meta($userspn_id, $field_id, true);
          break;
        default:
          $stored = get_option($field_id);
          break;
      }
      // userspn-symbol-field-save-20261222: the AJAX save handlers
      // have always stored these values under sanitize_key(field
      // id), while this reader used the id verbatim; for field ids
      // with percent-encoded symbols (built from labels with
      // symbols or non-ASCII characters) the two never matched and
      // saved values never showed. When the verbatim key holds
      // nothing, fall back to the sanitized key the save writes.
      // Verbatim values (e.g. written by the CSV importer) keep
      // winning whenever they exist.
      if (($userspn_type === 'user' || $userspn_type === 'post') && ($stored === '' || $stored === false || $stored === [])) {
        $userspn_alt_key = sanitize_key($field_id);
        if ($userspn_alt_key !== $field_id) {
          $userspn_alt_stored = ($userspn_type === 'user') ? get_user_meta($userspn_id, $userspn_alt_key, true) : get_post_meta($userspn_id, $userspn_alt_key, true);
          if ($userspn_alt_stored !== '' && $userspn_alt_stored !== false && $userspn_alt_stored !== null && $userspn_alt_stored !== []) {
            $stored = $userspn_alt_stored;
          }
        }
      }
      if (is_array($stored) && array_key_exists($userspn_array_index, $stored)) {
        $current_value = self::userspn_scalar_value($stored[$userspn_array_index]);
      } elseif (is_scalar($stored) && (int) $userspn_array_index === 0) {
        $current_value = $stored;
      }
    } else {
      switch ($userspn_type) {
        case 'user':
          $current_value = get_user_meta($userspn_id, $field_id, true);
          break;
        case 'post':
          $current_value = get_post_meta($userspn_id, $field_id, true);
          break;
        case 'option':
          // P0: secret options are shown masked, never in plain text
          // (and never as their encrypted storage value).
          if (class_exists('USERSPN_Security') && USERSPN_Security::is_secret_option($field_id)) {
            $current_value = USERSPN_Security::mask_secret(USERSPN_Security::get_secret_option($field_id));
          } else {
            $current_value = get_option($field_id);
          }
          break;
      }
      // userspn-symbol-field-save-20261222: same fallback as the
      // meta-array branch above — when the verbatim user/post key
      // holds nothing, read the sanitize_key() key the AJAX save
      // handlers write. Option fields are untouched (their ids are
      // option names, not label-derived field ids).
      if (($userspn_type === 'user' || $userspn_type === 'post') && ($current_value === '' || $current_value === false)) {
        $userspn_alt_key = sanitize_key($field_id);
        if ($userspn_alt_key !== $field_id) {
          $userspn_alt_value = ($userspn_type === 'user') ? get_user_meta($userspn_id, $userspn_alt_key, true) : get_post_meta($userspn_id, $userspn_alt_key, true);
          if ($userspn_alt_value !== '' && $userspn_alt_value !== false && $userspn_alt_value !== null && $userspn_alt_value !== []) {
            $current_value = $userspn_alt_value;
          }
        }
      }
    }

    // If no value is found and there's a default value in the input config, use it
    // BUT NOT for checkboxes in multiple fields, as empty string and 'off' are valid states (unchecked)
    if ($current_value === false && !empty($userspn_input['value'])) {
      // For checkboxes in multiple fields, don't override empty values or 'off' with default
      if (!($userspn_meta_array && isset($userspn_input['type']) && $userspn_input['type'] === 'checkbox')) {
        $current_value = $userspn_input['value'];
      }
    }
    
    $is_multi_select = (($userspn_input['input'] ?? '') === 'select' && !empty($userspn_input['multiple']));
    if (is_array($current_value) && !$is_multi_select) {
      $current_value = self::userspn_scalar_value($current_value);
    }

    // For checkboxes in multiple fields, normalize 'off' to empty string for display
    if ($userspn_meta_array && isset($userspn_input['type']) && $userspn_input['type'] === 'checkbox' && $current_value === 'off') {
      $current_value = '';
    }

    return $current_value;
  }

  public static function userspn_input_editor_builder($input_array) {
    $post_id = get_the_ID();
    ?>      
      <div class="userspn-toggle-wrapper userspn-mb-10 <?php echo esc_attr($input_array['id']); ?>">
        <?php // userspn-field-drag-order-20261222, handle moved out of the toggle in 1.1.131: drag handle to reorder the fields of the list (jQuery UI sortable in userspn-input-editor-builder.js, the same pattern as the select options builder). The handle is a <span>, not an <i>: the .userspn-toggle click handler rewrites the text of every <i> inside the header (the add/clear icon) and would erase the drag_handle ligature. It also lives OUTSIDE the .userspn-toggle anchor, as first child of the wrapper: the suite "text buttons carry no icons" rule in userspn.css hides every material icon that is a direct child of a -btn anchor without a title/aria-label of its own, and the toggle anchor has neither, so inside the anchor the handle was born hidden (display:none !important) even though the span itself carries a title. As a child of the wrapper it is positioned over the header by the .userspn-user-register-fields-edition rules in userspn.css, and its clicks no longer reach the toggle (the editor script still stops them, as a second line of defence), so dragging never opens or closes the field editor. ?>
        <span class="material-icons-outlined userspn-cursor-move userspn-field-sorting userspn-tooltip" title="<?php esc_html_e('Order element', 'userspn'); ?>">drag_handle</span>
        <a href="#" class="userspn-btn userspn-toggle userspn-text-align-left userspn-width-100-percent"><span class="userspn-input-name-span"><?php echo !empty($input_array['label']) ? esc_html($input_array['label']) : esc_html(__('New field', 'userspn')); ?></span> <i class="material-icons-outlined userspn-float-right userspn-cursor-pointer">add</i></a>

        <div class="userspn-content userspn-toggle-content userspn-mb-20 userspn-pl-20 userspn-display-none-soft">
          <ul id="<?php echo esc_attr($input_array['id']); ?>" class="userspn-input-editor-builder-ul userspn-list-style-none">
            <li>
              <label class="userspn-display-block" for="userspn-input-name"><?php esc_html_e('Input name', 'userspn'); ?></label>
              <input type="text" name="userspn-input-name" id="userspn-input-name" class="userspn-input userspn-input-name userspn-input userspn-width-100-percent" value="<?php echo !empty($input_array['label']) ? esc_html($input_array['label']) : esc_html(__('New field', 'userspn')); ?>" placeholder="<?php esc_html_e('Input name', 'userspn'); ?>" <?php echo ($input_array['form_type'] == 'option' && in_array($input_array['id'], ['first_name', 'last_name']) ? 'disabled=""' : '') ?>>
            </li>

            <li>
              <label class="userspn-display-block"><?php esc_html_e('Input type', 'userspn'); ?></label>
              <select aria-label="<?php esc_attr_e( 'Input type', 'userspn' ); ?>" class="userspn-select userspn-input-type userspn-select search-disabled userspn-cursor-pointer userspn-vertical-align-top userspn-width-100-percent" <?php echo ($input_array['form_type'] == 'option' && in_array($input_array['id'], ['first_name', 'last_name']) ? 'disabled=""' : '') ?>>
                <option value="" disabled=""><?php esc_html_e('Select type', 'userspn'); ?></option>
                <?php foreach (['input' => esc_html(__('Input', 'userspn')), 'select' => esc_html(__('Select', 'userspn')), 'textarea' => esc_html(__('Textarea', 'userspn')), ] as $global_key => $global_value): ?>
                  <option value="<?php echo esc_attr($global_key); ?>" <?php echo ($input_array['input'] == $global_key) ? 'selected=""' : ''; ?>><?php echo esc_html($global_value); ?></option>
                <?php endforeach ?>
              </select>
            </li>

            <li class="userspn-input-subtype">
              <label class="userspn-display-block"><?php esc_html_e('Input subtype', 'userspn'); ?></label>

              <select aria-label="<?php esc_attr_e( 'Input subtype', 'userspn' ); ?>" class="userspn-select userspn-input-subtype userspn-select search-disabled userspn-cursor-pointer userspn-vertical-align-top userspn-width-100-percent" <?php echo ($input_array['form_type'] == 'option' && in_array($input_array['id'], ['first_name', 'last_name']) ? 'disabled=""' : '') ?>>
                <option value="" disabled=""><?php esc_html_e('Select subtype', 'userspn'); ?></option>
                <?php foreach (['text' => esc_html(__('Text', 'userspn')), 'number' => esc_html(__('Number', 'userspn')), 'date' => esc_html(__('Date', 'userspn')),  'time' => esc_html(__('Time', 'userspn')),'url' => esc_html(__('Url', 'userspn')),  'email' => esc_html(__('Email', 'userspn')), 'password' => esc_html(__('Password', 'userspn')), ] as $global_key => $global_value): ?>
                  <option value="<?php echo esc_attr($global_key); ?>" <?php echo (!empty($input_array['type']) && $input_array['type'] == $global_key) ? 'selected=""' : ''; ?>><?php echo esc_attr($global_value); ?></option>
                <?php endforeach ?>
              </select>
            </li>

            <?php
            // userspn-number-min-max-decimals-20261222: number fields can
            // define a minimum, a maximum and whether decimals are
            // allowed. The row is only shown (by the editor script) when
            // the input subtype is "number". Empty min/max means "no
            // limit"; fields saved before this setting existed have no
            // 'decimals' key and keep allowing decimals, so the select
            // defaults to "Yes" when the key is not set.
            $userspn_number_decimals = !array_key_exists('decimals', $input_array) || filter_var($input_array['decimals'], FILTER_VALIDATE_BOOLEAN);
            ?>
            <li class="userspn-input-number-settings userspn-display-none-soft">
              <div class="userspn-mb-10">
                <label class="userspn-display-block"><?php esc_html_e('Minimum', 'userspn'); ?></label>
                <input type="number" step="any" class="userspn-input userspn-input-number-min userspn-width-100-percent" aria-label="<?php esc_attr_e( 'Minimum', 'userspn' ); ?>" value="<?php echo isset($input_array['min']) ? esc_attr($input_array['min']) : ''; ?>" placeholder="<?php esc_attr_e('No minimum', 'userspn'); ?>">
              </div>

              <div class="userspn-mb-10">
                <label class="userspn-display-block"><?php esc_html_e('Maximum', 'userspn'); ?></label>
                <input type="number" step="any" class="userspn-input userspn-input-number-max userspn-width-100-percent" aria-label="<?php esc_attr_e( 'Maximum', 'userspn' ); ?>" value="<?php echo isset($input_array['max']) ? esc_attr($input_array['max']) : ''; ?>" placeholder="<?php esc_attr_e('No maximum', 'userspn'); ?>">
              </div>

              <div>
                <label class="userspn-display-block"><?php esc_html_e('Allow decimals', 'userspn'); ?></label>
                <select aria-label="<?php esc_attr_e( 'Allow decimals', 'userspn' ); ?>" class="userspn-select userspn-input-number-decimals search-disabled userspn-cursor-pointer userspn-vertical-align-top userspn-width-100-percent">
                  <option value="false" <?php echo !$userspn_number_decimals ? 'selected=""' : ''; ?>><?php esc_html_e('No', 'userspn'); ?></option>
                  <option value="true" <?php echo $userspn_number_decimals ? 'selected=""' : ''; ?>><?php esc_html_e('Yes', 'userspn'); ?></option>
                </select>
              </div>
            </li>

            <li class="userspn-select-subtype userspn-display-none-soft">
              <label class="userspn-display-block"><?php esc_html_e('Selector subtype', 'userspn'); ?></label>

              <select aria-label="<?php esc_attr_e( 'Selector subtype', 'userspn' ); ?>" class="userspn-select userspn-select-subtype userspn-select search-disabled userspn-cursor-pointer userspn-vertical-align-top userspn-width-100-percent" <?php echo ($input_array['form_type'] == 'option' && in_array($input_array['id'], ['first_name', 'last_name']) ? 'disabled=""' : '') ?>>
                <option value="" disabled=""><?php esc_html_e('Select multiple', 'userspn'); ?></option>
                <?php foreach (['false' => esc_html(__('Simple selector', 'userspn')), 'true' => esc_html(__('Multiple selector', 'userspn')), ] as $global_key => $global_value): ?>
                  <option value="<?php echo esc_attr($global_key); ?>" <?php echo ((!empty($input_array['multiple']) && $input_array['multiple']) == $global_key) ? 'selected=""' : ''; ?>><?php echo esc_html($global_value); ?></option>
                <?php endforeach ?>
              </select>

              <?php
              // userspn-select-options-builder-20261221: the options are
              // edited one row per option (drag to reorder, move up/down
              // buttons, remove, add and paste list) instead of a raw
              // textarea. Options are stored as value => label pairs;
              // the builder only works with the labels, in order. The
              // hidden textarea below stays in sync with the rows and
              // keeps the save payload unchanged (one label per line).
              $userspn_builder_options = [];
              if (!empty($input_array['options']) && is_array($input_array['options'])) {
                $userspn_builder_options = array_values($input_array['options']);
              }
              if (empty($userspn_builder_options)) {
                $userspn_builder_options = [''];
              }
              ?>
              <div class="userspn-select-options-builder">
                <label class="userspn-display-block"><?php esc_html_e('Options', 'userspn'); ?></label>

                <div class="userspn-select-options-rows">
                  <?php foreach ($userspn_builder_options as $userspn_builder_option): ?>
                    <div class="userspn-select-option-row">
                      <i class="material-icons-outlined userspn-cursor-move userspn-select-option-sorting userspn-tooltip" title="<?php esc_html_e('Order option', 'userspn'); ?>">drag_handle</i>
                      <input type="text" class="userspn-input userspn-select-option-label" aria-label="<?php esc_attr_e( 'Option', 'userspn' ); ?>" value="<?php echo esc_attr($userspn_builder_option); ?>" placeholder="<?php esc_html_e('Option', 'userspn'); ?>">
                      <a href="#" class="userspn-select-option-move-up userspn-tooltip" title="<?php esc_html_e('Move up', 'userspn'); ?>" aria-label="<?php esc_attr_e('Move up', 'userspn'); ?>"><i class="material-icons-outlined userspn-cursor-pointer" aria-hidden="true">arrow_upward</i></a>
                      <a href="#" class="userspn-select-option-move-down userspn-tooltip" title="<?php esc_html_e('Move down', 'userspn'); ?>" aria-label="<?php esc_attr_e('Move down', 'userspn'); ?>"><i class="material-icons-outlined userspn-cursor-pointer" aria-hidden="true">arrow_downward</i></a>
                      <a href="#" class="userspn-select-option-remove userspn-tooltip" title="<?php esc_html_e('Remove option', 'userspn'); ?>" aria-label="<?php esc_attr_e('Remove option', 'userspn'); ?>"><i class="material-icons-outlined userspn-cursor-pointer" aria-hidden="true">remove</i></a>
                    </div>
                  <?php endforeach ?>
                </div>

                <p class="userspn-select-options-error userspn-display-none-soft" role="alert"></p>

                <div class="userspn-select-options-actions">
                  <a href="#" class="userspn-btn userspn-btn-mini userspn-select-option-add"><?php esc_html_e('Add option', 'userspn'); ?></a>
                  <a href="#" class="userspn-btn userspn-btn-mini userspn-popup-open userspn-select-options-paste-open" data-userspn-popup-id="userspn-select-options-paste-popup-<?php echo esc_attr($input_array['id']); ?>"><?php esc_html_e('Paste list', 'userspn'); ?></a>
                </div>

                <textarea class="userspn-select-options userspn-display-none-soft" name="userspn-select-options" aria-hidden="true" tabindex="-1"><?php echo !empty($input_array['options']) ? implode(PHP_EOL, array_map('esc_html', $input_array['options'])) : ''; ?></textarea>

                <?php // userspn-paste-popup-official-structure-20261222: full official popup structure (outer .userspn-popup + inner .userspn-popup-content), the same markup as every other popup of the plugin. Without the official classes the dialog did not get the popup z-index (2147483640) and stayed under the global popup overlay (2147483639), dimmed and unreachable; without .userspn-popup-content it also missed the card styling. The official close (x) button is rendered as static markup, like the template popups do: USERSPN_Popups.open() only injects it when the popup contains no .userspn-popup-close element, and the "Cancel" link below carries that class, so the injection was skipped and the dialog had no x. ?>
                <div id="userspn-select-options-paste-popup-<?php echo esc_attr($input_array['id']); ?>" class="userspn-popup userspn-select-options-paste-popup userspn-display-none-soft" role="dialog" aria-modal="true" aria-labelledby="userspn-select-options-paste-popup-<?php echo esc_attr($input_array['id']); ?>-title">
                  <button type="button" class="userspn-popup-close-wrapper" aria-label="Close"><i class="material-icons-outlined" aria-hidden="true">close</i></button>
                  <div class="userspn-popup-content userspn-p-30">
                    <h3 id="userspn-select-options-paste-popup-<?php echo esc_attr($input_array['id']); ?>-title"><?php esc_html_e('Paste options', 'userspn'); ?></h3>
                    <p><?php esc_html_e('Write or paste one option per line. If they come separated by commas in a single line, they will also be split.', 'userspn'); ?></p>

                    <textarea class="userspn-input userspn-select-options-paste-text userspn-width-100-percent" rows="6" aria-label="<?php esc_attr_e( 'Paste options', 'userspn' ); ?>" placeholder="<?php esc_html_e('One option per line', 'userspn'); ?>"></textarea>

                    <div class="userspn-display-table userspn-width-100-percent userspn-mb-300">
                      <div class="userspn-display-inline-table userspn-width-20-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                        <a href="#" class="userspn-popup-close userspn-text-decoration-none"><?php esc_html_e('Cancel', 'userspn'); ?></a>
                      </div>

                      <div class="userspn-display-inline-table userspn-width-40-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                        <a href="#" class="userspn-btn userspn-select-options-paste-add"><?php esc_html_e('Add to the current options', 'userspn'); ?></a>
                      </div>

                      <div class="userspn-display-inline-table userspn-width-40-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                        <a href="#" class="userspn-btn userspn-select-options-paste-replace"><?php esc_html_e('Replace the current options', 'userspn'); ?></a>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </li>

            <li>
              <label class="userspn-display-block" for="userspn-input-class"><?php esc_html_e('Input classes', 'userspn'); ?></label>
              <input type="text" name="userspn-input-class" id="userspn-input-class" class="userspn-input-class userspn-field userspn-input userspn-width-100-percent" value="<?php echo esc_attr($input_array['class']); ?>" placeholder="<?php esc_html_e('Classes separated by spaces', 'userspn'); ?>">
            </li>

            <li>
              <label class="userspn-display-block"><?php esc_html_e('Input required', 'userspn'); ?></label>
              <select aria-label="<?php esc_attr_e( 'Input required', 'userspn' ); ?>" class="userspn-input-required userspn-select search-disabled userspn-cursor-pointer userspn-vertical-align-top userspn-width-100-percent" <?php echo ($input_array['form_type'] == 'option' && in_array($input_array['id'], ['first_name', 'last_name']) ? 'disabled=""' : '') ?>>
                <option value="" disabled=""><?php esc_html_e('Select requirement', 'userspn'); ?></option>
                <option value="false" <?php echo $input_array['required'] == 'false' ? 'selected=""' : ''; ?>><?php esc_html_e('Not required', 'userspn'); ?></option>
                <option value="true" <?php echo $input_array['required'] == 'true' ? 'selected=""' : ''; ?>><?php esc_html_e('Required', 'userspn'); ?></option>
              </select>
            </li>

            <?php if (($input_array['form_type'] ?? '') === 'option' && class_exists('USERSPN_Functions_User')): ?>
              <?php $userspn_field_section = USERSPN_Functions_User::userspn_user_register_normalize_section_id($input_array['section'] ?? ''); ?>
              <li class="userspn-input-section">
                <label class="userspn-display-block"><?php esc_html_e('Section', 'userspn'); ?></label>
                <select aria-label="<?php esc_attr_e( 'Section', 'userspn' ); ?>" class="userspn-select userspn-input-section-select search-disabled userspn-cursor-pointer userspn-vertical-align-top userspn-width-100-percent">
                  <option value="<?php echo esc_attr(USERSPN_Functions_User::userspn_user_register_default_section_id()); ?>" <?php echo ($userspn_field_section === USERSPN_Functions_User::userspn_user_register_default_section_id()) ? 'selected=""' : ''; ?>><?php esc_html_e('General', 'userspn'); ?></option>
                  <?php foreach (USERSPN_Functions_User::userspn_user_register_get_sections() as $userspn_section_option): ?>
                    <option value="<?php echo esc_attr($userspn_section_option['id']); ?>" <?php echo ($userspn_field_section === $userspn_section_option['id']) ? 'selected=""' : ''; ?>><?php echo esc_html($userspn_section_option['label']); ?></option>
                  <?php endforeach ?>
                </select>
              </li>
            <?php endif ?>
          </ul>

          <div class="userspn-text-align-center">
            <div class="userspn-display-table userspn-width-100-percent">
              <?php if (!in_array($input_array['id'], ['first_name', 'last_name'])): ?>
                <div class="userspn-display-inline-table userspn-width-30-percent userspn-tablet-display-block userspn-tablet-width-100-percent">
                  <a href="#" class="userspn-popup-open userspn-input-editor-builder-btn-remove-open userspn-text-decoration-none" data-userspn-popup-id="userspn-input-editor-builder-btn-remove-popup-<?php echo esc_attr($input_array['id']); ?>"><?php esc_html_e('Remove field', 'userspn'); ?></a>

                  <?php // userspn-paste-popup-official-structure-20261222: same official popup structure as the paste dialog above (.userspn-popup + .userspn-popup-content); this confirmation dialog shared the same defect, including the missing official close (x) button, rendered here as static markup for the same reason as above. ?>
                  <div id="userspn-input-editor-builder-btn-remove-popup-<?php echo esc_attr($input_array['id']); ?>" data-userspn-input-id="<?php echo esc_attr($input_array['id']); ?>" data-userspn-input-type="<?php echo array_key_exists('form_type', $input_array) ? esc_attr($input_array['form_type']) : ''; ?>" data-userspn-meta="<?php echo array_key_exists('meta', $input_array) ? esc_attr($input_array['meta']) : ''; ?>" class="userspn-popup userspn-input-editor-builder-btn-remove-popup userspn-display-none-soft" role="dialog" aria-modal="true" aria-labelledby="userspn-input-editor-builder-btn-remove-popup-<?php echo esc_attr($input_array['id']); ?>-title">
                    <button type="button" class="userspn-popup-close-wrapper" aria-label="Close"><i class="material-icons-outlined" aria-hidden="true">close</i></button>
                    <div class="userspn-popup-content userspn-p-30">
                      <h3 id="userspn-input-editor-builder-btn-remove-popup-<?php echo esc_attr($input_array['id']); ?>-title"><?php esc_html_e('Remove field', 'userspn'); ?></h3>
                      <p><?php esc_html_e('The field will be removed. This action cannot be undone.', 'userspn'); ?></p>

                      <div class="userspn-display-table userspn-width-100-percent userspn-mb-300">
                        <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                          <a href="#" class="userspn-popup-close userspn-text-decoration-none"><?php esc_html_e('Cancel', 'userspn'); ?></a>
                        </div>

                        <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                          <a href="#" class="userspn-btn userspn-input-editor-builder-btn-remove userspn-pl-50 userspn-pr-50" data-userspn-post-id="<?php echo esc_attr($post_id); ?>"><?php esc_html_e('Remove', 'userspn'); ?></a>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="userspn-display-inline-table userspn-width-70-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-right">
                  <a href="#" class="userspn-btn userspn-input-editor-builder-btn-save userspn-pl-50 userspn-pr-50" data-userspn-post-id="<?php echo esc_attr($post_id); ?>"><?php esc_html_e('Save field', 'userspn'); ?></a>
                </div>
              <?php endif ?>
            </div>
          </div>
        </div>
      </div>
    <?php
  }

  private static function userspn_upload_icon_for($userspn_attachment_id) {
    $userspn_mime = (string) get_post_mime_type($userspn_attachment_id);
    if (strpos($userspn_mime, 'video/') === 0) {
      return 'movie';
    }
    if (strpos($userspn_mime, 'audio/') === 0) {
      return 'audiotrack';
    }
    if (strpos($userspn_mime, 'image/') === 0) {
      return 'image';
    }
    if ($userspn_mime === 'application/pdf') {
      return 'picture_as_pdf';
    }
    return 'insert_drive_file';
  }

  private static function userspn_upload_item_html($userspn_attachment_id, $userspn_type) {
    $userspn_attachment_id = (int) $userspn_attachment_id;
    if (!$userspn_attachment_id) {
      return '';
    }
    $userspn_name = get_the_title($userspn_attachment_id);
    $userspn_file = get_attached_file($userspn_attachment_id);
    if ($userspn_name === '' && $userspn_file) {
      $userspn_name = basename($userspn_file);
    }
    if ($userspn_name === '') {
      $userspn_name = basename((string) wp_get_attachment_url($userspn_attachment_id));
    }
    $userspn_size = '';
    if ($userspn_file && file_exists($userspn_file)) {
      $userspn_size = size_format(filesize($userspn_file));
    }
    /* translators: %s: File name. */
    $userspn_remove_label = sprintf(__('Remove %s', 'userspn'), $userspn_name);
    ob_start();
    ?>
      <div class="userspn-upload-item" data-userspn-upload-id="<?php echo esc_attr($userspn_attachment_id); ?>">
        <span class="userspn-upload-item-icon">
          <?php if ($userspn_type === 'image'): ?>
            <?php echo wp_get_attachment_image($userspn_attachment_id, 'thumbnail', false, ['class' => 'userspn-upload-item-thumb', 'alt' => '']); ?>
          <?php else: ?>
            <i class="material-icons-outlined" aria-hidden="true"><?php echo esc_html(self::userspn_upload_icon_for($userspn_attachment_id)); ?></i>
          <?php endif ?>
        </span>
        <span class="userspn-upload-item-meta">
          <span class="userspn-upload-item-name"><?php echo esc_html($userspn_name); ?></span>
          <?php if ($userspn_size !== ''): ?>
            <span class="userspn-upload-item-size"><?php echo esc_html($userspn_size); ?></span>
          <?php endif ?>
        </span>
        <button type="button" class="userspn-upload-remove userspn-tooltip" data-userspn-upload-remove title="<?php echo esc_attr($userspn_remove_label); ?>" aria-label="<?php echo esc_attr($userspn_remove_label); ?>"><i class="material-icons-outlined" aria-hidden="true">close</i></button>
      </div>
    <?php
    return ob_get_clean();
  }

  private static function userspn_upload_field($userspn_input, $userspn_value, $userspn_type, $userspn_parent_block, $disabled = 0) {
    $userspn_blocks = ['image' => 'images', 'video' => 'videos', 'audio' => 'audios', 'file' => 'files'];
    $userspn_block = $userspn_blocks[$userspn_type];
    $userspn_multiple = !empty($userspn_input['multiple']);
    $userspn_labels = [
      'image' => [__('Upload an image', 'userspn'), __('Upload images', 'userspn'), __('Edit image', 'userspn'), __('Edit images', 'userspn'), 'image'],
      'video' => [__('Upload a video', 'userspn'), __('Upload videos', 'userspn'), __('Edit video', 'userspn'), __('Edit videos', 'userspn'), 'movie'],
      'audio' => [__('Upload an audio file', 'userspn'), __('Upload audio files', 'userspn'), __('Edit audio', 'userspn'), __('Edit audios', 'userspn'), 'audiotrack'],
      'file' => [__('Upload a file', 'userspn'), __('Upload files', 'userspn'), __('Edit file', 'userspn'), __('Edit files', 'userspn'), 'upload_file'],
    ];
    list($userspn_add_label, $userspn_add_label_multiple, $userspn_edit_label, $userspn_edit_label_multiple, $userspn_zone_icon) = $userspn_labels[$userspn_type];
    $userspn_add_text = $userspn_multiple ? $userspn_add_label_multiple : $userspn_add_label;
    $userspn_edit_text = $userspn_multiple ? $userspn_edit_label_multiple : $userspn_edit_label;
    $userspn_has_value = !empty($userspn_value);
    ?>
      <div class="userspn-field userspn-<?php echo esc_attr($userspn_block); ?>-block userspn-upload<?php echo $disabled ? ' userspn-upload-disabled' : ''; ?>" data-userspn-upload-type="<?php echo esc_attr($userspn_type); ?>" data-userspn-upload-multiple="<?php echo $userspn_multiple ? 'true' : 'false'; ?>" <?php echo wp_kses_post($userspn_parent_block); ?><?php echo $userspn_type === 'image' ? ' data-userspn-multiple="' . ($userspn_multiple ? 'true' : 'false') . '"' : ''; ?>>
        <div class="userspn-upload-list userspn-<?php echo esc_attr($userspn_block); ?>">
          <?php if ($userspn_has_value): ?>
            <?php foreach (explode(',', $userspn_value) as $userspn_attachment_id): ?>
              <?php echo self::userspn_upload_item_html($userspn_attachment_id, $userspn_type); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Item markup is built internally by the upload item renderer from escaped values. ?>
            <?php endforeach ?>
          <?php endif ?>
        </div>
        <div class="userspn-upload-zone userspn-<?php echo esc_attr($userspn_type); ?>-btn" role="button" tabindex="0" aria-label="<?php echo esc_attr($userspn_has_value ? $userspn_edit_text : $userspn_add_text); ?>" data-userspn-upload-add="<?php echo esc_attr($userspn_add_text); ?>" data-userspn-upload-edit="<?php echo esc_attr($userspn_edit_text); ?>">
          <i class="material-icons-outlined userspn-upload-zone-icon" aria-hidden="true"><?php echo esc_html($userspn_zone_icon); ?></i>
          <span class="userspn-upload-zone-label"><?php echo esc_html($userspn_has_value ? $userspn_edit_text : $userspn_add_text); ?></span>
          <span class="userspn-upload-zone-hint"><?php echo esc_html($userspn_multiple ? __('Click to choose or drag and drop the files here', 'userspn') : __('Click to choose or drag and drop the file here', 'userspn')); ?></span>
        </div>
        <?php if (class_exists('USERSPN_Data')) { USERSPN_Data::userspn_loader(); } ?>
        <input aria-label="<?php echo esc_attr((!empty($userspn_input['label']) ? wp_strip_all_tags((string) $userspn_input['label']) : (!empty($userspn_input['placeholder']) ? (string) $userspn_input['placeholder'] : (string) ($userspn_input['id'] ?? '')))); ?>" id="<?php echo esc_attr($userspn_input['id']); ?>" name="<?php echo esc_attr($userspn_input['id']); ?>" class="userspn-display-none userspn-<?php echo esc_attr($userspn_type); ?>-input userspn-upload-value" type="text" value="<?php echo esc_attr($userspn_value); ?>"/>
      </div>
    <?php
  }

  public static function userspn_input_builder($userspn_input, $userspn_type, $userspn_id = 0, $disabled = 0, $userspn_meta_array = 0, $userspn_array_index = 0) {
    // Get the current value using the new function
    $userspn_value = self::userspn_get_field_value($userspn_input['id'], $userspn_type, $userspn_id, $userspn_meta_array, $userspn_array_index, $userspn_input);

    $userspn_parent_block = (!empty($userspn_input['parent']) ? 'data-userspn-parent="' . $userspn_input['parent'] . '"' : '') . ' ' . (!empty($userspn_input['parent_option']) ? 'data-userspn-parent-option="' . $userspn_input['parent_option'] . '"' : '');

    switch ($userspn_input['input']) {
      case 'input':        
        switch ($userspn_input['type']) {
          case 'file':
            if (!empty($userspn_input['upload'])) {
              $userspn_upload_accept = !empty($userspn_input['accept']) ? $userspn_input['accept'] : '';
              $userspn_upload_icon = 'cloud_upload';
              $userspn_upload_label = __('Upload a file', 'userspn');
              if (strpos($userspn_upload_accept, 'video') !== false) {
                $userspn_upload_icon = 'movie';
                $userspn_upload_label = __('Upload a video', 'userspn');
              } elseif (strpos($userspn_upload_accept, 'audio') !== false) {
                $userspn_upload_icon = 'audiotrack';
                $userspn_upload_label = __('Upload an audio file', 'userspn');
              } elseif (strpos($userspn_upload_accept, 'image') !== false) {
                $userspn_upload_icon = 'image';
                $userspn_upload_label = __('Upload an image', 'userspn');
              }
              $userspn_upload_is_disabled = ((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled);
              ?>
                <div class="userspn-upload userspn-upload-raw<?php echo $userspn_upload_is_disabled ? ' userspn-upload-disabled' : ''; ?>" data-userspn-upload-type="raw">
                  <div class="userspn-upload-list userspn-upload-raw-list"></div>
                  <div class="userspn-upload-zone userspn-upload-raw-zone" role="button" tabindex="0" aria-label="<?php echo esc_attr($userspn_upload_label); ?>" data-userspn-upload-add="<?php echo esc_attr($userspn_upload_label); ?>" data-userspn-upload-edit="<?php esc_attr_e('Replace file', 'userspn'); ?>">
                    <i class="material-icons-outlined userspn-upload-zone-icon" aria-hidden="true"><?php echo esc_html($userspn_upload_icon); ?></i>
                    <span class="userspn-upload-zone-label"><?php echo esc_html($userspn_upload_label); ?></span>
                    <span class="userspn-upload-zone-hint"><?php esc_html_e('Click to choose or drag and drop the file here', 'userspn'); ?><?php echo $userspn_upload_accept !== '' ? ' (' . esc_html($userspn_upload_accept) . ')' : ''; ?></span>
                  </div>
                  <?php if (class_exists('USERSPN_Data')) { USERSPN_Data::userspn_loader(); } ?>
                  <input <?php echo !empty($userspn_input['label']) ? 'aria-label="' . esc_attr(wp_strip_all_tags($userspn_input['label'])) . '"' : ''; ?>
                    id="<?php echo esc_attr($userspn_input['id']); ?>"
                    name="<?php echo esc_attr($userspn_input['id']); ?>"
                    class="userspn-field userspn-upload-native <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>"
                    type="file"
                    <?php echo (!empty($userspn_input['accept']) ? 'accept="' . esc_attr($userspn_input['accept']) . '"' : ''); ?>
                    <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?>
                    <?php echo ($userspn_upload_is_disabled ? 'disabled' : ''); ?>
                  />
                </div>
              <?php
            } else {
            ?>
              <?php if (empty($userspn_value)): ?>
                <p class="userspn-m-10"><?php esc_html_e('No file found', 'userspn'); ?></p>
              <?php else: ?>
                <p class="userspn-m-10">
                  <a href="<?php echo esc_url(get_post_meta($userspn_id, $userspn_input['id'], true)['url']); ?>" target="_blank"><?php echo esc_html(basename(get_post_meta($userspn_id, $userspn_input['id'], true)['url'])); ?></a>
                </p>
              <?php endif ?>
            <?php
            }
            break;
          case 'checkbox':
            ?>
              <label class="userspn-switch">
                <input id="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" class="<?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?> userspn-checkbox userspn-checkbox-switch userspn-field" type="<?php echo esc_attr($userspn_input['type']); ?>" <?php echo ($userspn_value == 'on' || !empty($userspn_input['checked'])) ? 'checked="checked"' : ''; ?> <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?> <?php echo (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] ? 'multiple' : ''); ?> <?php echo wp_kses_post($userspn_parent_block); ?>>
                <span class="userspn-slider userspn-round"></span>
              </label>
            <?php
            break;
          case 'radio':
            ?>
              <div class="userspn-input-radio-wrapper">
                <?php if (!empty($userspn_input['radio_options'])): ?>
                  <?php foreach ($userspn_input['radio_options'] as $radio_option): ?>
                    <div class="userspn-input-radio-item">
                      <label for="<?php echo esc_attr($radio_option['id']); ?>">
                        <?php echo wp_kses_post(wp_specialchars_decode($radio_option['label'])); ?>
                        
                        <input type="<?php echo esc_attr($userspn_input['type']); ?>"
                          id="<?php echo esc_attr($radio_option['id']); ?>"
                          name="<?php echo esc_attr($userspn_input['id']); ?>"
                          value="<?php echo esc_attr($radio_option['value']); ?>"
                          <?php echo $userspn_value == $radio_option['value'] ? 'checked="checked"' : ''; ?>
                          <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == 'true') ? 'required' : ''); ?>>

                        <div class="userspn-radio-control"></div>
                      </label>
                    </div>
                  <?php endforeach ?>
                <?php endif ?>
              </div>
            <?php
            break;
          case 'range':
            ?>
              <div class="userspn-input-range-wrapper">
                <div class="userspn-width-100-percent">
                  <?php if (!empty($userspn_input['userspn_label_min'])): ?>
                    <p class="userspn-input-range-label-min"><?php echo esc_html($userspn_input['userspn_label_min']); ?></p>
                  <?php endif ?>

                  <?php if (!empty($userspn_input['userspn_label_max'])): ?>
                    <p class="userspn-input-range-label-max"><?php echo esc_html($userspn_input['userspn_label_max']); ?></p>
                  <?php endif ?>
                </div>

                <input type="<?php echo esc_attr($userspn_input['type']); ?>" id="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" class="userspn-input-range <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>" <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?> <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo (isset($userspn_input['userspn_max']) ? 'max=' . esc_attr($userspn_input['userspn_max']) : ''); ?> <?php echo (isset($userspn_input['userspn_min']) ? 'min=' . esc_attr($userspn_input['userspn_min']) : ''); ?> <?php echo (((array_key_exists('step', $userspn_input) && $userspn_input['step'] != '')) ? 'step="' . esc_attr($userspn_input['step']) . '"' : ''); ?> <?php echo (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] ? 'multiple' : ''); ?> value="<?php echo (!empty($userspn_input['button_text']) ? esc_html($userspn_input['button_text']) : esc_html($userspn_value)); ?>"/>
                <h3 class="userspn-input-range-output"></h3>
              </div>
            <?php
            break;
          case 'stars':
            $userspn_stars = !empty($userspn_input['stars_number']) ? $userspn_input['stars_number'] : 5;
            ?>
              <div class="userspn-input-stars-wrapper">
                <div class="userspn-width-100-percent">
                  <?php if (!empty($userspn_input['userspn_label_min'])): ?>
                    <p class="userspn-input-stars-label-min"><?php echo esc_html($userspn_input['userspn_label_min']); ?></p>
                  <?php endif ?>

                  <?php if (!empty($userspn_input['userspn_label_max'])): ?>
                    <p class="userspn-input-stars-label-max"><?php echo esc_html($userspn_input['userspn_label_max']); ?></p>
                  <?php endif ?>
                </div>

                <div class="userspn-input-stars userspn-text-align-center userspn-pt-20">
                  <?php foreach (range(1, $userspn_stars) as $index => $star): ?>
                    <i class="material-icons-outlined userspn-input-star">
                      <?php echo ($index < intval($userspn_value)) ? 'star' : 'star_border'; ?>
                    </i>
                  <?php endforeach ?>
                </div>

                <input type="number" <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?> <?php echo ((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') ? 'disabled' : ''); ?> id="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" class="userspn-input-hidden-stars <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>" min="1" max="<?php echo esc_attr($userspn_stars) ?>" value="<?php echo esc_attr($userspn_value); ?>">
              </div>
            <?php
            break;
          case 'submit':
            ?>
              <div class="userspn-text-align-right">
                <input type="submit" value="<?php echo esc_attr($userspn_input['value']); ?>" name="<?php echo esc_attr($userspn_input['id']); ?>" id="<?php echo esc_attr($userspn_input['id']); ?>" name="<?php echo esc_attr($userspn_input['id']); ?>" class="userspn-btn" data-userspn-type="<?php echo esc_attr($userspn_type); ?>" data-userspn-subtype="<?php echo ((array_key_exists('subtype', $userspn_input)) ? esc_attr($userspn_input['subtype']) : ''); ?>" data-userspn-user-id="<?php echo esc_attr($userspn_id); ?>" data-userspn-post-id="<?php echo !empty(get_the_ID()) ? esc_attr(get_the_ID()) : ''; ?>"/><?php esc_html(USERSPN_Data::userspn_loader()); ?>
              </div>
            <?php
            break;
      case 'button':
        ?>
          <div class="userspn-text-align-left">
            <input type="button" value="<?php echo esc_attr($userspn_input['value']); ?>" name="<?php echo esc_attr($userspn_input['id']); ?>" id="<?php echo esc_attr($userspn_input['id']); ?>" class="<?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : 'userspn-btn'; ?>" <?php echo (array_key_exists('onclick', $userspn_input) ? 'onclick="' . esc_attr($userspn_input['onclick']) . '"' : ''); ?> <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo wp_kses_post($userspn_parent_block); ?>/>
          </div>
        <?php
        break;
          case 'hidden':
            ?>
              <input type="hidden" id="<?php echo esc_attr($userspn_input['id']); ?>" name="<?php echo esc_attr($userspn_input['id']); ?>" value="<?php echo esc_attr($userspn_value); ?>" <?php echo (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] == 'true' ? 'multiple' : ''); ?>>
            <?php
            break;
          case 'nonce':
            ?>
              <input type="hidden" id="<?php echo esc_attr($userspn_input['id']); ?>" name="<?php echo esc_attr($userspn_input['id']); ?>" value="<?php echo esc_attr(wp_create_nonce('userspn-nonce')); ?>">
            <?php
            break;
          case 'password':
            ?>
              <div class="userspn-password-checker">
                <div class="userspn-password-input userspn-position-relative">
                  <input id="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] == 'true') ? '[]' : ''); ?>" name="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] == 'true') ? '[]' : ''); ?>" <?php echo (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] == 'true' ? 'multiple' : ''); ?> class="userspn-field userspn-password-strength <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>" type="<?php echo esc_attr($userspn_input['type']); ?>" <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == 'true') ? 'required' : ''); ?> <?php echo ((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') ? 'disabled' : ''); ?> value="<?php echo (!empty($userspn_input['button_text']) ? esc_html($userspn_input['button_text']) : esc_attr($userspn_value)); ?>" placeholder="<?php echo (array_key_exists('placeholder', $userspn_input) ? esc_attr($userspn_input['placeholder']) : ''); ?>" <?php /* userspn-autocomplete-20261222: same autocomplete printing as the default input case, e.g. "new-password" on the registration password field. */ ?><?php echo (isset($userspn_input['autocomplete']) && $userspn_input['autocomplete'] !== '' ? 'autocomplete="' . esc_attr($userspn_input['autocomplete']) . '"' : ''); ?> <?php echo wp_kses_post($userspn_parent_block); ?>/>

                  <a href="#" class="userspn-show-pass userspn-cursor-pointer userspn-display-none-soft">
                    <i class="material-icons-outlined userspn-font-size-20">visibility</i>
                  </a>
                </div>

                <?php if (get_option('userspn_strong_password') == 'on') { ?>
                  <div id="userspn-popover-pass" class="userspn-display-none-soft">
                    <div class="userspn-progress-bar-wrapper">
                      <div class="userspn-password-strength-bar"></div>
                    </div>

                    <h5 class="userspn-mt-20"><?php esc_html_e('Password strength checker', 'userspn'); ?> <i class="material-icons-outlined userspn-cursor-pointer userspn-close-icon userspn-mt-30">close</i></h5>
                    <ul class="userspn-list-style-none">
                      <li class="low-upper-case">
                        <i class="material-icons-outlined userspn-font-size-20 userspn-vertical-align-middle">radio_button_unchecked</i>
                        <span><?php esc_html_e('Lowercase & Uppercase', 'userspn'); ?></span>
                      </li>
                      <li class="one-number">
                        <i class="material-icons-outlined userspn-font-size-20 userspn-vertical-align-middle">radio_button_unchecked</i>
                        <span><?php esc_html_e('Number (0-9)', 'userspn'); ?></span>
                      </li>
                      <li class="one-special-char">
                        <i class="material-icons-outlined userspn-font-size-20 userspn-vertical-align-middle">radio_button_unchecked</i>
                        <span><?php esc_html_e('Special Character (!@#$%^&*)', 'userspn'); ?></span>
                      </li>
                      <li class="eight-character">
                        <i class="material-icons-outlined userspn-font-size-20 userspn-vertical-align-middle">radio_button_unchecked</i>
                        <span><?php esc_html_e('Atleast 8 Character', 'userspn'); ?></span>
                      </li>
                    </ul>
                  </div>
                <?php } ?>
              </div>
            <?php
            break;
          case 'color':
            ?>
              <input id="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" <?php echo (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] ? 'multiple' : ''); ?> class="userspn-field <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>" type="<?php echo esc_attr($userspn_input['type']); ?>" <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?> <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> value="<?php echo (!empty($userspn_value) ? esc_attr($userspn_value) : '#000000'); ?>" placeholder="<?php echo (array_key_exists('placeholder', $userspn_input) ? esc_attr($userspn_input['placeholder']) : ''); ?>" <?php echo wp_kses_post($userspn_parent_block); ?>/>
            <?php
            break;
          default:
            // userspn-number-min-max-decimals-20261222: when a number
            // field defines whether decimals are allowed, translate the
            // setting into the step attribute the browser enforces
            // ("any" lets decimals in, "1" keeps whole numbers). The
            // min/max attributes printed below already come from the
            // same field config keys. Fields without the 'decimals'
            // key render exactly as before (no step attribute).
            if (($userspn_input['type'] ?? '') === 'number' && !isset($userspn_input['step']) && array_key_exists('decimals', $userspn_input)) {
              $userspn_input['step'] = filter_var($userspn_input['decimals'], FILTER_VALIDATE_BOOLEAN) ? 'any' : '1';
            }
            ?>
              <input 
                <?php /* ID and name attributes */ ?>
                id="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" 
                name="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>"
                
                <?php /* Type and styling */ ?>
                class="userspn-field <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>" 
                type="<?php echo esc_attr($userspn_input['type']); ?>"
                
                <?php /* State attributes */ ?>
                <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?>
                <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>
                <?php echo (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] ? 'multiple' : ''); ?>
                
                <?php /* Validation and limits */ ?>
                <?php echo (((array_key_exists('step', $userspn_input) && $userspn_input['step'] != '')) ? 'step="' . esc_attr($userspn_input['step']) . '"' : ''); ?>
                <?php echo (isset($userspn_input['max']) ? 'max="' . esc_attr($userspn_input['max']) . '"' : ''); ?>
                <?php echo (isset($userspn_input['min']) ? 'min="' . esc_attr($userspn_input['min']) . '"' : ''); ?>
                <?php echo (isset($userspn_input['maxlength']) ? 'maxlength="' . esc_attr($userspn_input['maxlength']) . '"' : ''); ?>
                <?php echo (isset($userspn_input['pattern']) ? 'pattern="' . esc_attr($userspn_input['pattern']) . '"' : ''); ?>
                
                <?php /* Content attributes */ ?>
                value="<?php echo (!empty($userspn_input['button_text']) ? esc_attr($userspn_input['button_text']) : esc_attr($userspn_value)); ?>"
                placeholder="<?php echo (array_key_exists('placeholder', $userspn_input) ? esc_attr($userspn_input['placeholder']) : ''); ?>"
                <?php /* userspn-autocomplete-20261222: print the autocomplete token when the field definition sets one (e.g. "email" on the registration email field), so browsers and password managers anchor autofill to the real credential fields instead of guessing at other inputs on the page. Fields without the key render exactly as before. */ ?>
                <?php echo (isset($userspn_input['autocomplete']) && $userspn_input['autocomplete'] !== '' ? 'autocomplete="' . esc_attr($userspn_input['autocomplete']) . '"' : ''); ?>
                
                <?php /* Custom data attributes */ ?>
                <?php echo wp_kses_post($userspn_parent_block); ?>
              />
            <?php
            break;
        }
        break;
      case 'select':
        if (isset($userspn_input['options']) && is_array($userspn_input['options'])) {
          ?>
          <select 
            id="<?php echo esc_attr($userspn_input['id']); ?>" 
            name="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" 
            class="userspn-field <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>"
            <?php echo (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? 'multiple' : ''; ?>
            <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?>
            <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>
            <?php echo wp_kses_post($userspn_parent_block); ?>
          >
            <?php if (!(array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'])): ?>
              <?php // userspn-select-empty-option-20261222: a single select always renders an empty option (labelled with the placeholder when one is set) and marks it selected when the stored value is empty. Without it, an empty value left no option marked as selected and the browser auto-selected the first real option on every render: a field the user had cleared in the profile "resurrected" its first option on reload (and would be saved again with that value). The custom selector already treats the empty option as its placeholder and never lists it in the dropdown menu. ?>
              <option value="" <?php echo ('' === (is_scalar($userspn_value) ? (string) $userspn_value : '')) ? 'selected="selected"' : ''; ?>><?php echo (array_key_exists('placeholder', $userspn_input) && !empty($userspn_input['placeholder'])) ? esc_html($userspn_input['placeholder']) : ''; ?></option>
            <?php elseif (array_key_exists('placeholder', $userspn_input) && !empty($userspn_input['placeholder'])): ?>
              <option value=""><?php echo esc_html($userspn_input['placeholder']); ?></option>
            <?php endif; ?>
            
            <?php 
            $selected_values = array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] ? 
              (is_array($userspn_value) ? $userspn_value : array()) : 
              array($userspn_value);
            
            foreach ($userspn_input['options'] as $value => $label): 
              $is_selected = in_array($value, $selected_values);
            ?>
              <option 
                value="<?php echo esc_attr($value); ?>"
                <?php echo $is_selected ? 'selected="selected"' : ''; ?>
              >
                <?php echo esc_html($label); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php
        }
        break;
      case 'textarea':
        ?>
          <textarea id="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($userspn_input['id']) . ((array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) ? '[]' : ''); ?>" <?php echo wp_kses_post($userspn_parent_block); ?> class="userspn-field <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>" <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?> <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple'] ? 'multiple' : ''); ?> placeholder="<?php echo (array_key_exists('placeholder', $userspn_input) ? esc_attr($userspn_input['placeholder']) : ''); ?>"><?php echo esc_html($userspn_value); ?></textarea>
        <?php
        break;
      case 'image':
        self::userspn_upload_field($userspn_input, $userspn_value, 'image', $userspn_parent_block, $disabled);
        break;
      case 'video':
        self::userspn_upload_field($userspn_input, $userspn_value, 'video', $userspn_parent_block, $disabled);
        break;
      case 'audio':
        self::userspn_upload_field($userspn_input, $userspn_value, 'audio', $userspn_parent_block, $disabled);
        break;
      case 'file':
        self::userspn_upload_field($userspn_input, $userspn_value, 'file', $userspn_parent_block, $disabled);
        break;
      case 'editor':
        ?>
          <div class="userspn-field" <?php echo wp_kses_post($userspn_parent_block); ?>>
            <textarea id="<?php echo esc_attr($userspn_input['id']); ?>" name="<?php echo esc_attr($userspn_input['id']); ?>" class="userspn-input userspn-width-100-percent userspn-wysiwyg"><?php echo ((empty($userspn_value)) ? (array_key_exists('placeholder', $userspn_input) ? esc_attr($userspn_input['placeholder']) : '') : esc_html($userspn_value)); ?></textarea>
          </div>
        <?php
        break;
      case 'html':
        ?>
          <div class="userspn-field" <?php echo wp_kses_post($userspn_parent_block); ?>>
            <?php echo !empty($userspn_input['html_content']) ? wp_kses(do_shortcode($userspn_input['html_content']), USERSPN_KSES) : ''; ?>
          </div>
        <?php
        break;
      case 'html_multi':
        $html_multi_fields_length = self::userspn_html_multi_length($userspn_input, $userspn_type, $userspn_id);

        ?>
          <div class="userspn-field userspn-html-multi-wrapper userspn-mb-50" <?php echo wp_kses_post($userspn_parent_block); ?>>
            <?php if ($html_multi_fields_length): ?>
              <?php foreach (range(0, ($html_multi_fields_length - 1)) as $length_index): ?>
                <div class="userspn-html-multi-group userspn-display-table userspn-width-100-percent">
                  <div class="userspn-display-inline-table userspn-width-90-percent">
                    <?php foreach ($userspn_input['html_multi_fields'] as $index => $html_multi_field): ?>
                      <?php if (isset($html_multi_field['label']) && !empty($html_multi_field['label'])): ?>
                        <label for="<?php echo esc_attr($html_multi_field['id']); ?>"><?php echo esc_html($html_multi_field['label']); ?></label>
                      <?php endif; ?>

                      <?php self::userspn_input_builder($html_multi_field, $userspn_type, $userspn_id, false, true, $length_index); ?>
                    <?php endforeach ?>
                  </div>
                  <div class="userspn-display-inline-table userspn-width-10-percent userspn-text-align-center">
                    <i class="material-icons-outlined userspn-cursor-move userspn-multi-sorting userspn-vertical-align-super userspn-tooltip" title="<?php esc_html_e('Order element', 'userspn'); ?>">drag_handle</i>
                  </div>

                  <div class="userspn-text-align-right">
                    <a href="#" class="userspn-html-multi-remove-btn" aria-label="<?php esc_attr_e('Remove element', 'userspn'); ?>"><i class="material-icons-outlined userspn-cursor-pointer userspn-tooltip" aria-hidden="true" title="<?php esc_html_e('Remove element', 'userspn'); ?>">remove</i></a>
                  </div>
                </div>
              <?php endforeach ?>
            <?php else: ?>
              <div class="userspn-html-multi-group userspn-mb-50">
                <div class="userspn-display-inline-table userspn-width-90-percent">
                  <?php foreach ($userspn_input['html_multi_fields'] as $html_multi_field): ?>
                    <?php self::userspn_input_builder($html_multi_field, $userspn_type, $userspn_id, false, true, 0); ?>
                  <?php endforeach ?>
                </div>
                <div class="userspn-display-inline-table userspn-width-10-percent userspn-text-align-center">
                  <i class="material-icons-outlined userspn-cursor-move userspn-multi-sorting userspn-vertical-align-super userspn-tooltip" title="<?php esc_html_e('Order element', 'userspn'); ?>">drag_handle</i>
                </div>

                <div class="userspn-text-align-right">
                  <a href="#" class="userspn-html-multi-remove-btn userspn-tooltip" title="<?php esc_html_e('Remove element', 'userspn'); ?>"><i class="material-icons-outlined userspn-cursor-pointer">remove</i></a>
                </div>
              </div>
            <?php endif ?>

            <div class="userspn-text-align-right">
              <a href="#" class="userspn-html-multi-add-btn userspn-tooltip" title="<?php esc_html_e('Add element', 'userspn'); ?>"><i class="material-icons-outlined userspn-cursor-pointer userspn-font-size-40">add</i></a>
            </div>
          </div>
        <?php
        break;
      case 'audio_recorder':
        ?>
          <div class="userspn-audio-recorder-status userspn-display-none-soft">
            <p class="userspn-recording-status"><?php esc_html_e('Ready to record', 'userspn'); ?></p>
          </div>
          
          <div class="userspn-audio-recorder-wrapper">
            <div class="userspn-audio-recorder-controls">
              <div class="userspn-display-table userspn-width-100-percent">
                <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center userspn-mb-20">
                  <button type="button" class="userspn-btn userspn-btn-primary userspn-start-recording" <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>>
                    
                    <?php esc_html_e('Start recording', 'userspn'); ?>
                  </button>
                </div>

                <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center userspn-mb-20">
                  <button type="button" class="userspn-btn userspn-btn-secondary userspn-stop-recording" style="display: none;" <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>>
                    
                    <?php esc_html_e('Stop recording', 'userspn'); ?>
                  </button>
                </div>
              </div>

              <div class="userspn-display-table userspn-width-100-percent">
                <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center userspn-mb-20">
                  <button type="button" class="userspn-btn userspn-btn-secondary userspn-play-audio" style="display: none;" <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>>
                    
                    <?php esc_html_e('Play audio', 'userspn'); ?>
                  </button>
                </div>

                <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center userspn-mb-20">
                  <button type="button" class="userspn-btn userspn-btn-secondary userspn-stop-audio" style="display: none;" <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>>
                    
                    <?php esc_html_e('Stop audio', 'userspn'); ?>
                  </button>
                </div>
              </div>
            </div>

            <div class="userspn-audio-recorder-visualizer" style="display: none;">
              <canvas class="userspn-audio-canvas" width="300" height="60"></canvas>
            </div>

            <div class="userspn-audio-recorder-timer" style="display: none;">
              <span class="userspn-recording-time">00:00</span>
            </div>

            <div class="userspn-audio-transcription-controls userspn-display-none-soft userspn-display-table userspn-width-100-percent userspn-mb-20">
              <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                <button type="button" class="userspn-btn userspn-btn-primary userspn-transcribe-audio" <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>>
                  
                  <?php esc_html_e('Transcribe Audio', 'userspn'); ?>
                </button>
              </div>

              <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                <button type="button" class="userspn-btn userspn-btn-secondary userspn-clear-transcription" <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>>
                  
                  <?php esc_html_e('Clear', 'userspn'); ?>
                </button>
              </div>
            </div>

            <div class="userspn-audio-transcription-loading">
              <?php echo esc_html(USERSPN_Data::userspn_loader()); ?>
            </div>

            <div class="userspn-audio-transcription-result">
              <textarea 
                id="<?php echo esc_attr($userspn_input['id']); ?>" 
                name="<?php echo esc_attr($userspn_input['id']); ?>" 
                class="userspn-field userspn-transcription-textarea <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>" 
                placeholder="<?php echo (array_key_exists('placeholder', $userspn_input) ? esc_attr($userspn_input['placeholder']) : esc_attr__('Transcribed text will appear here...', 'userspn')); ?>"
                <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?>
                <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?>
                <?php echo wp_kses_post($userspn_parent_block); ?>
                rows="4"
                style="width: 100%; margin-top: 10px;"
              ><?php echo esc_textarea($userspn_value); ?></textarea>
            </div>

            <div class="userspn-audio-transcription-error userspn-display-none-soft">
              <p class="userspn-error-message"></p>
            </div>

            <div class="userspn-audio-transcription-success userspn-display-none-soft">
              <p class="userspn-success-message"></p>
            </div>

            <!-- Hidden input to store audio data -->
            <input type="hidden" 
                  id="<?php echo esc_attr($userspn_input['id']); ?>_audio_data" 
                  name="<?php echo esc_attr($userspn_input['id']); ?>_audio_data" 
                  value="" />
          </div>
        <?php
        break;
      case 'tags':
        // Get current tags value
        $current_tags = self::userspn_get_userspn_value($userspn_type, $userspn_id, $userspn_input);
        $tags_array = is_array($current_tags) ? $current_tags : [];
        $tags_string = implode(', ', $tags_array);
        ?>
        <div class="userspn-tags-wrapper" <?php echo wp_kses_post($userspn_parent_block); ?>>
          <input type="text" 
            id="<?php echo esc_attr($userspn_input['id']); ?>" 
            name="<?php echo esc_attr($userspn_input['id']); ?>" 
            class="userspn-field userspn-tags-input <?php echo array_key_exists('class', $userspn_input) ? esc_attr($userspn_input['class']) : ''; ?>" 
            value="<?php echo esc_attr($tags_string); ?>" 
            placeholder="<?php echo (array_key_exists('placeholder', $userspn_input) ? esc_attr($userspn_input['placeholder']) : ''); ?>"
            <?php echo ((array_key_exists('required', $userspn_input) && $userspn_input['required'] == true) ? 'required' : ''); ?>
            <?php echo (((array_key_exists('disabled', $userspn_input) && $userspn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> />
          
          <div class="userspn-tags-suggestions" style="display: none;">
            <div class="userspn-tags-suggestions-list"></div>
          </div>
          
          <div class="userspn-tags-display">
            <?php if (!empty($tags_array)): ?>
              <?php foreach ($tags_array as $tag): ?>
                <span class="userspn-tag">
                  <?php echo esc_html($tag); ?>
                  <i class="material-icons-outlined userspn-tag-remove">close</i>
                </span>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          
          <input type="hidden" 
            id="<?php echo esc_attr($userspn_input['id']); ?>_tags_array" 
            name="<?php echo esc_attr($userspn_input['id']); ?>_tags_array" 
            value="<?php echo esc_attr(json_encode($tags_array)); ?>" />
        </div>
        <?php
        break;
      case 'user_role_selector':
        if (!current_user_can('manage_options')) {
          ?><div class="userspn-field"><p class="userspn-color-error"><?php esc_html_e('You do not have permission to manage user roles.', 'userspn'); ?></p></div><?php
          break;
        }
        // Light query on purpose: this selector lists every user, so
        // only the columns the template prints are requested. The
        // previous version capped the list at 500 but still loaded
        // full WP_User objects (with all their usermeta) and filtered
        // the role in PHP, so role holders past the first 500 users
        // never appeared in the "users with role" box. Loading full
        // objects for the whole user base is the pattern that
        // exhausted the memory limit on large sites when opening
        // Settings in the rest of the suite (PN Learning Manager
        // 1.0.76). Role membership now comes from an ids-only query.
        $users = get_users(['fields' => ['ID', 'display_name', 'user_email'], 'orderby' => 'display_name', 'order' => 'ASC']);
        $target_role = isset($userspn_input['role']) ? $userspn_input['role'] : 'userspn_newsletter_subscriber';
        $role_label = isset($userspn_input['role_label']) ? $userspn_input['role_label'] : __('Newsletter Subscriber', 'userspn');
        $role_user_ids = array_map('absint', (array) get_users(['fields' => 'ids', 'number' => -1, 'role' => $target_role]));
        $users_with_role = array_filter($users, function ($user) use ($role_user_ids) { return in_array((int) $user->ID, $role_user_ids, true); });
        ?>
        <div class="userspn-user-role-selector-wrapper" <?php echo wp_kses_post($userspn_parent_block); ?>>
          <?php if (!empty($users_with_role)): ?>
            <div class="userspn-mb-20 userspn-p-15 userspn-users-with-role-box">
              <?php // translators: %s: user role label (e.g. "Newsletter Subscriber"). ?>
              <h4 class="userspn-mb-10"><?php echo esc_html(sprintf(/* translators: %s: user role label. */ __('Users with %s Role', 'userspn'), $role_label)); ?> <span class="userspn-role-badge"><?php echo count($users_with_role); ?></span></h4>
              <div class="userspn-users-with-role-list">
                <?php foreach ($users_with_role as $user): ?>
                  <div class="userspn-user-role-item"><i class="material-icons-outlined">person</i> <strong><?php echo esc_html($user->display_name); ?></strong> <span class="userspn-color-gray">(<?php echo esc_html($user->user_email); ?>)</span></div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php else: ?>
            <?php // translators: %s: user role label (e.g. "Newsletter Subscriber"). ?>
            <div class="userspn-mb-20 userspn-p-15 userspn-alert-warning"><p><i class="material-icons-outlined userspn-vertical-align-middle">info</i> <?php echo esc_html(sprintf(/* translators: %s: user role label. */ __('No users currently have the %s role.', 'userspn'), $role_label)); ?></p></div>
          <?php endif; ?>
          <div class="userspn-mb-20">
            <label for="userspn_user_select_<?php echo esc_attr($userspn_input['id']); ?>" class="userspn-mb-10 userspn-display-block"><?php esc_html_e('Select Users', 'userspn'); ?></label>
            <select id="userspn_user_select_<?php echo esc_attr($userspn_input['id']); ?>" class="userspn-select userspn-width-100-percent userspn-user-role-select" multiple size="10" data-role="<?php echo esc_attr($target_role); ?>" data-role-label="<?php echo esc_attr($role_label); ?>">
              <?php foreach ($users as $user): $has_role = in_array((int) $user->ID, $role_user_ids, true); ?>
                <option value="<?php echo esc_attr($user->ID); ?>" <?php echo $has_role ? 'data-has-role="true"' : ''; ?>><?php echo esc_html($user->display_name . ' (' . $user->user_email . ')'); ?><?php if ($has_role): ?> ✓<?php endif; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="userspn-role-actions userspn-mb-20">
            <input type="hidden" class="userspn-role-nonce" value="<?php echo esc_attr(wp_create_nonce('userspn-role-assignment')); ?>">
            <?php // translators: %s: user role label (e.g. "Newsletter Subscriber"). ?>
            <div class="userspn-display-inline-block userspn-mr-10"><button type="button" class="userspn-btn userspn-btn-mini userspn-assign-role-btn" data-input-id="<?php echo esc_attr($userspn_input['id']); ?>"> <?php echo esc_html(sprintf(/* translators: %s: user role label. */ __('Assign %s Role', 'userspn'), $role_label)); ?></button></div>
            <?php // translators: %s: user role label (e.g. "Newsletter Subscriber"). ?>
            <div class="userspn-display-inline-block"><button type="button" class="userspn-btn userspn-btn-mini userspn-remove-role-btn" data-input-id="<?php echo esc_attr($userspn_input['id']); ?>"> <?php echo esc_html(sprintf(/* translators: %s: user role label. */ __('Remove %s Role', 'userspn'), $role_label)); ?></button></div>
          </div>
          <div class="userspn-role-message userspn-mt-20 userspn-display-none-soft"></div>
        </div>
        <?php
        break;
    }
  }

  // userspn-conditioned-initial-state-20261222: whether a field or
  // section carrying parent/parent_option keys starts visible when
  // rendered for the 'option' storage type (the settings pages).
  // userspn_form_update() applies the same rule live in the browser
  // on page load and on every parent change, but it can only run
  // once the page's scripts execute; on a heavy settings page (and
  // on mobile) the conditioned blocks were painted visible until
  // then — Felix saw the profile completion html_multi fully
  // rendered with its switch off (2026-12-22). Rendering the
  // wrapper with userspn-display-none right away, when the saved
  // parent value does not satisfy the condition, makes the initial
  // state correct at build time; userspn_form_update() keeps
  // owning the state from there (it removes the class when the
  // parent is switched on, exactly as before). The parent list may
  // chain ('this userspn_extended_registration'): the effective
  // parent is the last non-'this' token, mirroring the JS. Other
  // storage types keep the previous behaviour untouched, because
  // there the parent value does not live in wp_options.
  public static function userspn_input_parent_condition_met($input_array, $type) {
    if ($type !== 'option') {
      return true;
    }

    if (empty($input_array['parent']) || !isset($input_array['parent_option']) || $input_array['parent_option'] === '') {
      return true;
    }

    $userspn_parent_tokens = preg_split('/\s+/', trim((string) $input_array['parent']));
    $userspn_parent_tokens = array_values(array_filter((array) $userspn_parent_tokens, function ($userspn_token) {
      return $userspn_token !== '' && $userspn_token !== 'this';
    }));

    if (empty($userspn_parent_tokens)) {
      return true;
    }

    $userspn_parent_id = end($userspn_parent_tokens);
    $userspn_parent_value = get_option($userspn_parent_id, '');

    if (!is_scalar($userspn_parent_value)) {
      $userspn_parent_value = '';
    }

    return (string) $userspn_parent_value === (string) $input_array['parent_option'];
  }

  public static function userspn_input_wrapper_builder($input_array, $type, $userspn_id = 0, $disabled = 0, $userspn_format = 'half'){
    // userspn-lazy-settings-sections-20261222: in deferred mode (settings
    // page only), skip everything inside a deferred section. Only the
    // 'start'/'end' markers are structural here, exactly as in the
    // render below; any other 'section' value is a plain field and is
    // skipped while a deferred section is open. A top-level 'start'
    // falls through so its header prints with the lazy attributes and
    // the loader placeholder; its matching 'end' falls through too and
    // prints the closing markup.
    $userspn_section_marker = (is_array($input_array) && isset($input_array['section'])) ? $input_array['section'] : '';
    if (self::$userspn_deferred_sections) {
      if ($userspn_section_marker === 'start') {
        if (self::$userspn_deferred_depth > 0) {
          self::$userspn_deferred_depth++;
          return;
        }
        self::$userspn_deferred_depth = 1;
        self::$userspn_deferred_top++;
        self::$userspn_deferred_current = isset($input_array['id']) && $input_array['id'] !== '' ? $input_array['id'] : 'userspn_auto_section_' . self::$userspn_deferred_top;
        self::$userspn_deferred_autoload = (self::$userspn_deferred_top === 1);
      } elseif ($userspn_section_marker === 'end') {
        if (self::$userspn_deferred_depth > 1) {
          self::$userspn_deferred_depth--;
          return;
        }
        if (self::$userspn_deferred_depth === 1) {
          self::$userspn_deferred_depth = 0;
          // The matching deferred 'start' printed the opening markup:
          // fall through and print the end markup.
        }
      } else {
        if (self::$userspn_deferred_depth > 0) {
          return;
        }
      }
    }
    ?>
      <?php // 'section' is structural only for the legacy 'start'/'end' markers. Since 1.1.114 every profile field also carries 'section' => profile section id ('general', ...); any other value must render the field normally.
      if (array_key_exists('section', $input_array) && in_array($input_array['section'] ?? '', ['start', 'end'], true)): ?>
        <?php if ($input_array['section'] == 'start'): ?>
          <?php // A section start may carry the same parent/parent_option
          // keys as a field since 1.1.132 (the extra fields editor
          // subsection under "Extended registration"): print them as data
          // attributes on the section wrapper so userspn_form_update()
          // can show and hide the whole section with its parent field,
          // exactly like a conditioned field. Sections without the keys
          // render byte-identical to before. ?>
          <?php $userspn_section_parent_block = (!empty($input_array['parent']) ? 'data-userspn-parent="' . esc_attr($input_array['parent']) . '"' : '') . (!empty($input_array['parent_option']) ? ' data-userspn-parent-option="' . esc_attr($input_array['parent_option']) . '"' : ''); ?>
          <?php // userspn-conditioned-initial-state-20261222: start hidden when the saved parent value does not meet the condition; userspn_form_update() takes over on load. ?>
          <?php $userspn_section_hidden_class = self::userspn_input_parent_condition_met($input_array, $type) ? '' : ' userspn-display-none'; ?>
          <?php // userspn-lazy-settings-sections-20261222: in deferred mode the wrapper carries the attributes the settings-lazy script keys on (section id, plus autoload on the first top-level section). Empty string in every other render, so non-settings markup stays byte-identical. ?>
          <?php $userspn_section_lazy_block = (self::$userspn_deferred_sections && self::$userspn_deferred_current !== '') ? ' data-userspn-section-lazy="' . esc_attr(self::$userspn_deferred_current) . '"' . (self::$userspn_deferred_autoload ? ' data-userspn-section-autoload="1"' : '') : ''; ?>
          <div class="userspn-toggle-wrapper userspn-section-wrapper userspn-position-relative<?php echo esc_attr($userspn_section_hidden_class); ?> <?php echo array_key_exists('class', $input_array) ? esc_attr($input_array['class']) : ''; ?>" id="<?php echo array_key_exists('id', $input_array) ? esc_attr($input_array['id']) : ''; ?>" <?php echo wp_kses_post($userspn_section_parent_block); ?><?php echo $userspn_section_lazy_block; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built only from esc_attr() values and fixed attribute names. ?>>

            <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
              <div class="userspn-display-table userspn-width-100-percent userspn-mb-20">
                <div class="userspn-display-inline-table userspn-width-90-percent">
                  <label class="userspn-cursor-pointer userspn-mb-20 userspn-color-main-0"><?php echo wp_kses_post($input_array['label']); ?></label>
                </div>
                <div class="userspn-display-inline-table userspn-width-10-percent userspn-text-align-right">
                  <i class="material-icons-outlined userspn-cursor-pointer userspn-color-main-0">add</i>
                </div>
              </div>
            </a>

            <div class="userspn-content userspn-pl-10 userspn-toggle-content userspn-mb-20 userspn-display-none-soft">
              <?php if (self::$userspn_deferred_sections && self::$userspn_deferred_current !== ''): ?>
                <div class="userspn-section-lazy-placeholder" data-userspn-section-lazy-placeholder="<?php echo esc_attr(self::$userspn_deferred_current); ?>"><?php USERSPN_Data::userspn_loader(); ?></div>
              <?php endif; ?>
              <?php if (array_key_exists('description', $input_array) && !empty($input_array['description'])): ?>
                <div class="userspn-section-info-block userspn-mb-20">
                  <i class="material-icons-outlined userspn-section-info-icon">info</i>
                  <small><?php echo wp_kses_post($input_array['description']); ?></small>
                </div>
              <?php endif ?>
        <?php elseif ($input_array['section'] == 'end'): ?>
            </div>
          </div>
        <?php endif ?>
      <?php else: ?>
        <?php // userspn-conditioned-initial-state-20261222: start hidden when the saved parent value does not meet the condition (covers html_multi blocks too: their content is always generated at page build, so only the wrapper state can keep them out of sight); userspn_form_update() takes over on load. ?>
        <div class="userspn-input-wrapper <?php echo esc_attr($input_array['id']); ?><?php echo self::userspn_input_parent_condition_met($input_array, $type) ? '' : ' userspn-display-none'; ?> <?php echo !empty($input_array['tabs']) ? 'userspn-input-tabbed' : ''; ?> userspn-input-field-<?php echo esc_attr($input_array['input']); ?> <?php echo (!empty($input_array['required']) && $input_array['required'] == true) ? 'userspn-input-field-required' : ''; ?> <?php echo ($disabled) ? 'userspn-input-field-disabled' : ''; ?>">
          <?php if (array_key_exists('label', $input_array) && !empty($input_array['label'])): ?>
            <div class="userspn-display-inline-table <?php echo (($userspn_format == 'half' && !(array_key_exists('type', $input_array) && $input_array['type'] == 'submit')) ? 'userspn-width-40-percent' : 'userspn-width-100-percent'); ?> userspn-tablet-display-block userspn-tablet-width-100-percent userspn-vertical-align-top">
              <div class="userspn-p-10 <?php echo (array_key_exists('parent', $input_array) && !empty($input_array['parent']) && $input_array['parent'] != 'this') ? 'userspn-pl-30' : ''; ?>">
                <label class="userspn-vertical-align-middle userspn-display-block <?php echo (array_key_exists('description', $input_array) && !empty($input_array['description'])) ? 'userspn-toggle' : ''; ?>" for="<?php echo esc_attr($input_array['id']); ?>"><?php echo wp_kses($input_array['label'], USERSPN_KSES); ?> <?php echo (array_key_exists('required', $input_array) && !empty($input_array['required']) && $input_array['required'] == true) ? '<span class="userspn-tooltip" title="' . esc_html(__('Required field', 'userspn')) . '">*</span>' : ''; ?><?php echo (array_key_exists('description', $input_array) && !empty($input_array['description'])) ? '<i class="material-icons-outlined userspn-cursor-pointer userspn-float-right">add</i>' : ''; ?></label>

                <?php if (array_key_exists('description', $input_array) && !empty($input_array['description'])): ?>
                  <div class="userspn-toggle-content userspn-display-none-soft">
                    <small><?php echo wp_kses_post(wp_specialchars_decode($input_array['description'])); ?></small>
                  </div>
                <?php endif ?>
              </div>
            </div>
          <?php endif ?>

          <div class="userspn-display-inline-table <?php echo ((array_key_exists('label', $input_array) && empty($input_array['label'])) ? 'userspn-width-100-percent' : (($userspn_format == 'half' && !(array_key_exists('type', $input_array) && $input_array['type'] == 'submit')) ? 'userspn-width-60-percent' : 'userspn-width-100-percent')); ?> userspn-tablet-display-block userspn-tablet-width-100-percent userspn-vertical-align-top">
            <div class="userspn-p-10 <?php echo (array_key_exists('parent', $input_array) && !empty($input_array['parent']) && $input_array['parent'] != 'this') ? 'userspn-pl-30' : ''; ?>">
              <div class="userspn-input-field"><?php self::userspn_input_builder($input_array, $type, $userspn_id, $disabled); ?></div>
            </div>
          </div>
        </div>
      <?php endif ?>
    <?php
  }

  /**
   * Display wrapper for field values with format control
   * 
   * @param array $input_array The input array containing field configuration
   * @param string $type The type of field (user, post, option)
   * @param int $userspn_id The ID of the user/post/option
   * @param int $userspn_meta_array Whether the field is part of a meta array
   * @param int $userspn_array_index The index in the meta array
   * @param string $userspn_format The display format ('half' or 'full')
   * @return string Formatted HTML output
   */
  public static function userspn_input_display_wrapper($input_array, $type, $userspn_id = 0, $userspn_meta_array = 0, $userspn_array_index = 0, $userspn_format = 'half') {
    ob_start();
    ?>
    <?php // Same rule as userspn_input_wrapper_builder(): only the legacy 'start'/'end' markers are structural; a profile section id in 'section' renders the field normally.
    if (array_key_exists('section', $input_array) && in_array($input_array['section'] ?? '', ['start', 'end'], true)): ?>
      <?php if ($input_array['section'] == 'start'): ?>
        <?php // Same parent/parent_option support as
        // userspn_input_wrapper_builder() since 1.1.132: a conditioned
        // section start prints the keys as data attributes on the
        // section wrapper for userspn_form_update(). ?>
        <?php $userspn_section_parent_block = (!empty($input_array['parent']) ? 'data-userspn-parent="' . esc_attr($input_array['parent']) . '"' : '') . (!empty($input_array['parent_option']) ? ' data-userspn-parent-option="' . esc_attr($input_array['parent_option']) . '"' : ''); ?>
        <div class="userspn-toggle-wrapper userspn-section-wrapper userspn-position-relative <?php echo array_key_exists('class', $input_array) ? esc_attr($input_array['class']) : ''; ?>" id="<?php echo array_key_exists('id', $input_array) ? esc_attr($input_array['id']) : ''; ?>" <?php echo wp_kses_post($userspn_section_parent_block); ?>>

          <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
            <div class="userspn-display-table userspn-width-100-percent userspn-mb-20">
              <div class="userspn-display-inline-table userspn-width-90-percent">
                <label class="userspn-cursor-pointer userspn-mb-20 userspn-color-main-0"><?php echo wp_kses($input_array['label'], USERSPN_KSES); ?></label>
              </div>
              <div class="userspn-display-inline-table userspn-width-10-percent userspn-text-align-right">
                <i class="material-icons-outlined userspn-cursor-pointer userspn-color-main-0">add</i>
              </div>
            </div>
          </a>

          <div class="userspn-content userspn-pl-10 userspn-toggle-content userspn-mb-20 userspn-display-none-soft">
            <?php if (array_key_exists('description', $input_array) && !empty($input_array['description'])): ?>
              <div class="userspn-section-info-block userspn-mb-20">
                <i class="material-icons-outlined userspn-section-info-icon">info</i>
                <small><?php echo wp_kses_post($input_array['description']); ?></small>
              </div>
            <?php endif ?>
      <?php elseif ($input_array['section'] == 'end'): ?>
          </div>
        </div>
      <?php endif ?>
    <?php else: ?>
      <div class="userspn-input-wrapper <?php echo esc_attr($input_array['id']); ?> userspn-input-display-<?php echo esc_attr($input_array['input']); ?> <?php echo (!empty($input_array['required']) && $input_array['required'] == true) ? 'userspn-input-field-required' : ''; ?>">
        <?php if (array_key_exists('label', $input_array) && !empty($input_array['label'])): ?>
          <div class="userspn-display-inline-table <?php echo ($userspn_format == 'half' ? 'userspn-width-40-percent' : 'userspn-width-100-percent'); ?> userspn-tablet-display-block userspn-tablet-width-100-percent userspn-vertical-align-top">
            <div class="userspn-p-10 <?php echo (array_key_exists('parent', $input_array) && !empty($input_array['parent']) && $input_array['parent'] != 'this') ? 'userspn-pl-30' : ''; ?>">
              <label class="userspn-vertical-align-middle userspn-display-block <?php echo (array_key_exists('description', $input_array) && !empty($input_array['description'])) ? 'userspn-toggle' : ''; ?>" for="<?php echo esc_attr($input_array['id']); ?>">
                <?php echo wp_kses($input_array['label'], USERSPN_KSES); ?>
                <?php echo (array_key_exists('required', $input_array) && !empty($input_array['required']) && $input_array['required'] == true) ? '<span class="userspn-tooltip" title="' . esc_html(__('Required field', 'userspn')) . '">*</span>' : ''; ?>
                <?php echo (array_key_exists('description', $input_array) && !empty($input_array['description'])) ? '<i class="material-icons-outlined userspn-cursor-pointer userspn-float-right">add</i>' : ''; ?>
              </label>

              <?php if (array_key_exists('description', $input_array) && !empty($input_array['description'])): ?>
                <div class="userspn-toggle-content userspn-display-none-soft">
                  <small><?php echo wp_kses_post(wp_specialchars_decode($input_array['description'])); ?></small>
                </div>
              <?php endif ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="userspn-display-inline-table <?php echo ((array_key_exists('label', $input_array) && empty($input_array['label'])) ? 'userspn-width-100-percent' : ($userspn_format == 'half' ? 'userspn-width-60-percent' : 'userspn-width-100-percent')); ?> userspn-tablet-display-block userspn-tablet-width-100-percent userspn-vertical-align-top">
          <div class="userspn-p-10 <?php echo (array_key_exists('parent', $input_array) && !empty($input_array['parent']) && $input_array['parent'] != 'this') ? 'userspn-pl-30' : ''; ?>">
            <div class="userspn-input-field">
              <?php self::userspn_input_display($input_array, $type, $userspn_id, $userspn_meta_array, $userspn_array_index); ?>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
    <?php
    return ob_get_clean();
  }

  /**
   * Display formatted values of userspn_input_builder fields in frontend
   * 
   * @param array $userspn_input The input array containing field configuration
   * @param string $userspn_type The type of field (user, post, option)
   * @param int $userspn_id The ID of the user/post/option
   * @param int $userspn_meta_array Whether the field is part of a meta array
   * @param int $userspn_array_index The index in the meta array
   * @return string Formatted HTML output of field values
   */
  public static function userspn_input_display($userspn_input, $userspn_type, $userspn_id = 0, $userspn_meta_array = 0, $userspn_array_index = 0) {
    // Get the current value using the new function
    $current_value = self::userspn_get_field_value($userspn_input['id'], $userspn_type, $userspn_id, $userspn_meta_array, $userspn_array_index, $userspn_input);

    // Start the field value display
    ?>
      <div class="userspn-field-value">
        <?php
        switch ($userspn_input['input']) {
          case 'input':
            switch ($userspn_input['type']) {
              case 'hidden':
                break;
              case 'nonce':
                break;
              case 'file':
                if (!empty($current_value)) {
                  $file_url = wp_get_attachment_url($current_value);
                  ?>
                    <div class="userspn-file-display">
                      <a href="<?php echo esc_url($file_url); ?>" target="_blank" class="userspn-file-link">
                        <?php echo esc_html(basename($file_url)); ?>
                      </a>
                    </div>
                  <?php
                } else {
                  echo '<span class="userspn-no-file">' . esc_html__('No file uploaded', 'userspn') . '</span>';
                }
                break;

              case 'checkbox':
                ?>
                  <div class="userspn-checkbox-display">
                    <span class="userspn-checkbox-status <?php echo $current_value === 'on' ? 'checked' : 'unchecked'; ?>">
                      <?php echo $current_value === 'on' ? esc_html__('Yes', 'userspn') : esc_html__('No', 'userspn'); ?>
                    </span>
                  </div>
                <?php
                break;

              case 'radio':
                if (!empty($userspn_input['radio_options'])) {
                  foreach ($userspn_input['radio_options'] as $option) {
                    if ($current_value === $option['value']) {
                      ?>
                        <span class="userspn-radio-selected"><?php echo esc_html($option['label']); ?></span>
                      <?php
                    }
                  }
                }
                break;

              case 'color':
                ?>
                  <div class="userspn-color-display">
                    <span class="userspn-color-preview" style="background-color: <?php echo esc_attr($current_value); ?>"></span>
                    <span class="userspn-color-value"><?php echo esc_html($current_value); ?></span>
                  </div>
                <?php
                break;

              default:
                ?>
                  <span class="userspn-text-value"><?php echo esc_html($current_value); ?></span>
                <?php
                break;
            }
            break;

          case 'select':
            if (!empty($userspn_input['options']) && is_array($userspn_input['options'])) {
              if (array_key_exists('multiple', $userspn_input) && $userspn_input['multiple']) {
                // Handle multiple select
                $selected_values = is_array($current_value) ? $current_value : array();
                if (!empty($selected_values)) {
                  ?>
                  <div class="userspn-select-values userspn-select-values-column">
                    <?php foreach ($selected_values as $value): ?>
                      <?php if (isset($userspn_input['options'][$value])): ?>
                        <div class="userspn-select-value-item"><?php echo esc_html($userspn_input['options'][$value]); ?></div>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </div>
                  <?php
                }
              } else {
                // Handle single select
                $current_value = is_scalar($current_value) ? (string)$current_value : '';
                if (isset($userspn_input['options'][$current_value])) {
                  ?>
                  <span class="userspn-select-value"><?php echo esc_html($userspn_input['options'][$current_value]); ?></span>
                  <?php
                }
              }
            }
            break;

          case 'textarea':
            ?>
              <div class="userspn-textarea-value"><?php echo wp_kses_post(nl2br($current_value)); ?></div>
            <?php
            break;
          case 'image':
            if (!empty($current_value)) {
              $image_ids = is_array($current_value) ? $current_value : explode(',', $current_value);
              ?>
                <div class="userspn-image-gallery">
                  <?php foreach ($image_ids as $image_id): ?>
                    <div class="userspn-image-item">
                      <?php echo wp_get_attachment_image($image_id, 'medium'); ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php
            } else {
              ?>
                <span class="userspn-no-image"><?php esc_html_e('No images uploaded', 'userspn'); ?></span>
              <?php
            }
            break;
          case 'editor':
            ?>
              <div class="userspn-editor-content"><?php echo wp_kses_post($current_value); ?></div>
            <?php
            break;
          case 'html':
            if (!empty($userspn_input['html_content'])) {
              ?>
                <div class="userspn-html-content"><?php echo wp_kses_post(do_shortcode($userspn_input['html_content'])); ?></div>
              <?php
            }
            break;
          case 'html_multi':
            $html_multi_fields_length = self::userspn_html_multi_length($userspn_input, $userspn_type, $userspn_id);

            ?>
              <div class="userspn-html-multi-content">
                <?php if ($html_multi_fields_length): ?>
                  <?php foreach (range(0, ($html_multi_fields_length - 1)) as $length_index): ?>
                    <div class="userspn-html-multi-group userspn-display-table userspn-width-100-percent">
                      <?php foreach ($userspn_input['html_multi_fields'] as $index => $html_multi_field): ?>
                          <div class="userspn-display-inline-table userspn-width-60-percent">
                            <label><?php echo esc_html($html_multi_field['label']); ?></label>
                          </div>

                          <div class="userspn-display-inline-table userspn-width-40-percent">
                            <?php self::userspn_input_display($html_multi_field, $userspn_type, $userspn_id, 1, $length_index); ?>
                          </div>
                      <?php endforeach ?>
                    </div>
                  <?php endforeach ?>
                <?php endif; ?>
              </div>
            <?php
            break;
        }
        ?>
      </div>
    <?php
  }

  public static function userspn_sanitizer($value, $node = '', $type = '', $field_config = []) {
    // Use the new validation system
    $result = USERSPN_Validation::userspn_validate_and_sanitize($value, $node, $type, $field_config);
    
    // If validation failed, return empty value and log the error
    if (is_wp_error($result)) {
        return '';
    }
    
    return $result;
  }
}