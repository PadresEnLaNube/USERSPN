(function($) {
  'use strict';

  $(document).ready(function() {
    if ($('.userspn-password-checker').length) {
      var pass_view_state = false;
      // Caracteres seguros para WP (como en userspn-forms.js)
      var wp_safe_special_chars = '!@#$%^&*()_+-=[]{}|;:,.<>?';
      var wp_safe_chars_regex = new RegExp('^[a-zA-Z0-9' + wp_safe_special_chars.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ']+$');

      function userspn_pass_check_strength(pass) {
        var strength = 0;
        var password = $('.userspn-password-strength');
        var low_upper_case = password.closest('.userspn-password-checker').find('.low-upper-case i');
        var number = password.closest('.userspn-password-checker').find('.one-number i');
        var special_char = password.closest('.userspn-password-checker').find('.one-special-char i');
        var eight_chars = password.closest('.userspn-password-checker').find('.eight-character i');

        // Verificar si la contraseña contiene caracteres no seguros para WordPress (añadido)
        if (pass.length > 0 && !wp_safe_chars_regex.test(pass)) {
          var unsafe_chars = [];
          for (var i = 0; i < pass.length; i++) {
            var ch = pass[i];
            if (!wp_safe_chars_regex.test(ch)) {
              unsafe_chars.push(ch);
            }
          }
          var error_message = 'La contraseña contiene caracteres no permitidos: ' + unsafe_chars.join(', ') + '. Solo se permiten letras, números y estos símbolos: ' + wp_safe_special_chars;
          if (typeof userspn_get_main_message === 'function') {
            userspn_get_main_message(error_message);
          }
          // Resetear indicadores de fortaleza
          low_upper_case.text('radio_button_unchecked');
          number.text('radio_button_unchecked');
          special_char.text('radio_button_unchecked');
          eight_chars.text('radio_button_unchecked');
          $('.userspn-password-strength-bar').removeClass('userspn-progress-bar-warning userspn-progress-bar-success userspn-progress-bar-danger').css('width', '0%');
          return;
        }

        //If pass contains both lower and uppercase characters
        if (pass.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) {
          strength += 1;
          low_upper_case.text('task_alt');
        } else {
          low_upper_case.text('radio_button_unchecked');
        }

        //If it has numbers and characters
        if (pass.match(/([0-9])/)) {
          strength += 1;
          number.text('task_alt');
        } else {
          number.text('radio_button_unchecked');
        }

        //If it has one special character
        if (pass.match(/([!,%,&,@,#,$,^,*,?,_,~,|,¬,+,ç,-,€])/)) {
          strength += 1;
          special_char.text('task_alt');
        } else {
          special_char.text('radio_button_unchecked');
        }

        //If pass is greater than 7
        if (pass.length > 7) {
          strength += 1;
          eight_chars.text('task_alt');
        } else {
          eight_chars.text('radio_button_unchecked');
        }

        // If value is less than 2
        if (strength < 2) {
          $('.userspn-password-strength-bar').removeClass('userspn-progress-bar-warning userspn-progress-bar-success').addClass('userspn-progress-bar-danger').css('width', '10%');
        } else if (strength == 3) {
          $('.userspn-password-strength-bar').removeClass('userspn-progress-bar-success userspn-progress-bar-danger').addClass('userspn-progress-bar-warning').css('width', '60%');
        } else if (strength == 4) {
          $('.userspn-password-strength-bar').removeClass('userspn-progress-bar-warning userspn-progress-bar-danger').addClass('userspn-progress-bar-success').css('width', '100%');
        }
      }

      $(document).on('click', '.userspn-show-pass', function(e){
        e.preventDefault();
        var userspn_btn = $(this);
        var password_input = userspn_btn.siblings('.userspn-password-strength');

        if (pass_view_state) {
          password_input.attr('type', 'password');
          userspn_btn.find('i').text('visibility');
          pass_view_state = false;
        } else {
          password_input.attr('type', 'text');
          userspn_btn.find('i').text('visibility_off');
          pass_view_state = true;
        }
      });

      $(document).on('keyup', ('.userspn-password-strength'), function(e){
        var password_value = $(this).val();
        // Mostrar mensaje de caracteres no válidos si procede (añadido)
        if (typeof userspn_get_main_message === 'function') {
          if (password_value.length > 0 && !wp_safe_chars_regex.test(password_value)) {
            var unsafe_chars = [];
            for (var i = 0; i < password_value.length; i++) {
              var cc = password_value[i];
              if (!wp_safe_chars_regex.test(cc)) {
                unsafe_chars.push(cc);
              }
            }
            if (unsafe_chars.length > 0) {
              var err = 'Caracteres no permitidos: ' + unsafe_chars.join(', ') + '. Solo se permiten letras, números y estos símbolos: ' + wp_safe_special_chars;
              userspn_get_main_message(err);
            }
          }
        }

        userspn_pass_check_strength(password_value);

        if (!$('#userspn-popover-pass').is(':visible')) {
          $('#userspn-popover-pass, #userspn-popover-pass ul').fadeIn('slow');
        }

        if (!$('.userspn-show-pass').is(':visible')) {
          $('.userspn-show-pass').fadeIn('slow');
        }
      });
    }
    
    $(document).on('mouseover', '.userspn-input-star', function(e){
      if (!$(this).closest('.userspn-input-stars').hasClass('clicked')) {
        $(this).text('star');
        $(this).prevAll('.userspn-input-star').text('star');
      }
    });

    $(document).on('mouseout', '.userspn-input-stars', function(e){
      if (!$(this).hasClass('clicked')) {
        $(this).find('.userspn-input-star').text('star_border');
      }
    });

    $(document).on('click', '.userspn-input-star', function(e){
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();

      $(this).closest('.userspn-input-stars').addClass('clicked');
      $(this).closest('.userspn-input-stars').find('.userspn-input-star').text('star_border');
      $(this).text('star');
      $(this).prevAll('.userspn-input-star').text('star');
      $(this).closest('.userspn-input-stars').siblings('.userspn-input-hidden-stars').val($(this).prevAll('.userspn-input-star').length + 1);
    });

    $(document).on('change', '.userspn-input-hidden-stars', function(e){
      $(this).siblings('.userspn-input-stars').find('.userspn-input-star').text('star_border');
      $(this).siblings('.userspn-input-stars').find('.userspn-input-star').slice(0, $(this).val()).text('star');
    });

    // Register event listener unconditionally (delegated events work for dynamic content)
    $(document).on('change', '.userspn-field[data-userspn-parent~="this"]', function(e) {
      userspn_form_update();
    });

    // Call form update on document ready if fields exist
    if ($('.userspn-field[data-userspn-parent]').length) {
      userspn_form_update();
    }

    if ($('.userspn-html-multi-group').length) {
      $(document).on('click', '.userspn-html-multi-remove-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        var userspn_users_btn = $(this);

        if (userspn_users_btn.closest('.userspn-html-multi-wrapper').find('.userspn-html-multi-group').length > 1) {
          $(this).closest('.userspn-html-multi-group').remove();
        } else {
          $(this).closest('.userspn-html-multi-group').find('input, select, textarea').val('');
        }
      });

      $(document).on('click', '.userspn-html-multi-add-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        $(this).closest('.userspn-html-multi-wrapper').find('.userspn-html-multi-group:first').clone().insertAfter($(this).closest('.userspn-html-multi-wrapper').find('.userspn-html-multi-group:last'));
        $(this).closest('.userspn-html-multi-wrapper').find('.userspn-html-multi-group:last').find('input, select, textarea').val('');

        $(this).closest('.userspn-html-multi-wrapper').find('.userspn-input-range').each(function(index, element) {
          $(this).siblings('.userspn-input-range-output').html($(this).val());
        });
      });

      $('.userspn-html-multi-wrapper').sortable({handle: '.userspn-multi-sorting'});

      $(document).on('sortstop', '.userspn-html-multi-wrapper', function(event, ui){
        userspn_get_main_message(userspn_i18n.ordered_element);
      });
    }

    if ($('.userspn-input-range').length) {
      $('.userspn-input-range').each(function(index, element) {
        $(this).siblings('.userspn-input-range-output').html($(this).val());
      });

      $(document).on('input', '.userspn-input-range', function(e) {
        $(this).siblings('.userspn-input-range-output').html($(this).val());
      });
    }

    // Upload fields (Forms media fields and raw file inputs): intuitive drop
    // zone, drag and drop, and per-file rows with minimalist icon actions.
    {
      var userspn_upload_types = {
        image: {btn: 'userspn-image-btn', library: 'image', select: 'select_image', select_multiple: 'select_images'},
        video: {btn: 'userspn-video-btn', library: 'video', select: 'select_video', select_multiple: 'select_videos'},
        audio: {btn: 'userspn-audio-btn', library: 'audio', select: 'select_audio', select_multiple: 'select_audios'},
        file: {btn: 'userspn-file-btn', library: null, select: 'select_file', select_multiple: 'select_files'}
      };

      function userspn_upload_escape_html(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
      }

      function userspn_upload_escape_attr(text) {
        return userspn_upload_escape_html(text).replace(/"/g, '&quot;');
      }

      function userspn_upload_format_size(bytes) {
        if (bytes === null || bytes === undefined || bytes === '' || isNaN(bytes)) {
          return '';
        }
        var units = ['B', 'KB', 'MB', 'GB', 'TB'];
        var i = 0;
        bytes = parseFloat(bytes);
        while (bytes >= 1024 && i < units.length - 1) {
          bytes = bytes / 1024;
          i++;
        }
        return (i === 0 ? bytes : bytes.toFixed(1)) + ' ' + units[i];
      }

      function userspn_upload_icon(mime, type) {
        if (mime) {
          if (mime.indexOf('video/') === 0) { return 'movie'; }
          if (mime.indexOf('audio/') === 0) { return 'audiotrack'; }
          if (mime.indexOf('image/') === 0) { return 'image'; }
          if (mime === 'application/pdf') { return 'picture_as_pdf'; }
        }
        if (type === 'video') { return 'movie'; }
        if (type === 'audio') { return 'audiotrack'; }
        if (type === 'image') { return 'image'; }
        return 'insert_drive_file';
      }

      function userspn_upload_row(block, attachment) {
        var type = block.attr('data-userspn-upload-type');
        var icon_html;
        if (type === 'image' && attachment.thumb) {
          icon_html = '<img class="userspn-upload-item-thumb" src="' + userspn_upload_escape_attr(attachment.thumb) + '" alt="">';
        } else {
          icon_html = '<i class="material-icons-outlined" aria-hidden="true">' + userspn_upload_icon(attachment.mime, type) + '</i>';
        }
        var remove_label = (userspn_i18n.upload_remove || 'Remove') + (attachment.name ? ': ' + attachment.name : '');
        return '<div class="userspn-upload-item" data-userspn-upload-id="' + userspn_upload_escape_attr(attachment.id) + '">' +
          '<span class="userspn-upload-item-icon">' + icon_html + '</span>' +
          '<span class="userspn-upload-item-meta">' +
            '<span class="userspn-upload-item-name">' + userspn_upload_escape_html(attachment.name) + '</span>' +
            (attachment.size ? '<span class="userspn-upload-item-size">' + userspn_upload_escape_html(attachment.size) + '</span>' : '') +
          '</span>' +
          '<button type="button" class="userspn-upload-remove userspn-tooltip" data-userspn-upload-remove title="' + userspn_upload_escape_attr(remove_label) + '" aria-label="' + userspn_upload_escape_attr(remove_label) + '"><i class="material-icons-outlined" aria-hidden="true">close</i></button>' +
        '</div>';
      }

      function userspn_upload_tooltips(block) {
        if ($.fn.tooltipster) {
          block.find('.userspn-tooltip').tooltipster({maxWidth: 300, delayTouch: [0, 4000], customClass: 'userspn-tooltip'});
        }
      }

      function userspn_upload_zone_label(block, has_files) {
        var zone = block.find('.userspn-upload-zone');
        var label = has_files ? zone.attr('data-userspn-upload-edit') : zone.attr('data-userspn-upload-add');
        zone.find('.userspn-upload-zone-label').text(label);
        zone.attr('aria-label', label);
      }

      function userspn_upload_sync(block) {
        var ids = [];
        block.find('.userspn-upload-item').each(function() {
          var id = $(this).attr('data-userspn-upload-id');
          if (id) {
            ids.push(id);
          }
        });
        block.find('.userspn-upload-value').val(ids.join(',')).trigger('change');
        userspn_upload_zone_label(block, ids.length > 0);
      }

      function userspn_upload_open_frame(block) {
        var type = block.attr('data-userspn-upload-type');
        var config = userspn_upload_types[type];
        if (!config || typeof wp === 'undefined' || !wp.media) {
          return;
        }
        var multiple = block.attr('data-userspn-upload-multiple') === 'true';
        var frame_config = {
          title: multiple ? userspn_i18n[config.select_multiple] : userspn_i18n[config.select],
          multiple: multiple
        };
        if (config.library) {
          frame_config.library = {type: config.library};
        }
        var upload_frame = wp.media(frame_config);
        upload_frame.states.add([
          new wp.media.controller.Library({
            id: 'post-gallery',
            title: multiple ? userspn_i18n[config.select_multiple] : userspn_i18n[config.select],
            priority: 20,
            toolbar: 'main-gallery',
            filterable: 'uploaded',
            library: wp.media.query(frame_config.library),
            multiple: multiple ? 'reset' : 'false',
            editable: true,
            allowLocalEdits: true,
            displaySettings: true,
            displayUserSettings: true
          })
        ]);
        upload_frame.on('select', function() {
          var attachments = upload_frame.state().get('selection').toJSON();
          var list = block.find('.userspn-upload-list');
          list.html('');
          $.each(attachments, function(index, attachment) {
            var thumb = '';
            if (attachment.sizes && attachment.sizes.thumbnail) {
              thumb = attachment.sizes.thumbnail.url;
            } else if (attachment.sizes && attachment.sizes.medium) {
              thumb = attachment.sizes.medium.url;
            }
            list.append(userspn_upload_row(block, {
              id: attachment.id,
              name: attachment.title || attachment.filename || '',
              mime: attachment.mime || '',
              size: attachment.filesizeHumanReadable || userspn_upload_format_size(attachment.filesize),
              thumb: thumb
            }));
          });
          userspn_upload_sync(block);
          userspn_upload_tooltips(block);
        });
        upload_frame.open();
      }

      function userspn_upload_set_waiting(block, waiting) {
        var loader = block.find('.userspn-waiting');
        if (waiting) {
          loader.removeClass('userspn-display-none').addClass('userspn-display-block');
          block.addClass('userspn-upload-uploading');
        } else {
          loader.addClass('userspn-display-none').removeClass('userspn-display-block');
          block.removeClass('userspn-upload-uploading');
        }
      }

      function userspn_upload_send(block, files) {
        if (typeof wpApiSettings === 'undefined' || !wpApiSettings.nonce || !wpApiSettings.root) {
          // No REST credentials on this screen: fall back to the media frame,
          // which has its own drag and drop uploader.
          userspn_upload_open_frame(block);
          return;
        }
        var multiple = block.attr('data-userspn-upload-multiple') === 'true';
        var list = block.find('.userspn-upload-list');
        var queue = Array.prototype.slice.call(files);
        if (!multiple) {
          queue = queue.slice(0, 1);
          list.html('');
        }
        userspn_upload_set_waiting(block, true);
        var upload_next = function() {
          if (!queue.length) {
            userspn_upload_set_waiting(block, false);
            userspn_upload_sync(block);
            userspn_upload_tooltips(block);
            return;
          }
          var file = queue.shift();
          var form_data = new FormData();
          form_data.append('file', file, file.name);
          $.ajax({
            url: wpApiSettings.root + 'wp/v2/media',
            method: 'POST',
            data: form_data,
            processData: false,
            contentType: false,
            beforeSend: function(xhr) {
              xhr.setRequestHeader('X-WP-Nonce', wpApiSettings.nonce);
            }
          }).done(function(response) {
            var thumb = '';
            if (response.media_details && response.media_details.sizes && response.media_details.sizes.thumbnail) {
              thumb = response.media_details.sizes.thumbnail.source_url;
            }
            list.append(userspn_upload_row(block, {
              id: response.id,
              name: (response.title && response.title.rendered) || response.slug || file.name,
              mime: response.mime_type || file.type || '',
              size: userspn_upload_format_size(response.media_details ? response.media_details.filesize : file.size),
              thumb: thumb
            }));
            upload_next();
          }).fail(function() {
            userspn_upload_set_waiting(block, false);
            userspn_upload_sync(block);
            if (typeof userspn_get_main_message === 'function') {
              userspn_get_main_message(userspn_i18n.an_error_has_occurred);
            }
          });
        };
        upload_next();
      }

      function userspn_upload_raw_render(block) {
        var input = block.find('.userspn-upload-native').get(0);
        var list = block.find('.userspn-upload-list');
        list.html('');
        if (input && input.files && input.files.length) {
          var file = input.files[0];
          list.append(userspn_upload_row(block, {
            id: '',
            name: file.name,
            mime: file.type || '',
            size: userspn_upload_format_size(file.size),
            thumb: ''
          }));
          userspn_upload_tooltips(block);
        }
        userspn_upload_zone_label(block, list.find('.userspn-upload-item').length > 0);
      }

      $(document).on('click', '.userspn-image-btn, .userspn-video-btn, .userspn-audio-btn, .userspn-file-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        var block = $(this).closest('.userspn-upload');
        if (!block.length || block.hasClass('userspn-upload-disabled')) {
          return;
        }
        userspn_upload_open_frame(block);
      });

      $(document).on('click', '.userspn-upload-raw-zone', function() {
        var block = $(this).closest('.userspn-upload');
        if (block.hasClass('userspn-upload-disabled')) {
          return;
        }
        block.find('.userspn-upload-native').trigger('click');
      });

      $(document).on('change', '.userspn-upload-native', function() {
        userspn_upload_raw_render($(this).closest('.userspn-upload'));
      });

      $(document).on('click', '[data-userspn-upload-remove]', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var block = $(this).closest('.userspn-upload');
        var item = $(this).closest('.userspn-upload-item');
        if (block.hasClass('userspn-upload-raw')) {
          block.find('.userspn-upload-native').val('');
          item.remove();
          userspn_upload_zone_label(block, false);
        } else {
          item.remove();
          userspn_upload_sync(block);
        }
      });

      $(document).on('keydown', '.userspn-upload-zone', function(e) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
          e.preventDefault();
          $(this).trigger('click');
        }
      });

      $(document).on('dragenter dragover', '.userspn-upload-zone', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('userspn-upload-dragover');
      });

      $(document).on('dragleave', '.userspn-upload-zone', function(e) {
        if (e.relatedTarget && $.contains(this, e.relatedTarget)) {
          return;
        }
        $(this).removeClass('userspn-upload-dragover');
      });

      $(document).on('drop', '.userspn-upload-zone', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var zone = $(this);
        zone.removeClass('userspn-upload-dragover');
        var block = zone.closest('.userspn-upload');
        if (block.hasClass('userspn-upload-disabled')) {
          return;
        }
        var transfer = e.originalEvent ? e.originalEvent.dataTransfer : null;
        if (!transfer || !transfer.files || !transfer.files.length) {
          return;
        }
        if (block.hasClass('userspn-upload-raw')) {
          var input = block.find('.userspn-upload-native').get(0);
          try {
            input.files = transfer.files;
          } catch (err) {}
          userspn_upload_raw_render(block);
        } else {
          userspn_upload_send(block, transfer.files);
        }
      });
    }




    // Audio recorder functionality (añadido desde userspn-forms.js)
    if ($('.userspn-audio-recorder-wrapper').length) {
      var mediaRecorder;
      var audioChunks = [];
      var audioBlob;
      var audioElement;
      var isRecording = false;
      var recordingTimer;
      var recordingTime = 0;

      var canvas = $('.userspn-audio-canvas');
      if (canvas.length) {
        var canvasElement = canvas[0];
        var canvasContext = canvasElement.getContext('2d');
        var audioContext;
        var analyser;
        var dataArray;
        var animationFrame;
      }

      $(document).on('click', '.userspn-start-recording', function(e) {
        e.preventDefault();
        var btn = $(this);
        var wrapper = btn.closest('.userspn-audio-recorder-wrapper');
        var statusEl = wrapper.find('.userspn-recording-status');
        var timerEl = wrapper.find('.userspn-recording-time');
        var visualizer = wrapper.find('.userspn-audio-recorder-visualizer');
        var timer = wrapper.find('.userspn-audio-recorder-timer');

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          if (typeof userspn_get_main_message === 'function') {
            userspn_get_main_message('Tu navegador no soporta grabación de audio.');
          }
          return;
        }

        navigator.mediaDevices.getUserMedia({ audio: true })
          .then(function(stream) {
            mediaRecorder = new MediaRecorder(stream);
            audioChunks = [];

            mediaRecorder.ondataavailable = function(event) {
              if (event.data.size > 0) {
                audioChunks.push(event.data);
              }
            };

            mediaRecorder.onstop = function() {
              audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
              var audioUrl = URL.createObjectURL(audioBlob);
              if (audioElement) {
                audioElement.pause();
                audioElement.src = '';
              }
              audioElement = new Audio(audioUrl);

              wrapper.find('.userspn-stop-recording').hide();
              wrapper.find('.userspn-play-audio').show();
              wrapper.find('.userspn-transcribe-audio').show();
              wrapper.find('.userspn-audio-transcription-controls').show();
              statusEl.text('Grabación completada');

              var reader = new FileReader();
              reader.onloadend = function() {
                var base64data = reader.result;
                wrapper.find('input[name$="_audio_data"]').val(base64data);
              };
              reader.readAsDataURL(audioBlob);

              stream.getTracks().forEach(function(track){ track.stop(); });
            };

            mediaRecorder.start();
            isRecording = true;

            btn.hide();
            wrapper.find('.userspn-stop-recording').show();
            wrapper.find('.userspn-play-audio').hide();
            wrapper.find('.userspn-stop-audio').hide();
            wrapper.find('.userspn-audio-transcription-controls').hide();
            statusEl.text('Grabando...');
            visualizer.show();
            timer.show();

            recordingTime = 0;
            recordingTimer = setInterval(function() {
              recordingTime++;
              var minutes = Math.floor(recordingTime / 60);
              var seconds = recordingTime % 60;
              timerEl.text((minutes < 10 ? '0' : '') + minutes + ':' + (seconds < 10 ? '0' : '') + seconds);
            }, 1000);

            if (canvas.length && !audioContext) {
              audioContext = new (window.AudioContext || window.webkitAudioContext)();
              analyser = audioContext.createAnalyser();
              var source = audioContext.createMediaStreamSource(stream);
              source.connect(analyser);
              analyser.fftSize = 256;
              dataArray = new Uint8Array(analyser.frequencyBinCount);

              function draw() {
                if (!isRecording) return;
                animationFrame = requestAnimationFrame(draw);
                analyser.getByteFrequencyData(dataArray);
                canvasContext.fillStyle = 'rgb(200, 200, 200)';
                canvasContext.fillRect(0, 0, canvasElement.width, canvasElement.height);
                var barWidth = (canvasElement.width / dataArray.length) * 2.5;
                var barHeight;
                var x = 0;
                for (var i = 0; i < dataArray.length; i++) {
                  barHeight = dataArray[i] / 2;
                  canvasContext.fillStyle = 'rgb(50, 50, ' + (barHeight + 100) + ')';
                  canvasContext.fillRect(x, canvasElement.height - barHeight, barWidth, barHeight);
                  x += barWidth + 1;
                }
              }
              draw();
            }
          })
          .catch(function(err) {
            if (typeof userspn_get_main_message === 'function') {
              userspn_get_main_message('Error al acceder al micrófono: ' + err.message);
            }
          });
      });

      $(document).on('click', '.userspn-stop-recording', function(e) {
        e.preventDefault();
        var wrapper = $(this).closest('.userspn-audio-recorder-wrapper');
        if (mediaRecorder && isRecording) {
          mediaRecorder.stop();
          isRecording = false;
          clearInterval(recordingTimer);
          if (animationFrame) {
            cancelAnimationFrame(animationFrame);
            animationFrame = null;
          }
          if (audioContext) {
            audioContext.close();
            audioContext = null;
          }
        }
      });

      $(document).on('click', '.userspn-play-audio', function(e) {
        e.preventDefault();
        var wrapper = $(this).closest('.userspn-audio-recorder-wrapper');
        if (audioElement) {
          audioElement.play();
          wrapper.find('.userspn-stop-audio').show();
          wrapper.find('.userspn-play-audio').hide();
        }
      });

      $(document).on('click', '.userspn-stop-audio', function(e) {
        e.preventDefault();
        var wrapper = $(this).closest('.userspn-audio-recorder-wrapper');
        if (audioElement) {
          audioElement.pause();
          audioElement.currentTime = 0;
          wrapper.find('.userspn-stop-audio').hide();
          wrapper.find('.userspn-play-audio').show();
        }
      });

      $(document).on('click', '.userspn-transcribe-audio', function(e) {
        e.preventDefault();
        var wrapper = $(this).closest('.userspn-audio-recorder-wrapper');
        var btn = $(this);
        var loading = wrapper.find('.userspn-audio-transcription-loading');
        var result = wrapper.find('.userspn-audio-transcription-result textarea');
        var error = wrapper.find('.userspn-audio-transcription-error');
        var success = wrapper.find('.userspn-audio-transcription-success');

        if (!audioBlob) {
          if (typeof userspn_get_main_message === 'function') {
            userspn_get_main_message('No hay audio grabado para transcribir.');
          }
          return;
        }

        btn.prop('disabled', true);
        loading.show();
        error.hide();
        success.hide();

        var formData = new FormData();
        formData.append('action', 'userspn_transcribe_audio');
        formData.append('audio_data', audioBlob);
        formData.append('audio_nonce', (typeof userspn_audio_recorder_vars !== 'undefined' ? userspn_audio_recorder_vars.ajax_nonce : ''));

        $.ajax({
          url: (typeof userspn_audio_recorder_vars !== 'undefined' ? userspn_audio_recorder_vars.ajax_url : ''),
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          success: function(response) {
            loading.hide();
            if (response && response.success) {
              result.val(response.data.transcription);
              success.find('.userspn-success-message').text((response.data && response.data.message) ? response.data.message : 'Transcripción completada');
              success.show();
            } else {
              error.find('.userspn-error-message').text((response && response.data) ? response.data : 'Error en la transcripción');
              error.show();
            }
            btn.prop('disabled', false);
          },
          error: function() {
            loading.hide();
            error.find('.userspn-error-message').text('Error al conectar con el servidor');
            error.show();
            btn.prop('disabled', false);
          }
        });
      });

      $(document).on('click', '.userspn-clear-transcription', function(e) {
        e.preventDefault();
        var wrapper = $(this).closest('.userspn-audio-recorder-wrapper');
        wrapper.find('.userspn-audio-transcription-result textarea').val('');
        wrapper.find('.userspn-audio-transcription-error').hide();
        wrapper.find('.userspn-audio-transcription-success').hide();
      });
    }

    // Tags functionality (añadido desde userspn-forms.js)
    if ($('.userspn-tags-wrapper').length) {
      $(document).on('keydown', '.userspn-tags-input', function(e) {
        var input = $(this);
        var wrapper = input.closest('.userspn-tags-wrapper');
        var display = wrapper.find('.userspn-tags-display');
        var hiddenInput = wrapper.find('input[name$="_tags_array"]');
        var tagsArray = [];
        try { tagsArray = JSON.parse(hiddenInput.val() || '[]'); } catch (err) { tagsArray = []; }

        if (e.key === 'Enter' || e.key === ',') {
          e.preventDefault();
          var tagValue = input.val().trim().replace(',', '');
          if (tagValue && tagsArray.indexOf(tagValue) === -1) {
            tagsArray.push(tagValue);
            display.append(
              '<span class="userspn-tag">' +
                escapeHtml(tagValue) +
                '<i class="material-icons-outlined userspn-tag-remove">close</i>' +
              '</span>'
            );
            hiddenInput.val(JSON.stringify(tagsArray));
            input.val('');
          }
        }
      });

      $(document).on('click', '.userspn-tag-remove', function(e) {
        e.preventDefault();
        var tagEl = $(this).closest('.userspn-tag');
        var wrapper = tagEl.closest('.userspn-tags-wrapper');
        var hiddenInput = wrapper.find('input[name$="_tags_array"]');
        var tagsArray = [];
        try { tagsArray = JSON.parse(hiddenInput.val() || '[]'); } catch (err) { tagsArray = []; }
        var tagText = tagEl.clone().children().remove().end().text().trim();
        tagsArray = tagsArray.filter(function(tag) { return tag !== tagText; });
        tagEl.remove();
        hiddenInput.val(JSON.stringify(tagsArray));
      });

      function escapeHtml(text) {
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
      }

      $(document).on('focus', '.userspn-tags-input', function() {
        var wrapper = $(this).closest('.userspn-tags-wrapper');
        var suggestions = wrapper.find('.userspn-tags-suggestions');
        // Placeholder para futuras sugerencias
      });
    }

    // CPT SEARCH FUNCTIONALITY
    if (typeof userspn_cpts !== 'undefined') {
      // Initialize search functionality for each CPT
      Object.keys(userspn_cpts).forEach(function(cptKey) {
        var cptName = userspn_cpts[cptKey];
        var searchToggleSelector = '.userspn-' + cptKey + '-search-toggle';
        var searchInputSelector = '.userspn-' + cptKey + '-search-input';
        var searchWrapperSelector = '.userspn-' + cptKey + '-search-wrapper';
        var listSelector = '.userspn-' + cptKey + '-list';
        var listWrapperSelector = '.userspn-' + cptKey + '-list-wrapper';
        var addNewSelector = '.userspn-add-new-cpt';

        // Only initialize if elements exist
        if ($(searchToggleSelector).length) {
          
          // Toggle search input visibility
          $(document).on('click', searchToggleSelector, function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            var searchToggle = $(this);
            var searchInput = searchToggle.siblings(searchInputSelector);
            var searchWrapper = searchToggle.closest(searchWrapperSelector);
            var list = searchToggle.closest(listSelector);
            var listWrapper = list.find(listWrapperSelector);
            var itemsList = listWrapper.find('ul');

            if (searchInput.hasClass('userspn-display-none')) {
              // Show search input
              searchInput.removeClass('userspn-display-none').focus();
              searchToggle.text('close');
              searchWrapper.addClass('userspn-search-active');
            } else {
              // Hide search input and clear filter
              searchInput.addClass('userspn-display-none').val('');
              searchToggle.text('search');
              searchWrapper.removeClass('userspn-search-active');
              
              // Show all items
              itemsList.find('li').show();
            }
          });

          // Filter items on keyup
          $(document).on('keyup', searchInputSelector, function(e) {
            var searchInput = $(this);
            var searchTerm = searchInput.val().toLowerCase().trim();
            var list = searchInput.closest(listSelector);
            var listWrapper = list.find(listWrapperSelector);
            var itemsList = listWrapper.find('ul');
            var items = itemsList.find('li:not(' + addNewSelector + ')');

            if (searchTerm === '') {
              // Show all items when search is empty
              items.show();
            } else {
              // Filter items based on title
              items.each(function() {
                var itemTitle = $(this).find('.userspn-display-inline-table a span').first().text().toLowerCase();
                if (itemTitle.includes(searchTerm)) {
                  $(this).show();
                } else {
                  $(this).hide();
                }
              });
            }

            // Always show the "Add new" item
            itemsList.find(addNewSelector).show();
          });

          // Close search on escape key
          $(document).on('keydown', searchInputSelector, function(e) {
            if (e.keyCode === 27) { // Escape key
              var searchInput = $(this);
              var searchToggle = searchInput.siblings(searchToggleSelector);
              var searchWrapper = searchInput.closest(searchWrapperSelector);
              var list = searchInput.closest(listSelector);
              var listWrapper = list.find(listWrapperSelector);
              var itemsList = listWrapper.find('ul');

              searchInput.addClass('userspn-display-none').val('');
              searchToggle.text('search');
              searchWrapper.removeClass('userspn-search-active');
              
              // Show all items
              itemsList.find('li').show();
            }
          });
                }
      });

      // Single unified click outside handler for all search wrappers
      $(document).on('click', function(e) {
        var clickedInsideSearch = false;
        var activeSearchInput = null;
        var activeSearchToggle = null;
        var activeSearchWrapper = null;
        var activeList = null;
        var activeListWrapper = null;
        var activeItemsList = null;

        // Check if clicked inside any search wrapper
        Object.keys(userspn_cpts).forEach(function(cptKey) {
          var searchWrapperSelector = '.userspn-' + cptKey + '-search-wrapper';
          var searchInputSelector = '.userspn-' + cptKey + '-search-input';
          var searchToggleSelector = '.userspn-' + cptKey + '-search-toggle';
          var listSelector = '.userspn-userspn_' + cptKey + '-list';
          var listWrapperSelector = '.userspn-userspn_' + cptKey + '-list-wrapper';

          if ($(e.target).closest(searchWrapperSelector).length) {
            clickedInsideSearch = true;
          }

          // Find active search input
          var searchInput = $(searchInputSelector + ':not(.userspn-display-none)');
          if (searchInput.length && !activeSearchInput) {
            activeSearchInput = searchInput;
            activeSearchToggle = searchInput.siblings(searchToggleSelector);
            activeSearchWrapper = searchInput.closest(searchWrapperSelector);
            activeList = searchInput.closest(listSelector);
            activeListWrapper = activeList.find(listWrapperSelector);
            activeItemsList = activeListWrapper.find('ul');
          }
        });

        // Close search if clicked outside
        if (!clickedInsideSearch && activeSearchInput) {
          activeSearchInput.addClass('userspn-display-none').val('');
          activeSearchToggle.text('search');
          activeSearchWrapper.removeClass('userspn-search-active');
          
          // Show all items
          activeItemsList.find('li').show();
        }
      });
    }
  });

  $(document).on('click', '.userspn-toggle', function(e) {
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();

    var userspn_toggle = $(this);

    if (userspn_toggle.find('i').length) {
      if (userspn_toggle.siblings('.userspn-toggle-content').is(':visible')) {
        userspn_toggle.find('i').text('add');
      } else {
        userspn_toggle.find('i').text('clear');
      }
    }

    userspn_toggle.siblings('.userspn-toggle-content').fadeToggle();
  });

  // ── Auto-expand settings section from URL ?section= parameter ──
  // Format: ?section=parent_id.child_id (dot-separated for nested sections)
  (function () {
    var params = new URLSearchParams(window.location.search);
    var sectionParam = params.get('section');
    if (!sectionParam) return;

    var sectionIds = sectionParam.split('.');

    setTimeout(function () {
      var $lastSection = null;

      for (var i = 0; i < sectionIds.length; i++) {
        var $section = $('#' + sectionIds[i]);
        if (!$section.length) continue;

        var $content = $section.children('.userspn-toggle-content');
        var $toggle = $section.children('.userspn-toggle');

        if ($content.length && $content.is(':hidden')) {
          $content.removeClass('userspn-display-none-soft').show();
          if ($toggle.find('i').length) {
            $toggle.find('i').first().text('clear');
          }
        }

        $lastSection = $section;
      }

      if ($lastSection && $lastSection.length) {
        $('html, body').animate({
          scrollTop: $lastSection.offset().top - 40
        }, 400);
      }
    }, 300);
  })();

  $(document).on('click', '.userspn-assign-role-btn, .userspn-remove-role-btn', function (e) {
    e.preventDefault(); e.stopPropagation();
    var $button = $(this), isAssign = $button.hasClass('userspn-assign-role-btn');
    var inputId = $button.data('input-id'), $select = $('#userspn_user_select_' + inputId);
    var $nonce = $button.closest('.userspn-role-actions').find('.userspn-role-nonce');
    var selectedUsers = $select.val();
    if (!selectedUsers || selectedUsers.length === 0) { showUserspnRoleMessage('Please select at least one user', 'error'); return; }
    $button.prop('disabled', true);
    $.ajax({
      url: userspn_ajax.ajax_url, type: 'POST',
      data: { action: 'userspn_ajax', userspn_ajax_type: 'userspn_assign_role', userspn_ajax_nonce: $('#userspn_nonce').val(), userspn_role_nonce: $nonce.val(), user_ids: selectedUsers, role: $select.data('role'), action_type: isAssign ? 'assign' : 'remove' },
      success: function (response) {
        try { var data = typeof response === 'string' ? JSON.parse(response) : response;
          if (data.success) { showUserspnRoleMessage(data.message, 'success'); $select.find('option:selected').each(function () { var $option = $(this); if (isAssign) { if (!$option.text().includes('✓')) { $option.text($option.text() + ' ✓'); $option.attr('data-has-role', 'true'); } } else { $option.text($option.text().replace(' ✓', '')); $option.removeAttr('data-has-role'); } }); $select.val(null).trigger('change'); setTimeout(function () { location.reload(); }, 1500); }
          else { showUserspnRoleMessage(data.message || data.error_content || 'An error occurred', 'error'); }
        } catch (e) { showUserspnRoleMessage('Error parsing server response', 'error'); }
      },
      error: function () { showUserspnRoleMessage('Connection error. Please try again.', 'error'); },
      complete: function () { $button.prop('disabled', false); }
    });
  });
  $(document).on('mousedown', '.userspn-user-role-select', function (e) { e.stopPropagation(); });
  function showUserspnRoleMessage(message, type) {
    var $message = $('.userspn-role-message');
    var className = type === 'error' ? 'userspn-color-red' : 'userspn-color-green';
    $message.removeClass('userspn-display-none-soft').html('<p class="' + className + '">' + message + '</p>');
    setTimeout(function () { $message.addClass('userspn-display-none-soft'); }, 5000);
  }
})(jQuery);
