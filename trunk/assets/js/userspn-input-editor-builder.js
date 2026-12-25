(function($) {
	'use strict';

  // userspn-number-min-max-decimals-20261222: the number settings row
  // (minimum, maximum, allow decimals) is only visible while the
  // input subtype is "number".
  function userspn_number_settings_update(userspn_ul){
    var userspn_show = userspn_ul.find('select.userspn-input-type').val() == 'input' && userspn_ul.find('select.userspn-input-subtype').val() == 'number';

    if (userspn_show) {
      userspn_ul.find('li.userspn-input-number-settings').fadeIn('slow');
    }else{
      userspn_ul.find('li.userspn-input-number-settings').fadeOut();
    }
  }

  function userspn_input_update(){
    $('select.userspn-input-type').each(function(index, element) {
      var userspn_ul = $(this).closest('.userspn-input-editor-builder-ul');
      userspn_ul.find('li.userspn-input-subtype,li.userspn-select-subtype,li.userspn-textarea-subtype').fadeOut();

      if($(this).val() != ''){
        userspn_ul.find('li.userspn-' + $(this).val() + '-subtype').fadeIn('slow');
      }

      userspn_number_settings_update(userspn_ul);
    });
  }

  // userspn-viewer-save-first-20261222: the per-field save routine
  // lives in its own function since 1.1.135 so the "Current form"
  // viewer can run the very same save (same payload, same AJAX
  // action, same success handling) for every field before it
  // renders its preview. userspn_options.silent suppresses the
  // per-field main message; userspn_options.on_done(success) runs
  // exactly once at the end of every path.
  function userspn_input_editor_builder_save_field(userspn_btn, userspn_options) {
    userspn_options = $.extend({silent: false, on_done: null}, userspn_options || {});
    var userspn_done = function(userspn_success) {
      userspn_btn.removeClass('userspn-link-disabled');
      if (userspn_options.on_done) {
        userspn_options.on_done(userspn_success);
      }
    };
    var userspn_ul = userspn_btn.closest('.userspn-toggle-content').find('.userspn-input-editor-builder-ul');
    userspn_btn.addClass('userspn-link-disabled');

    // Select options builder: keep the hidden textarea in sync and
    // block the save when two options share a label (they would save
    // the same value).
    var userspn_options_builder = userspn_ul.find('.userspn-select-options-builder');
    if (userspn_options_builder.length && userspn_ul.find('select.userspn-input-type').val() == 'select') {
      userspn_select_options_sync(userspn_options_builder);
      if (!userspn_select_options_validate(userspn_options_builder)) {
        if (!userspn_options.silent) {
          userspn_get_main_message(userspn_i18n.options_duplicate);
        }
        userspn_done(false);
        return;
      }
    }

    var ajax_url = userspn_ajax.ajax_url;
    var data = {
      action: 'userspn_ajax',
      userspn_ajax_type: 'userspn_input_editor_builder_save',
      userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
      userspn_input_current_id: userspn_ul.attr('id'),
      userspn_input_name: userspn_ul.find('input.userspn-input-name').val(),
      userspn_input_class: userspn_ul.find('input.userspn-input-class').val(),
      userspn_input_type: userspn_ul.find('select.userspn-input-type').val(),
      userspn_input_subtype: userspn_ul.find('select.userspn-input-subtype').val(),
      userspn_select_subtype: userspn_ul.find('select.userspn-select-subtype').val(),
      userspn_textarea_subtype: userspn_ul.find('textarea.userspn-textarea-subtype').val(),
      userspn_select_options: userspn_ul.find('textarea.userspn-select-options').val(),
      userspn_input_required: userspn_ul.find('select.userspn-input-required').val(),
      userspn_input_number_min: userspn_ul.find('input.userspn-input-number-min').val(),
      userspn_input_number_max: userspn_ul.find('input.userspn-input-number-max').val(),
      userspn_input_number_decimals: userspn_ul.find('select.userspn-input-number-decimals').val(),
      userspn_input_section: userspn_ul.find('select.userspn-input-section-select').val() || 'general',
      userspn_meta: userspn_btn.closest('.userspn-user-register-fields-wrapper').attr('data-userspn-meta'),
      userspn_form_type: userspn_btn.closest('.userspn-user-register-fields-wrapper').attr('data-userspn-form-type'),
      post_id: userspn_btn.attr('data-userspn-post-id'),
    };

    $.post(ajax_url, data, function(response) {
      var parsed = $.parseJSON(response);
      var userspn_save_ok = !(parsed['error_key'] && parsed['error_key'] !== 0);
      if (!userspn_save_ok) {
        if (!userspn_options.silent) {
          userspn_get_main_message(userspn_i18n.field_provide);
        }
      }else {
        var userspn_input_id = parsed['field_id'];
        var userspn_input_type = parsed['type'];
        var userspn_meta = parsed['userspn_meta'];
        var userspn_input_name = parsed['label'];

        if (!$('.userspn-user-register-field#' + userspn_input_id).length) {
          $('.userspn-user-register-fields').append(parsed['html']);

          var userspn_input_name = $('input.userspn-input-name[value="' + userspn_input_name + '"]');
          var userspn_toggle_wrapper = userspn_input_name.closest('.userspn-toggle-wrapper');

          userspn_input_name.closest('.userspn-input-editor-builder-ul').attr('id', userspn_input_id);
          userspn_toggle_wrapper.addClass(userspn_input_id);
          userspn_toggle_wrapper.find('.userspn-input-editor-builder-btn-remove-popup').attr('data-userspn-input-id', userspn_input_id);
          userspn_toggle_wrapper.find('.userspn-input-editor-builder-btn-remove-popup').attr('data-userspn-input-type', userspn_input_type);
          userspn_toggle_wrapper.find('.userspn-input-editor-builder-btn-remove-popup').attr('data-userspn-meta', userspn_meta);
          userspn_toggle_wrapper.find('.userspn-input-editor-builder-btn-remove-popup').attr('id', 'userspn-input-editor-builder-btn-remove-popup-' + userspn_input_id);
          userspn_toggle_wrapper.find('a.userspn-input-editor-builder-btn-remove-open').attr('data-userspn-popup-id', 'userspn-input-editor-builder-btn-remove-popup-' + userspn_input_id);
          userspn_toggle_wrapper.find('.userspn-select-options-paste-popup').attr('id', 'userspn-select-options-paste-popup-' + userspn_input_id);
          userspn_toggle_wrapper.find('a.userspn-select-options-paste-open').attr('data-userspn-popup-id', 'userspn-select-options-paste-popup-' + userspn_input_id);
        }else{
          $('.userspn-user-register-field#' + userspn_input_id).after(parsed['html']);
          $('.userspn-user-register-field.' + userspn_input_id + ':first').remove();
        }
      
        if ($('.userspn-user-register-fields-empty').length) {
          $('.userspn-user-register-fields-empty').remove();
        }

        $('.userspn-select-options-builder').each(function() {
          userspn_select_options_init($(this));
        });

        if (!userspn_options.silent) {
          userspn_get_main_message(userspn_i18n.field_saved);
        }
      }

      userspn_done(userspn_save_ok);
    }).fail(function() {
      // Before 1.1.135 a failed request left the button disabled
      // forever and gave no feedback at all.
      if (!userspn_options.silent) {
        userspn_get_main_message(userspn_i18n.an_error_has_occurred);
      }
      userspn_done(false);
    });
  }

  $(document).on('click', '.userspn-input-editor-builder-btn-save', function(e) {
    e.preventDefault();
    userspn_input_editor_builder_save_field($(this));
  });

  $(document).on('blur', 'input.userspn-input-name', function(e) {
    $(this).closest('.userspn-toggle-wrapper').find('.userspn-input-name-span').text($(this).val());
    $(this).attr('value', $(this).val());
  });

  $(document).on('click', '.userspn-input-editor-builder-btn-remove', function(e) {
    e.preventDefault();
    var userspn_btn = $(this);
    userspn_btn.addClass('userspn-link-disabled');
    var userspn_input_id = userspn_btn.closest('.userspn-input-editor-builder-btn-remove-popup').attr('data-userspn-input-id');
    var userspn_meta = userspn_btn.closest('.userspn-input-editor-builder-btn-remove-popup').attr('data-userspn-meta');

    var ajax_url = userspn_ajax.ajax_url;
    var data = {
      action: 'userspn_ajax',
      userspn_ajax_type: 'userspn_input_editor_builder_remove',
      userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
      userspn_form_type: userspn_btn.closest('.userspn-input-editor-builder-btn-remove-popup').attr('data-userspn-input-type'),
      userspn_input_id: userspn_input_id,
      userspn_meta: userspn_meta,
      post_id: userspn_btn.attr('data-userspn-post-id'),
    };

    $.post(ajax_url, data, function(response) {
      if (response.indexOf('userspn_input_editor_builder_remove_success') != -1) {
        USERSPN_Popups.close();
        $('.userspn-user-register-field.' + userspn_input_id).fadeOut('fast').remove();
        $('.userspn-toggle-wrapper.' + userspn_input_id).fadeOut('fast').remove();
        userspn_get_main_message(userspn_i18n.field_removed);
      }else {
        userspn_get_main_message(userspn_i18n.an_error_has_occurred);
      }

      userspn_btn.removeClass('userspn-link-disabled');
    });
  });

  // userspn-field-drag-order-20261222: the fields of the editor
  // list can be reordered by dragging their handle (jQuery UI
  // sortable, the same pattern as the select options builder
  // below). The stored field array is keyed by field id and its
  // order is the display order everywhere (the settings list and
  // every profile surface render the fields in the stored order,
  // grouped by section), so persisting the new key order through
  // the userspn_input_editor_builder_reorder AJAX action is all
  // it takes; within each section the profile keeps this same
  // relative order.
  function userspn_fields_reorder_save(userspn_edition) {
    var userspn_wrapper = userspn_edition.closest('.userspn-user-register-fields-wrapper');
    var userspn_order = [];
    userspn_edition.find('> .userspn-toggle-wrapper .userspn-input-editor-builder-ul').each(function() {
      if (this.id) {
        userspn_order.push(this.id);
      }
    });

    if (!userspn_order.length) {
      return;
    }

    var data = {
      action: 'userspn_ajax',
      userspn_ajax_type: 'userspn_input_editor_builder_reorder',
      userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
      userspn_field_order: userspn_order,
      userspn_meta: userspn_wrapper.attr('data-userspn-meta'),
      userspn_form_type: userspn_wrapper.attr('data-userspn-form-type'),
      post_id: userspn_wrapper.find('.userspn-input-editor-builder-btn-save').first().attr('data-userspn-post-id') || 0,
    };

    $.post(userspn_ajax.ajax_url, data, function(response) {
      if (response.indexOf('userspn_input_editor_builder_reorder_success') != -1) {
        userspn_get_main_message(userspn_i18n.ordered_element);
      } else {
        userspn_get_main_message(userspn_i18n.an_error_has_occurred);
      }
    });
  }

  function userspn_fields_sortable_init(userspn_edition) {
    if (userspn_edition.length && $.fn.sortable && !userspn_edition.hasClass('ui-sortable')) {
      userspn_edition.sortable({
        items: '> .userspn-toggle-wrapper',
        handle: '.userspn-field-sorting',
        axis: 'y',
        update: function() {
          userspn_fields_reorder_save(userspn_edition);
        }
      });
    }
  }

  // Since 1.1.130 the init does not run only once when this file
  // is parsed: in 1.1.129 a single pass that found jQuery UI
  // Sortable not yet registered ($.fn.sortable undefined) skipped
  // the list silently and only the mouseenter fallback below could
  // still arm it. Now the init runs on parse, on document ready and
  // on window load, and retries for a few seconds while the library
  // is missing, so the drag order works on the settings screen
  // regardless of script print order or defer/optimization moves.
  function userspn_fields_sortable_init_all() {
    $('.userspn-user-register-fields-edition').each(function() {
      userspn_fields_sortable_init($(this));
    });
  }

  userspn_fields_sortable_init_all();
  $(document).ready(userspn_fields_sortable_init_all);
  $(window).on('load', userspn_fields_sortable_init_all);

  var userspn_fields_sortable_retries = 0;
  var userspn_fields_sortable_retry = setInterval(function() {
    userspn_fields_sortable_retries++;
    if ($.fn.sortable || userspn_fields_sortable_retries >= 15) {
      userspn_fields_sortable_init_all();
      clearInterval(userspn_fields_sortable_retry);
    }
  }, 200);

  // Lists added later (or replaced markup) get their sortable on
  // first interaction, like the select options builders below.
  $(document).on('mouseenter touchstart', '.userspn-user-register-fields-edition', function() {
    userspn_fields_sortable_init($(this));
  });

  // The handle sits inside the .userspn-toggle header: its clicks
  // are stopped here, before the delegated toggle handler (bound
  // on the header, a shallower element) can see them, so dragging
  // a field never opens or closes its editor.
  $(document).on('click', '.userspn-field-sorting', function(e) {
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();
  });

  // Profile field sections manager (settings field editor).
  // The custom selector re-reads the native select options every
  // time it opens, so adding/removing <option> elements here is
  // enough to keep every field "Section" selector in sync.
  function userspn_section_sync_option(section_id, section_label) {
    $('select.userspn-input-section-select').each(function() {
      var userspn_option = $(this).find('option[value="' + section_id + '"]');
      if (userspn_option.length) {
        userspn_option.text(section_label);
      } else {
        $(this).append($('<option></option>').attr('value', section_id).text(section_label));
      }
    });
  }

  function userspn_section_remove_option(section_id) {
    $('select.userspn-input-section-select').each(function() {
      var userspn_select = $(this);
      if (userspn_select.val() === section_id) {
        userspn_select.val('general');
      }
      userspn_select.find('option[value="' + section_id + '"]').remove();
    });
  }

  // userspn-viewer-save-first-20261222: same refactor as the field
  // save above — the section save is a reusable function so the
  // "Current form" viewer can save the sections manager through
  // the editor's own routine before rendering its preview.
  function userspn_profile_section_save_row(userspn_btn, userspn_options) {
    userspn_options = $.extend({silent: false, on_done: null}, userspn_options || {});
    var userspn_done = function(userspn_success) {
      userspn_btn.removeClass('userspn-link-disabled');
      if (userspn_options.on_done) {
        userspn_options.on_done(userspn_success);
      }
    };
    var userspn_row = userspn_btn.closest('.userspn-profile-section-row');
    var userspn_section_name = userspn_row.find('input.userspn-profile-section-name').val();
    userspn_btn.addClass('userspn-link-disabled');

    var ajax_url = userspn_ajax.ajax_url;
    var data = {
      action: 'userspn_ajax',
      userspn_ajax_type: 'userspn_profile_section_save',
      userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
      userspn_section_id: userspn_row.attr('data-userspn-section-id') || '',
      userspn_section_name: userspn_section_name,
      userspn_section_order: userspn_row.find('input.userspn-profile-section-order').val(),
      userspn_section_description: userspn_row.find('textarea.userspn-profile-section-description').val(),
    };

    $.post(ajax_url, data, function(response) {
      var parsed = $.parseJSON(response);
      var userspn_save_ok = !(parsed['error_key'] && parsed['error_key'] !== 0);
      if (!userspn_save_ok) {
        if (!userspn_options.silent) {
          userspn_get_main_message(userspn_i18n.section_provide);
        }
      } else {
        var userspn_is_new = !userspn_row.attr('data-userspn-section-id');
        userspn_row.attr('data-userspn-section-id', parsed['section_id']);
        userspn_row.find('input.userspn-profile-section-order').val(parsed['order']);
        userspn_section_sync_option(parsed['section_id'], parsed['label']);

        if (userspn_is_new) {
          // Turn the blank row into a saved one (with its remove
          // icon button) and append a fresh blank row for the next
          // section. The remove control is the same icon-only button
          // with tooltip the server renders for saved sections.
          userspn_row.find('.userspn-profile-section-btn-save').after(' <a href="#" class="userspn-profile-section-btn-remove userspn-tooltip" title="' + userspn_i18n.section_remove + '" aria-label="' + userspn_i18n.section_remove + '"><i class="material-icons-outlined userspn-cursor-pointer" aria-hidden="true">delete</i></a>');
          var userspn_blank_row = userspn_row.clone();
          userspn_blank_row.attr('data-userspn-section-id', '');
          userspn_blank_row.find('input.userspn-profile-section-name').val('');
          userspn_blank_row.find('input.userspn-profile-section-order').val('');
          userspn_blank_row.find('textarea.userspn-profile-section-description').val('');
          userspn_blank_row.find('.userspn-profile-section-btn-remove').remove();
          userspn_row.after(userspn_blank_row);
        }

        if (!userspn_options.silent) {
          userspn_get_main_message(userspn_i18n.section_saved);
        }
      }

      userspn_done(userspn_save_ok);
    }).fail(function() {
      if (!userspn_options.silent) {
        userspn_get_main_message(userspn_i18n.an_error_has_occurred);
      }
      userspn_done(false);
    });
  }

  $(document).on('click', '.userspn-profile-section-btn-save', function(e) {
    e.preventDefault();
    userspn_profile_section_save_row($(this));
  });

  $(document).on('click', '.userspn-profile-section-btn-remove', function(e) {
    e.preventDefault();
    var userspn_btn = $(this);
    var userspn_row = userspn_btn.closest('.userspn-profile-section-row');
    var userspn_section_id = userspn_row.attr('data-userspn-section-id');
    userspn_btn.addClass('userspn-link-disabled');

    var ajax_url = userspn_ajax.ajax_url;
    var data = {
      action: 'userspn_ajax',
      userspn_ajax_type: 'userspn_profile_section_remove',
      userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
      userspn_section_id: userspn_section_id,
    };

    $.post(ajax_url, data, function(response) {
      if (response.indexOf('userspn_profile_section_remove_success') != -1) {
        userspn_section_remove_option(userspn_section_id);
        userspn_row.fadeOut('fast').remove();
        userspn_get_main_message(userspn_i18n.section_removed);
      } else {
        userspn_get_main_message(userspn_i18n.an_error_has_occurred);
      }

      userspn_btn.removeClass('userspn-link-disabled');
    });
  });

  $(document).on('change', 'select.userspn-input-type', function(e) {
    userspn_input_update();
  });

  $(document).on('change', 'select.userspn-input-subtype', function(e) {
    userspn_number_settings_update($(this).closest('.userspn-input-editor-builder-ul'));
  });

  // Select options builder (field editor). Each option is a row with
  // a label input, a drag handle (jQuery UI sortable, like the
  // html_multi groups), move up/down buttons (the touch friendly
  // alternative), a remove button, an "Add option" button and a
  // "Paste list" popup. The hidden textarea.userspn-select-options
  // stays in sync with the rows, so the save payload keeps its usual
  // format: one option label per line.
  function userspn_select_options_normalize(userspn_label) {
    return userspn_label.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  function userspn_select_options_row(userspn_label) {
    var userspn_row = $('<div class="userspn-select-option-row">' +
      '<i class="material-icons-outlined userspn-cursor-move userspn-select-option-sorting userspn-tooltip" title="' + userspn_i18n.order_option + '">drag_handle</i>' +
      '<input type="text" class="userspn-input userspn-select-option-label" value="" aria-label="Option" placeholder="' + userspn_i18n.option_placeholder + '">' +
      '<a href="#" class="userspn-select-option-move-up userspn-tooltip" title="' + userspn_i18n.move_up + '" aria-label="' + userspn_i18n.move_up + '"><i class="material-icons-outlined userspn-cursor-pointer" aria-hidden="true">arrow_upward</i></a>' +
      '<a href="#" class="userspn-select-option-move-down userspn-tooltip" title="' + userspn_i18n.move_down + '" aria-label="' + userspn_i18n.move_down + '"><i class="material-icons-outlined userspn-cursor-pointer" aria-hidden="true">arrow_downward</i></a>' +
      '<a href="#" class="userspn-select-option-remove userspn-tooltip" title="' + userspn_i18n.remove_option + '" aria-label="' + userspn_i18n.remove_option + '"><i class="material-icons-outlined userspn-cursor-pointer" aria-hidden="true">remove</i></a>' +
      '</div>');
    userspn_row.find('.userspn-select-option-label').val(userspn_label);
    return userspn_row;
  }

  function userspn_select_options_sync(userspn_builder) {
    var userspn_labels = [];
    userspn_builder.find('.userspn-select-option-label').each(function() {
      var userspn_value = $(this).val().trim();
      if (userspn_value !== '') {
        userspn_labels.push(userspn_value);
      }
    });
    userspn_builder.find('textarea.userspn-select-options').val(userspn_labels.join('\n'));
  }

  function userspn_select_options_validate(userspn_builder) {
    var userspn_seen = {};
    var userspn_duplicates = false;

    userspn_builder.find('.userspn-select-option-row').each(function() {
      var userspn_row = $(this);
      var userspn_key = userspn_select_options_normalize(userspn_row.find('.userspn-select-option-label').val());
      userspn_row.removeClass('userspn-select-option-row-duplicate');
      if (userspn_key === '') {
        return;
      }
      if (userspn_seen[userspn_key]) {
        userspn_duplicates = true;
        userspn_row.addClass('userspn-select-option-row-duplicate');
        userspn_seen[userspn_key].addClass('userspn-select-option-row-duplicate');
      } else {
        userspn_seen[userspn_key] = userspn_row;
      }
    });

    var userspn_error = userspn_builder.find('.userspn-select-options-error');
    if (userspn_duplicates) {
      userspn_error.text(userspn_i18n.options_duplicate).removeClass('userspn-display-none-soft');
    } else {
      userspn_error.addClass('userspn-display-none-soft').text('');
    }

    return !userspn_duplicates;
  }

  function userspn_select_options_init(userspn_builder) {
    var userspn_rows = userspn_builder.find('.userspn-select-options-rows');
    if (userspn_rows.length && $.fn.sortable && !userspn_rows.hasClass('ui-sortable')) {
      userspn_rows.sortable({
        handle: '.userspn-select-option-sorting',
        axis: 'y',
        update: function() {
          userspn_select_options_sync(userspn_builder);
          userspn_select_options_validate(userspn_builder);
        }
      });
    }
  }

  $('.userspn-select-options-builder').each(function() {
    userspn_select_options_init($(this));
  });

  // Builders added later (new field form, replaced markup after a
  // save) get their sortable on first interaction.
  $(document).on('mouseenter touchstart', '.userspn-select-options-builder', function() {
    userspn_select_options_init($(this));
  });

  $(document).on('click', '.userspn-select-option-add', function(e) {
    e.preventDefault();
    var userspn_builder = $(this).closest('.userspn-select-options-builder');
    var userspn_row = userspn_select_options_row('');
    userspn_builder.find('.userspn-select-options-rows').append(userspn_row);
    userspn_select_options_init(userspn_builder);
    userspn_row.find('.userspn-select-option-label').focus();
  });

  $(document).on('click', '.userspn-select-option-remove', function(e) {
    e.preventDefault();
    var userspn_builder = $(this).closest('.userspn-select-options-builder');
    var userspn_rows = userspn_builder.find('.userspn-select-option-row');
    if (userspn_rows.length > 1) {
      $(this).closest('.userspn-select-option-row').remove();
    } else {
      userspn_rows.find('.userspn-select-option-label').val('');
    }
    userspn_select_options_sync(userspn_builder);
    userspn_select_options_validate(userspn_builder);
  });

  $(document).on('click', '.userspn-select-option-move-up', function(e) {
    e.preventDefault();
    var userspn_row = $(this).closest('.userspn-select-option-row');
    var userspn_prev = userspn_row.prev('.userspn-select-option-row');
    if (userspn_prev.length) {
      userspn_prev.before(userspn_row);
      userspn_select_options_sync(userspn_row.closest('.userspn-select-options-builder'));
    }
    userspn_row.find('.userspn-select-option-label').focus();
  });

  $(document).on('click', '.userspn-select-option-move-down', function(e) {
    e.preventDefault();
    var userspn_row = $(this).closest('.userspn-select-option-row');
    var userspn_next = userspn_row.next('.userspn-select-option-row');
    if (userspn_next.length) {
      userspn_next.after(userspn_row);
      userspn_select_options_sync(userspn_row.closest('.userspn-select-options-builder'));
    }
    userspn_row.find('.userspn-select-option-label').focus();
  });

  $(document).on('input change', '.userspn-select-option-label', function() {
    var userspn_builder = $(this).closest('.userspn-select-options-builder');
    userspn_select_options_sync(userspn_builder);
    userspn_select_options_validate(userspn_builder);
  });

  function userspn_select_options_parse(userspn_text) {
    var userspn_lines = userspn_text.split(/\r\n|\r|\n/);
    var userspn_non_empty = [];
    var userspn_i;

    for (userspn_i = 0; userspn_i < userspn_lines.length; userspn_i++) {
      if (userspn_lines[userspn_i].trim() !== '') {
        userspn_non_empty.push(userspn_lines[userspn_i]);
      }
    }

    // A single line with commas is a comma separated list.
    if (userspn_non_empty.length === 1 && userspn_non_empty[0].indexOf(',') !== -1) {
      userspn_lines = userspn_non_empty[0].split(',');
    }

    var userspn_options = [];
    for (userspn_i = 0; userspn_i < userspn_lines.length; userspn_i++) {
      var userspn_option = userspn_lines[userspn_i].trim();
      if (userspn_option !== '') {
        userspn_options.push(userspn_option);
      }
    }
    return userspn_options;
  }

  // userspn-paste-popup-official-structure-20261222: USERSPN_Popups.open()
  // moves the paste popup to the end of <body> (official popup system),
  // so once it is open its buttons are no longer inside the options
  // builder and a closest() lookup cannot find it. Remember which
  // builder each popup belongs to at open time (the open link itself
  // still sits inside its builder then).
  $(document).on('click', '.userspn-select-options-paste-open', function() {
    var userspn_popup_id = $(this).attr('data-userspn-popup-id');
    if (userspn_popup_id) {
      $('#' + userspn_popup_id).data('userspn-options-builder', $(this).closest('.userspn-select-options-builder'));
    }
  });

  function userspn_select_options_paste(userspn_btn, userspn_replace) {
    var userspn_popup = userspn_btn.closest('.userspn-select-options-paste-popup');
    var userspn_builder = userspn_popup.data('userspn-options-builder');
    if (!userspn_builder || !userspn_builder.length) {
      userspn_builder = userspn_btn.closest('.userspn-select-options-builder');
    }
    var userspn_options = userspn_select_options_parse(userspn_popup.find('textarea.userspn-select-options-paste-text').val());

    if (!userspn_options.length) {
      userspn_get_main_message(userspn_i18n.options_paste_empty);
      return;
    }

    var userspn_rows_wrapper = userspn_builder.find('.userspn-select-options-rows');
    if (userspn_replace) {
      userspn_rows_wrapper.empty();
    }
    $.each(userspn_options, function(userspn_index, userspn_label) {
      userspn_rows_wrapper.append(userspn_select_options_row(userspn_label));
    });

    userspn_select_options_init(userspn_builder);
    userspn_select_options_sync(userspn_builder);
    userspn_select_options_validate(userspn_builder);
    userspn_popup.find('textarea.userspn-select-options-paste-text').val('');
    USERSPN_Popups.close();
  }

  $(document).on('click', '.userspn-select-options-paste-add', function(e) {
    e.preventDefault();
    userspn_select_options_paste($(this), false);
  });

  $(document).on('click', '.userspn-select-options-paste-replace', function(e) {
    e.preventDefault();
    userspn_select_options_paste($(this), true);
  });

  // userspn-deferred-field-editor-20261222: on the settings page
  // the extra fields editor renders only a light placeholder
  // since 1.1.134 (the full editor is ~290 KB of HTML — sections
  // manager, one editor per field and the "Current form" viewer —
  // and having it in the page from the start stalled the load on
  // mobile when expanding its subsection). The first time the
  // subsection holding the placeholder is expanded, the real
  // editor markup is fetched through the
  // userspn_user_register_fields_load AJAX action (the official
  // Data loader shows meanwhile), swapped in, and given the same
  // initialisations it would have received at page load.
  function userspn_deferred_editor_init(userspn_container) {
    userspn_fields_sortable_init_all();

    userspn_container.find('.userspn-select-options-builder').each(function() {
      userspn_select_options_init($(this));
    });

    if ($.fn.sortable) {
      userspn_container.find('.userspn-html-multi-wrapper').each(function() {
        if (!$(this).hasClass('ui-sortable')) {
          $(this).sortable({handle: '.userspn-multi-sorting'});
        }
      });
    }

    if ($.fn.USERSPN_Selector) {
      userspn_container.find('.userspn-select').each(function() {
        if ($(this).attr('multiple') == 'true') {
          $(this).USERSPN_Selector({
            multiple: true,
            searchable: true,
            placeholder: typeof userspn_i18n !== 'undefined' ? userspn_i18n.select_options : '',
          });
        } else {
          $(this).USERSPN_Selector();
        }
      });
    }

    if ($.trumbowyg && typeof userspn_trumbowyg !== 'undefined') {
      userspn_container.find('.userspn-wysiwyg').each(function() {
        $(this).trumbowyg();
      });
    }

    userspn_input_update();
  }

  function userspn_deferred_editor_load(userspn_placeholder) {
    if (!userspn_placeholder.length || userspn_placeholder.data('userspn-deferred-state')) {
      return;
    }

    userspn_placeholder.data('userspn-deferred-state', 'loading');
    userspn_placeholder.find('.userspn-waiting').removeClass('userspn-display-none');

    $.post(userspn_ajax.ajax_url, {
      action: 'userspn_ajax',
      userspn_ajax_type: 'userspn_user_register_fields_load',
      userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
    }, function(response) {
      if (typeof response !== 'string' || response.indexOf('userspn-user-register-fields-wrapper') === -1) {
        userspn_placeholder.data('userspn-deferred-state', '');
        userspn_placeholder.find('.userspn-waiting').addClass('userspn-display-none');
        userspn_get_main_message(userspn_i18n.an_error_has_occurred);
        return;
      }

      userspn_placeholder.data('userspn-deferred-state', 'loaded');
      userspn_placeholder.html(response);
      userspn_deferred_editor_init(userspn_placeholder);
    }).fail(function() {
      userspn_placeholder.data('userspn-deferred-state', '');
      userspn_placeholder.find('.userspn-waiting').addClass('userspn-display-none');
      userspn_get_main_message(userspn_i18n.an_error_has_occurred);
    });
  }

  // userspn-viewer-save-first-20261222: "Current form" used to
  // open a viewer rendered when the page (or the deferred editor)
  // was built, from the configuration stored at that moment; any
  // field or section edited afterwards — and not yet saved with
  // its own button — was missing or stale in the preview. Since
  // 1.1.135 the button first saves the configuration exactly as
  // it stands in the editor, through the editor's own save
  // routines (sections first, then every field, in DOM order),
  // then fetches a fresh preview from the
  // userspn_user_register_fields_viewer AJAX action and shows it
  // in the official popup, which opens immediately with the
  // official Data loader (same markup USERSPN_Data::userspn_loader()
  // prints, minus the hidden class). A failed save aborts the
  // preview instead of showing a stale one.
  var userspn_official_loader_html = '<div class="userspn-waiting userspn-display-inline"><div class="userspn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>';

  function userspn_user_register_fields_viewer_open(userspn_btn) {
    var userspn_wrapper = userspn_btn.closest('.userspn-user-register-fields-wrapper');
    var userspn_popup = userspn_wrapper.find('[id="userspn-user-register-fields-viewer"]');
    if (!userspn_wrapper.length || !userspn_popup.length) {
      return;
    }
    var userspn_content = userspn_popup.find('.userspn-popup-content');

    userspn_content.html(userspn_official_loader_html);
    USERSPN_Popups.open(userspn_popup);

    // The blank "new section" row is skipped: its own save button
    // would reject it (a name is required). Rows with an id, or
    // with a name typed in, are saved like their button does.
    var userspn_queue = [];
    userspn_wrapper.find('.userspn-profile-section-btn-save').each(function() {
      var userspn_row = $(this).closest('.userspn-profile-section-row');
      var userspn_name = userspn_row.find('input.userspn-profile-section-name').val() || '';
      if (userspn_row.attr('data-userspn-section-id') || userspn_name.trim() !== '') {
        userspn_queue.push({kind: 'section', btn: $(this)});
      }
    });
    userspn_wrapper.find('.userspn-input-editor-builder-btn-save').each(function() {
      userspn_queue.push({kind: 'field', btn: $(this)});
    });

    var userspn_fail = function() {
      USERSPN_Popups.close();
      userspn_get_main_message(userspn_i18n.an_error_has_occurred);
    };

    var userspn_load_preview = function() {
      $.post(userspn_ajax.ajax_url, {
        action: 'userspn_ajax',
        userspn_ajax_type: 'userspn_user_register_fields_viewer',
        userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
        userspn_form_type: userspn_wrapper.attr('data-userspn-form-type'),
        userspn_meta: userspn_wrapper.attr('data-userspn-meta'),
        post_id: userspn_wrapper.find('.userspn-input-editor-builder-btn-save').first().attr('data-userspn-post-id') || 0,
      }, function(response) {
        if (typeof response !== 'string' || response === '' || response.indexOf('error_key') !== -1) {
          userspn_fail();
          return;
        }
        userspn_content.html(response);
        if ($.fn.USERSPN_Selector) {
          userspn_content.find('.userspn-select').each(function() {
            if ($(this).attr('multiple') == 'true') {
              $(this).USERSPN_Selector({
                multiple: true,
                searchable: true,
                placeholder: typeof userspn_i18n !== 'undefined' ? userspn_i18n.select_options : '',
              });
            } else {
              $(this).USERSPN_Selector();
            }
          });
        }
        userspn_input_update();
      }).fail(userspn_fail);
    };

    var userspn_index = 0;
    var userspn_next = function() {
      if (userspn_index >= userspn_queue.length) {
        userspn_load_preview();
        return;
      }
      var userspn_item = userspn_queue[userspn_index++];
      var userspn_save = (userspn_item.kind === 'section') ? userspn_profile_section_save_row : userspn_input_editor_builder_save_field;
      userspn_save(userspn_item.btn, {silent: true, on_done: function(userspn_ok) {
        if (!userspn_ok) {
          userspn_fail();
          return;
        }
        userspn_next();
      }});
    };
    userspn_next();
  }

  // userspn-capture-phase-triggers-20261222: both triggers in this
  // block (the deferred editor load and the "Current form" viewer)
  // listen in the CAPTURE phase instead of with delegated jQuery
  // click handlers. The generic .userspn-toggle handler in
  // userspn-forms.js calls e.stopImmediatePropagation() on every
  // toggle click, which silently killed the delegated deferred
  // load handler registered here in 1.1.134 (the subsection
  // expanded and nothing else ever happened: no loader, no
  // request, no error), and the popups handler would open the
  // viewer before any save could run. Capture-phase listeners on
  // the document run before every bubble-phase handler, so the
  // toggle keeps its exact behaviour and these triggers still
  // fire. The placeholder lookup is DOM based and does not depend
  // on the toggle content being visible yet.
  document.addEventListener('click', function(userspn_event) {
    var userspn_target = userspn_event.target;
    if (!userspn_target || typeof userspn_target.closest !== 'function') {
      return;
    }

    var userspn_viewer_btn = userspn_target.closest('.userspn-user-register-fields-viewer-open');
    if (userspn_viewer_btn) {
      // Keep the generic popup opener from showing the stale
      // eager render; the viewer flow opens the popup itself
      // once the loader is in place.
      userspn_event.preventDefault();
      userspn_event.stopPropagation();
      userspn_user_register_fields_viewer_open($(userspn_viewer_btn));
      return;
    }

    var userspn_toggle = userspn_target.closest('.userspn-toggle');
    if (userspn_toggle) {
      var userspn_placeholder = $(userspn_toggle).siblings('.userspn-toggle-content').find('.userspn-user-register-fields-deferred');
      if (userspn_placeholder.length) {
        userspn_deferred_editor_load(userspn_placeholder.first());
      }
    }
  }, true);

  // If the placeholder is already visible once the page has
  // loaded (e.g. its subsection was auto-expanded from the URL),
  // load it without waiting for a click.
  $(window).on('load', function() {
    var userspn_placeholder = $('.userspn-user-register-fields-deferred');
    if (userspn_placeholder.length && userspn_placeholder.first().is(':visible')) {
      userspn_deferred_editor_load(userspn_placeholder.first());
    }
  });

  userspn_input_update();
})(jQuery);