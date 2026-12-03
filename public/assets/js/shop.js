/**
 * Craft Shop: storefront scripts (jQuery).
 *
 * Rule: the page works without JavaScript (plain forms and links), and jQuery only makes it
 * faster: a cart without reloads, live filters, a live order summary. PHP always renders the HTML,
 * the script swaps in ready fragments, so prices and totals are computed in one place.
 */
(function ($) {
  'use strict';

  $.ajaxSetup({
    headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
    dataType: 'json',
  });

  // ---------------------------------------------------------------- helpers

  var Toast = {
    $el: $('.js-toast'),
    timer: null,
    show: function (text, isError) {
      clearTimeout(this.timer);
      this.$el.text(text).toggleClass('toast--error', !!isError).addClass('toast--visible');
      this.timer = setTimeout(function () {
        Toast.$el.removeClass('toast--visible');
      }, 2600);
    },
  };

  function errorMessage(xhr) {
    if (xhr.statusText === 'abort') {
      return null;
    }
    return (xhr.responseJSON && xhr.responseJSON.error) || 'Something went wrong. Please try again.';
  }

  /** 124999 -> "1,249.99 zł" (same as Money::format in PHP) */
  function formatMoney(amount) {
    var parts = (amount / 100).toFixed(2).split('.');
    return parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',') + '.' + parts[1] + ' zł';
  }

  /** Same as plural() in PHP: "1 product", "5 products" */
  function plural(n, one, many) {
    return n + ' ' + (n === 1 ? one : many);
  }

  function debounce(fn, wait) {
    var timer;
    return function () {
      var args = arguments;
      var self = this;
      clearTimeout(timer);
      timer = setTimeout(function () {
        fn.apply(self, args);
      }, wait);
    };
  }

  // ---------------------------------------------------------------- cart

  var Cart = {
    $drawer: $('#cart-drawer'),
    $toggles: $('.js-cart-toggle'),
    loaded: false,
    pending: {},

    init: function () {
      $(document)
        .on('click', '.js-cart-toggle', function (event) {
          event.preventDefault();
          Cart.open();
        })
        .on('click', '.js-cart-close', function () {
          Cart.close();
        })
        .on('keydown', function (event) {
          if (event.key === 'Escape' && Cart.isOpen()) Cart.close();
        })
        .on('submit', '.js-add-to-cart', Cart.onAdd)
        .on('submit', '.js-cart-remove', Cart.onRemove)
        .on('submit', '.js-cart-qty', function (event) {
          event.preventDefault();
          Cart.updateQty($(this));
        })
        .on('change', '.js-cart-qty .qty__input', function () {
          Cart.scheduleUpdate($(this).closest('form'));
        })
        .on('click', '.js-qty-step', onQtyStep);
    },

    isOpen: function () {
      return this.$drawer.hasClass('cart-drawer--open');
    },

    open: function () {
      var $drawer = this.$drawer;
      $drawer.prop('hidden', false);
      // add the class on the next frame so the CSS transition runs
      requestAnimationFrame(function () {
        $drawer.addClass('cart-drawer--open');
      });
      this.$toggles.attr('aria-expanded', 'true');
      $drawer.find('.cart-drawer__close').trigger('focus');

      if (!this.loaded) {
        $.get('/cart/drawer').done(Cart.render).fail(function (xhr) {
          Toast.show(errorMessage(xhr), true);
        });
      }
    },

    close: function () {
      var $drawer = this.$drawer;
      $drawer.removeClass('cart-drawer--open');
      this.$toggles.attr('aria-expanded', 'false');
      setTimeout(function () {
        if (!$drawer.hasClass('cart-drawer--open')) $drawer.prop('hidden', true);
      }, 300);
      this.$toggles.first().trigger('focus');
    },

    /** The server response holds ready HTML for the drawer and the cart page. */
    render: function (data) {
      var $count = $('.js-cart-count');
      $count
        .text(data.count)
        .toggleClass('cart-button__count--empty', data.count === 0)
        .removeClass('cart-button__count--bump');
      // restart the animation
      void $count[0].offsetWidth;
      $count.addClass('cart-button__count--bump');

      if (data.drawer !== undefined) {
        $('.js-cart-drawer-body').html(data.drawer);
        Cart.loaded = true;
      }
      if (data.page !== undefined) {
        $('.js-cart-page').html(data.page);
      }
    },

    onAdd: function (event) {
      event.preventDefault();
      var $form = $(this);
      var $button = $form.find('[type="submit"]').prop('disabled', true).addClass('button--loading');

      $.post($form.attr('action'), $form.serialize())
        .done(function (data) {
          Cart.render(data);
          Toast.show(data.message);
        })
        .fail(function (xhr) {
          Toast.show(errorMessage(xhr), true);
        })
        .always(function () {
          $button.prop('disabled', false).removeClass('button--loading');
        });
    },

    onRemove: function (event) {
      event.preventDefault();
      var $form = $(this);
      $form.closest('tr, li').css('opacity', 0.4);
      $.post($form.attr('action'), $form.serialize())
        .done(function (data) {
          Cart.render(data);
          Toast.show(data.message);
        })
        .fail(function (xhr) {
          $form.closest('tr, li').css('opacity', '');
          Toast.show(errorMessage(xhr), true);
        });
    },

    /** Several quick clicks on +/- send one request. */
    scheduleUpdate: function ($form) {
      var key = $form.find('[name="key"]').val();
      clearTimeout(this.pending[key]);
      this.pending[key] = setTimeout(function () {
        Cart.updateQty($form);
      }, 350);
    },

    updateQty: function ($form) {
      $form.addClass('qty--busy');
      $.post($form.attr('action'), $form.serialize())
        .done(Cart.render)
        .fail(function (xhr) {
          $form.removeClass('qty--busy');
          Toast.show(errorMessage(xhr), true);
        });
    },
  };

  /** The − / + buttons next to a quantity field (product page and cart). */
  function onQtyStep() {
    var $button = $(this);
    var $input = $button.siblings('.qty__input');
    var min = parseInt($input.attr('min'), 10) || 0;
    var max = parseInt($input.attr('max'), 10) || 99;
    var value = (parseInt($input.val(), 10) || 0) + parseInt($button.data('step'), 10);
    $input.val(Math.min(max, Math.max(min, value)));

    if ($button.closest('.js-cart-qty').length) {
      Cart.scheduleUpdate($button.closest('form'));
    }
  }

  // ---------------------------------------------------------------- product list filters

  var Filters = {
    $form: $('.js-filters'),
    request: null,

    init: function () {
      if (!this.$form.length) return;

      this.$form
        .on('change', 'select, input[type="checkbox"]', function () {
          Filters.load();
        })
        .on('input', 'input[type="search"]', debounce(function () {
          Filters.load();
        }, 350))
        .on('submit', function (event) {
          event.preventDefault();
          Filters.load();
        });

      // Browser back/forward: reload the page with the filters from the URL
      window.addEventListener('popstate', function () {
        window.location.reload();
      });
    },

    url: function () {
      // Empty and default values stay out of the URL
      var params = this.$form.serializeArray().filter(function (field) {
        return field.value !== '' && !(field.name === 'sort' && field.value === 'featured');
      });
      var query = $.param(params);
      return this.$form.attr('action') + (query ? '?' + query : '');
    },

    load: function () {
      var url = this.url();
      var $grid = $('.js-product-grid').addClass('catalog__grid--loading');

      if (this.request) this.request.abort();
      this.request = $.get(url)
        .done(function (data) {
          $grid.html(data.html);
          $('.js-product-count').text(plural(data.count, 'product', 'products'));
          history.pushState(null, '', url);
        })
        .fail(function (xhr) {
          var message = errorMessage(xhr);
          if (message) Toast.show(message, true);
        })
        .always(function () {
          $grid.removeClass('catalog__grid--loading');
        });
    },
  };

  // ---------------------------------------------------------------- checkout form

  var Checkout = {
    $form: $('.js-checkout'),

    init: function () {
      if (!this.$form.length) return;
      this.$form.on('change', '.js-shipping, .js-payment', function () {
        Checkout.update();
      });
      this.$form.on('input', '[name="postal_code"]', Checkout.formatPostalCode);
      this.update();
    },

    /** The same rules as Shipping::cost and Shipping::allows in PHP. The server checks them again anyway. */
    update: function () {
      var itemsTotal = parseInt(this.$form.data('items-total'), 10);
      var freeFrom = parseInt(this.$form.data('free-from'), 10);
      var $shipping = this.$form.find('.js-shipping:checked');
      var allowsCod = $shipping.data('cod') === 1;

      // Cash on delivery only with the courier or pickup
      this.$form.find('.js-payment').each(function () {
        var $payment = $(this);
        var blocked = $payment.data('needs-cod') === 1 && !allowsCod;
        $payment.prop('disabled', blocked);
        if (blocked && $payment.is(':checked')) {
          Checkout.$form.find('.js-payment[value="online"]').prop('checked', true);
        }
      });

      this.$form.find('.js-address').prop('hidden', $shipping.data('address') !== 1);

      var $payment = this.$form.find('.js-payment:checked');
      var shippingPrice = $shipping.data('free') === 1 && itemsTotal >= freeFrom ? 0 : parseInt($shipping.data('price'), 10) || 0;
      var cost = shippingPrice + (parseInt($payment.data('fee'), 10) || 0);

      this.$form.find('.js-summary-shipping').text(formatMoney(cost));
      this.$form.find('.js-summary-total').text(formatMoney(itemsTotal + cost));
    },

    /** "00001" -> "00-001" while typing */
    formatPostalCode: function () {
      var digits = this.value.replace(/\D/g, '').slice(0, 5);
      this.value = digits.length > 2 ? digits.slice(0, 2) + '-' + digits.slice(2) : digits;
    },
  };

  // ---------------------------------------------------------------- theme editor preview

  /**
   * The shop opened in an iframe in the admin (?preview=1) listens to the theme editor. The admin
   * sends CSS variables computed in PHP plus texts, and we swap them in without a reload.
   */
  var Preview = {
    init: function () {
      if (!$('body').hasClass('page--preview') || window.parent === window) return;

      window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin || !event.data || event.data.type !== 'craftshop:theme') return;
        $('#theme-vars').text(event.data.css);
        $.each(event.data.texts, function (key, text) {
          $('[data-theme-text="' + key + '"]').text(text);
        });
      });

      // Links inside the preview stay in preview mode
      $(document).on('click', 'a[href^="/"]', function () {
        var href = $(this).attr('href');
        if (href.indexOf('/admin') === 0 || href.indexOf('preview=1') !== -1) return;
        $(this).attr('href', href + (href.indexOf('?') === -1 ? '?' : '&') + 'preview=1');
      });

      window.parent.postMessage({ type: 'craftshop:preview-ready' }, window.location.origin);
    },
  };

  $(function () {
    Cart.init();
    Filters.init();
    Checkout.init();
    Preview.init();
  });
})(jQuery);
