/**
 * Craft Shop: seller admin scripts (jQuery).
 * Inline table edits, visibility switches, order statuses and the theme editor with a live preview.
 */
(function ($) {
  'use strict';

  $.ajaxSetup({
    headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
    dataType: 'json',
  });

  var Toast = {
    $el: $('.js-toast'),
    timer: null,
    show: function (text, isError) {
      clearTimeout(this.timer);
      this.$el.text(text).toggleClass('toast--error', !!isError).addClass('toast--visible');
      this.timer = setTimeout(function () {
        Toast.$el.removeClass('toast--visible');
      }, 2800);
    },
  };

  /** Server error. When the session has expired (401), go back to the sign-in page. */
  function handleError(xhr) {
    var data = xhr.responseJSON || {};
    if (xhr.status === 401 && data.redirect) {
      window.location.href = data.redirect;
      return;
    }
    Toast.show(data.error || 'Could not save. Please try again.', true);
  }

  // ---------------------------------------------------------------- inline price and stock edit

  var InlineEdit = {
    init: function () {
      $(document)
        .on('click', '.js-inline-edit .inline-edit__value', function () {
          InlineEdit.start($(this).closest('.js-inline-edit'));
        })
        .on('keydown', '.inline-edit__input', function (event) {
          var $cell = $(this).closest('.js-inline-edit');
          if (event.key === 'Enter') {
            event.preventDefault();
            InlineEdit.save($cell);
          } else if (event.key === 'Escape') {
            InlineEdit.cancel($cell);
          }
        })
        .on('blur', '.inline-edit__input', function () {
          var $cell = $(this).closest('.js-inline-edit');
          // blur after Enter/Esc: the cell is already saving or closed
          if ($cell.data('editing') && !$cell.data('saving')) InlineEdit.save($cell);
        });
    },

    start: function ($cell) {
      var $input = $('<input class="inline-edit__input" type="text">')
        .val($cell.data('raw'))
        .attr('aria-label', $cell.data('label'))
        .attr('inputmode', $cell.data('field') === 'price' ? 'decimal' : 'numeric');
      $cell.data('editing', true).find('.inline-edit__value').prop('hidden', true);
      $cell.append($input);
      $input.trigger('focus').trigger('select');
    },

    cancel: function ($cell) {
      $cell.data('editing', false).removeClass('inline-edit--error');
      $cell.find('.inline-edit__input').remove();
      $cell.find('.inline-edit__value').prop('hidden', false).trigger('focus');
    },

    save: function ($cell) {
      var $input = $cell.find('.inline-edit__input');
      var value = $.trim($input.val());
      if (value === String($cell.data('raw'))) {
        InlineEdit.cancel($cell);
        return;
      }

      $cell.data('saving', true).addClass('inline-edit--saving');
      $.post($cell.data('url'), { field: $cell.data('field'), value: value })
        .done(function (data) {
          $cell.data('raw', data.raw).attr('data-raw', data.raw);
          $cell.find('.inline-edit__value').text(data.display);
          if ($cell.data('field') === 'stock') {
            $cell.toggleClass('inline-edit--warning', parseInt(data.raw, 10) < 5);
          }
          InlineEdit.cancel($cell);
          $cell.removeClass('inline-edit--saved');
          void $cell[0].offsetWidth;
          $cell.addClass('inline-edit--saved');
          Toast.show('Saved: ' + data.display);
        })
        .fail(function (xhr) {
          $cell.addClass('inline-edit--error');
          $input.trigger('focus');
          handleError(xhr);
        })
        .always(function () {
          $cell.data('saving', false).removeClass('inline-edit--saving');
        });
    },
  };

  // ---------------------------------------------------------------- product visibility

  function initToggles() {
    $(document).on('change', '.js-toggle-active', function () {
      var $input = $(this);
      var active = $input.is(':checked');
      $.post($input.data('url'), { field: 'active', value: active ? 1 : 0 })
        .done(function (data) {
          $input.siblings('.switch__label').text(data.display);
          $input.closest('tr').toggleClass('data-table__row--muted', !active);
          Toast.show(active ? 'The product is visible in the shop.' : 'The product is hidden from the shop.');
        })
        .fail(function (xhr) {
          $input.prop('checked', !active);
          handleError(xhr);
        });
    });
  }

  // ---------------------------------------------------------------- order status

  function initOrderStatus() {
    $(document).on('change', '.js-order-status', function () {
      var $select = $(this);
      var previous = $select.data('current');
      var status = $select.val();

      if (status === 'cancelled' && !window.confirm('Cancel this order? The goods will go back in stock.')) {
        $select.val(previous);
        return;
      }

      $select.addClass('status-select--busy').prop('disabled', true);
      $.post($select.data('url'), { status: status })
        .done(function (data) {
          $select
            .removeClass('status-select--' + previous)
            .addClass('status-select--' + data.status)
            .data('current', data.status);
          Toast.show('Status: ' + data.label);
        })
        .fail(function (xhr) {
          $select.val(previous);
          handleError(xhr);
        })
        .always(function () {
          $select.removeClass('status-select--busy').prop('disabled', false);
        });
    });
  }

  // ---------------------------------------------------------------- product form

  function initHuePreview() {
    $(document).on('input', '.js-hue', function () {
      $('.js-hue-preview').css('--hue', this.value);
    });
  }

  // ---------------------------------------------------------------- theme editor

  var ThemeEditor = {
    $form: $('.js-theme-form'),
    $frame: $('.js-theme-frame'),
    request: null,
    dirty: false,

    init: function () {
      if (!this.$form.length) return;

      var schedule = (function () {
        var timer;
        return function () {
          clearTimeout(timer);
          timer = setTimeout(ThemeEditor.preview, 150);
        };
      })();

      this.$form
        .on('input change', 'input, select, textarea', function () {
          ThemeEditor.syncOutputs();
          ThemeEditor.setDirty(true);
          schedule();
        })
        .on('submit', function (event) {
          event.preventDefault();
          ThemeEditor.save();
        })
        .on('click', '.js-theme-reset', function () {
          ThemeEditor.reset();
        });

      $('.js-preview-size').on('click', function () {
        $('.js-preview-size').removeClass('segmented__button--active');
        $(this).addClass('segmented__button--active');
        ThemeEditor.$frame.css('width', $(this).data('width'));
      });

      // The preview reports that it has loaded (also after a link click inside the iframe)
      window.addEventListener('message', function (event) {
        if (event.origin === window.location.origin && event.data && event.data.type === 'craftshop:preview-ready') {
          ThemeEditor.preview();
        }
      });

      window.addEventListener('beforeunload', function (event) {
        if (ThemeEditor.dirty) event.preventDefault();
      });
    },

    data: function () {
      return this.$form.serialize();
    },

    /** PHP computes the CSS variables (e.g. the button text colour), and we send them to the iframe. */
    preview: function () {
      if (ThemeEditor.request) ThemeEditor.request.abort();
      ThemeEditor.request = $.post(ThemeEditor.$form.data('preview-url'), ThemeEditor.data())
        .done(function (data) {
          ThemeEditor.showErrors(data.errors);
          var frame = ThemeEditor.$frame[0];
          if (frame && frame.contentWindow) {
            frame.contentWindow.postMessage({ type: 'craftshop:theme', css: data.css, texts: data.texts }, window.location.origin);
          }
        })
        .fail(function (xhr) {
          if (xhr.statusText !== 'abort') handleError(xhr);
        });
    },

    save: function () {
      var $button = this.$form.find('[type="submit"]').prop('disabled', true);
      $.post(this.$form.attr('action'), this.data())
        .done(function (data) {
          ThemeEditor.showErrors({});
          ThemeEditor.setDirty(false);
          Toast.show(data.message);
        })
        .fail(function (xhr) {
          ThemeEditor.showErrors((xhr.responseJSON || {}).errors || {});
          handleError(xhr);
        })
        .always(function () {
          $button.prop('disabled', false);
        });
    },

    reset: function () {
      var defaults = this.$form.data('defaults');
      var $form = this.$form;
      $.each(defaults, function (name, value) {
        var $field = $form.find('[name="' + name + '"]').not('[type="hidden"]');
        if ($field.is(':checkbox')) {
          $field.prop('checked', !!value);
        } else {
          $field.val(value);
        }
      });
      this.syncOutputs();
      this.setDirty(true);
      this.preview();
    },

    syncOutputs: function () {
      this.$form.find('.color-field__input').each(function () {
        $(this).siblings('.color-field__value').text(this.value);
      });
      this.$form.find('input[type="range"]').each(function () {
        $('output[for="' + this.id + '"]').text(this.value);
      });
    },

    showErrors: function (errors) {
      var $form = this.$form;
      $form.find('.js-live-error').remove();
      $form.find('.field--error').removeClass('field--error');
      $.each(errors || {}, function (name, message) {
        var $field = $form.find('[name="' + name + '"]').not('[type="hidden"]');
        $field.closest('.field, .color-field').addClass('field--error')
          .append($('<p class="field__error js-live-error">').text(message));
      });
    },

    setDirty: function (dirty) {
      this.dirty = dirty;
      $('.js-theme-status')
        .text(dirty ? 'You have unsaved changes. Only you can see the preview.' : 'Saved. Customers now see the new theme.')
        .toggleClass('theme-editor__status--saved', !dirty);
    },
  };

  $(function () {
    InlineEdit.init();
    initToggles();
    initOrderStatus();
    initHuePreview();
    ThemeEditor.init();
  });
})(jQuery);
