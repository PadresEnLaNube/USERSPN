<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Validation and sanitization handler for USERSPN plugin.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

class USERSPN_Validation {
    /**
     * Validate and sanitize input data
     *
     * @param mixed  $value        The value to validate and sanitize
     * @param string $node         The input node type (input, select, textarea, etc.)
     * @param string $type         The input type (text, email, url, etc.)
     * @param array  $field_config Additional field configuration
     * @return mixed|WP_Error Sanitized value or WP_Error on validation failure
     */
    public static function userspn_validate_and_sanitize($value, $node = '', $type = '', $field_config = []) {
        // First validate
        $validation_result = self::userspn_validate($value, $type, $field_config);
        if (is_wp_error($validation_result)) {
            return $validation_result;
        }
        
        // Then sanitize
        return self::userspn_sanitize($value, $node, $type);
    }

    /**
     * Validate input data
     *
     * @param mixed  $value        The value to validate
     * @param string $type         The input type
     * @param array  $field_config Additional field configuration
     * @return true|WP_Error True on success, WP_Error on failure
     */
    public static function userspn_validate($value, $type, $field_config = []) {
        // Required field validation
        if (!empty($field_config['required']) && empty($value)) {
            return new WP_Error(
                'required_field', 
                sprintf(
                    // translators: %s: field label.
                    __('%s is required.', 'userspn'),
                    !empty($field_config['label']) ? $field_config['label'] : __('This field', 'userspn')
                )
            );
        }

        // Skip further validation if value is empty and not required
        if (empty($value) && empty($field_config['required'])) {
            return true;
        }
        
        // Type-specific validation
        switch ($type) {
            case 'password':
                // Validar que la contraseña solo contenga caracteres seguros para WordPress
                if (!self::userspn_is_password_safe($value)) {
                    return new WP_Error(
                        'invalid_password_chars',
                        __('Password contains characters that are not allowed. Only letters, numbers, and these symbols are permitted: !@#$%^&*()_+-=[]{}|;:,.<>?', 'userspn')
                    );
                }
                break;
                
            case 'email':
                if (!is_email($value)) {
                    return new WP_Error(
                        'invalid_email', 
                        __('Please enter a valid email address.', 'userspn')
                    );
                }
                break;
                
            case 'url':
                if (!filter_var($value, FILTER_VALIDATE_URL)) {
                    return new WP_Error(
                        'invalid_url', 
                        __('Please enter a valid URL.', 'userspn')
                    );
                }
                break;
                
            case 'number':
            case 'tel':
                if (!is_numeric($value)) {
                    return new WP_Error(
                        'invalid_number', 
                        __('Please enter a valid number.', 'userspn')
                    );
                }
                // Range validation
                if (isset($field_config['min']) && $value < $field_config['min']) {
                    return new WP_Error(
                        'number_too_small', 
                        sprintf(
                            // translators: %s: minimum allowed number.
                            __('Number must be at least %s.', 'userspn'),
                            $field_config['min']
                        )
                    );
                }
                if (isset($field_config['max']) && $value > $field_config['max']) {
                    return new WP_Error(
                        'number_too_large', 
                        sprintf(
                            // translators: %s: maximum allowed number.
                            __('Number must be at most %s.', 'userspn'),
                            $field_config['max']
                        )
                    );
                }
                // userspn-number-min-max-decimals-20261222: a number
                // field can forbid decimals. Fields saved before this
                // setting existed have no 'decimals' key in their
                // config and keep accepting decimals, as they always
                // have. Like every invalid value in this class, the
                // failure surfaces through userspn_sanitizer(), which
                // turns the WP_Error into an empty saved value.
                if ($type === 'number' && array_key_exists('decimals', $field_config) && !filter_var($field_config['decimals'], FILTER_VALIDATE_BOOLEAN)) {
                    if (floor((float) $value) != (float) $value) {
                        return new WP_Error(
                            'number_decimals_not_allowed',
                            __('Decimals are not allowed in this field.', 'userspn')
                        );
                    }
                }
                break;
                
            case 'text':
            case 'textarea':
                // Length validation
                if (isset($field_config['minlength']) && strlen($value) < $field_config['minlength']) {
                    return new WP_Error(
                        'text_too_short', 
                        sprintf(
                            // translators: %d: minimum number of characters.
                            __('Text must be at least %d characters long.', 'userspn'),
                            $field_config['minlength']
                        )
                    );
                }
                if (isset($field_config['maxlength']) && strlen($value) > $field_config['maxlength']) {
                    return new WP_Error(
                        'text_too_long', 
                        sprintf(
                            // translators: %d: maximum number of characters.
                            __('Text must be at most %d characters long.', 'userspn'),
                            $field_config['maxlength']
                        )
                    );
                }
                break;

            case 'date':
                if (!self::userspn_is_valid_date($value, $field_config['format'] ?? 'Y-m-d')) {
                    return new WP_Error(
                        'invalid_date',
                        __('Please enter a valid date.', 'userspn')
                    );
                }
                break;

            case 'select':
                if (!empty($field_config['options']) && !in_array($value, array_keys($field_config['options']))) {
                    return new WP_Error(
                        'invalid_option',
                        __('Please select a valid option.', 'userspn')
                    );
                }
                break;

            case 'select-multiple':
                if (!is_array($value)) {
                    return new WP_Error(
                        'invalid_multiple_select',
                        __('Invalid selection format.', 'userspn')
                    );
                }
                if (!empty($field_config['options'])) {
                    foreach ($value as $selected) {
                        if (!in_array($selected, array_keys($field_config['options']))) {
                            return new WP_Error(
                                'invalid_option',
                                __('Please select valid options.', 'userspn')
                            );
                        }
                    }
                }
                break;
        }
        
        return true;
    }

    /**
     * Sanitize input data
     *
     * @param mixed  $value The value to sanitize
     * @param string $node  The input node type
     * @param string $type  The input type
     * @return mixed Sanitized value
     */
    public static function userspn_sanitize($value, $node = '', $type = '') {
        switch (strtolower($node)) {
            case 'input':
                switch (strtolower($type)) {
                    case 'email':
                        return sanitize_email($value);
                    case 'url':
                        return sanitize_url($value);
                    case 'color':
                        return sanitize_hex_color($value);
                    case 'number':
                    case 'tel':
                        return filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                    case 'date':
                        return sanitize_text_field($value); // Date format is validated separately
                    default:
                        return sanitize_text_field($value);
                }

            case 'select':
                switch ($type) {
                    case 'select-multiple':
                        if (!is_array($value)) {
                            return [];
                        }
                        return array_map('sanitize_key', $value);
                    default:
                        return sanitize_key($value);
                }

            case 'textarea':
            case 'editor':
                return wp_kses_post($value);

            default:
                return sanitize_text_field($value);
        }
    }

    /**
     * Validate date format
     *
     * @param string $date   Date string to validate
     * @param string $format Expected date format
     * @return bool True if date is valid
     */
    private static function userspn_is_valid_date($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }

    /**
     * Get validation error message
     *
     * @param WP_Error $error The error object
     * @return string The error message
     */
    public static function userspn_get_error_message($error) {
        if (!is_wp_error($error)) {
            return '';
        }
        return $error->get_error_message();
    }

    /**
     * Check if password contains only WordPress-safe characters
     *
     * @param string $password The password to validate
     * @return bool True if password is safe, false otherwise
     */
    private static function userspn_is_password_safe($password) {
        // Caracteres seguros para WordPress (resistentes al sanitizer)
        $safe_chars = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        $safe_chars_regex = '/^[a-zA-Z0-9' . preg_quote($safe_chars, '/') . ']+$/';
        
        return preg_match($safe_chars_regex, $password);
    }
} 