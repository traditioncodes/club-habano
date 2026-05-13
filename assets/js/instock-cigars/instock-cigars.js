/**
 * Instock Cigars — client-side controller
 *
 * Ships as two shortcodes that can render together or separately:
 *   .cca-instock-toolbar-standalone              (standalone search shortcode)
 *   .cca-instock:not(.cca-instock-toolbar-standalone)  (table shortcode)
 *
 * When both exist on the same page, the standalone toolbar wins for control
 * binding and the inline toolbar inside the table is hidden.
 *
 * Handles search, sort, filter drawer, pagination, and AJAX updates.
 *
 * @package Custom_Cigar_Auction
 * @version 2.0.0
 */

(function ($) {
    'use strict';

    if (typeof window.ccaInstockData === 'undefined') {
        return;
    }

    var config = window.ccaInstockData;

    $(function () {
        var $table = $('.cca-instock').not('.cca-instock-toolbar-standalone').first();
        var $standalone = $('.cca-instock-toolbar-standalone').first();

        if (!$table.length && !$standalone.length) {
            return;
        }

        new CcaInstock($table, $standalone);
    });

    /**
     * Controller — one per page.
     *
     * @param {jQuery} $table      The .cca-instock that holds the table + pagination.
     * @param {jQuery} $standalone Optional standalone toolbar shortcode wrapper.
     */
    function CcaInstock($table, $standalone) {
        this.$table = $table && $table.length ? $table : $();
        this.$standalone = $standalone && $standalone.length ? $standalone : $();

        var $toolbarHost = this.$standalone.length ? this.$standalone : this.$table;
        this.$toolbar = $toolbarHost.find('.cca-instock-toolbar').first();
        this.$drawer = $toolbarHost.find('#cca-instock-filter-drawer');
        this.$backdrop = $toolbarHost.find('[data-drawer-backdrop]');

        if (this.$standalone.length && this.$table.length) {
            this.$table.addClass('cca-instock-has-external-toolbar');
        }

        this.state = this.readInitialState();
        this.inFlight = null;
        this.searchTimer = null;
        this.priceTimer = null;

        this.cacheDom();
        this.bindEvents();
        this.syncUrl(true);
    }

    CcaInstock.prototype.readInitialState = function () {
        var defaults = {
            paged: 1,
            per_page: 50,
            orderby: 'title',
            search: '',
            brands: [],
            min_price: '',
            max_price: ''
        };
        var raw = this.$table.attr('data-initial-state') || this.$standalone.attr('data-initial-state') || '';
        if (!raw) {
            return defaults;
        }
        try {
            return $.extend(defaults, JSON.parse(raw));
        } catch (e) {
            return defaults;
        }
    };

    CcaInstock.prototype.cacheDom = function () {
        // Table-side regions — live inside $table.
        this.$body = this.$table.find('.cca-instock-table-wrap');
        this.$rowsBody = this.$table.find('[data-rows-body]');
        this.$pagination = this.$table.find('[data-pagination-container]');
        this.$count = this.$table.find('.cca-instock-count');
        this.$loading = this.$table.find('.cca-instock-loading');

        // Toolbar-side elements.
        this.$searchInput = this.$toolbar.find('.cca-instock-search-input');
        this.$filtersBtn = this.$toolbar.find('.cca-instock-filters-btn');
        this.$sortDropdown = this.$toolbar.find('[data-dropdown="sort"]');
    };

    CcaInstock.prototype.bindEvents = function () {
        var self = this;

        // Search (debounced)
        this.$toolbar.on('input', '.cca-instock-search-input', function () {
            clearTimeout(self.searchTimer);
            var value = $(this).val();
            self.searchTimer = setTimeout(function () {
                if (self.state.search === value) {
                    return;
                }
                self.state.search = value;
                self.state.paged = 1;
                self.fetch();
            }, 350);
        });

        this.$toolbar.on('keydown', '.cca-instock-search-input', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(self.searchTimer);
                self.state.search = $(this).val();
                self.state.paged = 1;
                self.fetch();
            }
        });

        // Dropdown toggles
        this.$toolbar.on('click', '.cca-instock-dropdown-trigger', function (e) {
            e.stopPropagation();
            var $dropdown = $(this).closest('.cca-instock-dropdown');
            var wasOpen = $dropdown.hasClass('is-open');
            self.$toolbar.find('.cca-instock-dropdown').removeClass('is-open')
                .find('.cca-instock-dropdown-trigger').attr('aria-expanded', 'false');
            if (!wasOpen) {
                $dropdown.addClass('is-open');
                $(this).attr('aria-expanded', 'true');
            }
        });

        $(document).on('click.ccaInstock', function (e) {
            if (!$(e.target).closest('.cca-instock-dropdown').length) {
                self.$toolbar.find('.cca-instock-dropdown').removeClass('is-open')
                    .find('.cca-instock-dropdown-trigger').attr('aria-expanded', 'false');
            }
        });

        // Sort option
        this.$sortDropdown.on('click', '.cca-instock-dropdown-option', function () {
            var value = $(this).data('sort');
            if (!value || self.state.orderby === value) {
                self.$sortDropdown.removeClass('is-open');
                return;
            }
            self.state.orderby = value;
            self.state.paged = 1;
            self.$sortDropdown.find('.cca-instock-dropdown-option')
                .removeClass('is-active').attr('aria-selected', 'false');
            $(this).addClass('is-active').attr('aria-selected', 'true');
            self.$sortDropdown.removeClass('is-open')
                .find('.cca-instock-dropdown-trigger').attr('aria-expanded', 'false');
            self.fetch();
        });

        // Filters button → open drawer
        this.$filtersBtn.on('click', function () {
            self.openDrawer();
        });

        this.$drawer.on('click', '[data-action="close-filters"]', function () {
            self.closeDrawer();
        });

        this.$drawer.on('click', '[data-action="reset-filters"]', function () {
            self.state.brands = [];
            self.state.min_price = '';
            self.state.max_price = '';
            self.state.paged = 1;
            self.$drawer.find('.cca-instock-filter-checkbox').prop('checked', false);
            self.$drawer.find('.cca-instock-price-input').val('');
            self.fetch();
        });

        this.$backdrop.on('click', function () {
            self.closeDrawer();
        });

        $(document).on('keydown.ccaInstock', function (e) {
            if (e.key === 'Escape' && self.$drawer.hasClass('is-open')) {
                self.closeDrawer();
            }
        });

        // Filter checkboxes
        this.$drawer.on('change', '.cca-instock-filter-checkbox', function () {
            var param = $(this).data('filter-param');
            var value = parseInt($(this).val(), 10);
            if (!param || !value) {
                return;
            }
            var list = (self.state[param] || []).slice();
            var idx = list.indexOf(value);
            if (this.checked && idx === -1) {
                list.push(value);
            } else if (!this.checked && idx !== -1) {
                list.splice(idx, 1);
            }
            self.state[param] = list;
            self.state.paged = 1;
            self.fetch();
        });

        // Price inputs (debounced)
        this.$drawer.on('input', '.cca-instock-price-input', function () {
            var $input = $(this);
            var param = $input.data('filter-param');
            clearTimeout(self.priceTimer);
            self.priceTimer = setTimeout(function () {
                var val = $input.val();
                var parsed = val === '' ? '' : parseFloat(val);
                self.state[param] = isNaN(parsed) ? '' : parsed;
                self.state.paged = 1;
                self.fetch();
            }, 500);
        });

        // Pagination (delegated — HTML swapped on every fetch)
        this.$table.on('click', '[data-pagination-container] .cca-instock-page-link, [data-pagination-container] .cca-instock-page-arrow', function () {
            if ($(this).is('[disabled]')) {
                return;
            }
            var page = parseInt($(this).data('page'), 10);
            if (!page || page === self.state.paged) {
                return;
            }
            self.state.paged = page;
            self.fetch({ scrollToTop: true });
        });

        // Back/forward
        $(window).on('popstate.ccaInstock', function (e) {
            if (e.originalEvent.state && e.originalEvent.state.ccaInstock) {
                self.state = $.extend({}, self.state, e.originalEvent.state.ccaInstock);
                self.syncInputsFromState();
                self.fetch({ pushState: false });
            }
        });
    };

    CcaInstock.prototype.openDrawer = function () {
        if (!this.$drawer.length) {
            return;
        }
        this.$backdrop.removeAttr('hidden');
        this.$drawer.removeAttr('hidden');
        /* eslint-disable no-unused-expressions */
        this.$drawer[0].offsetHeight;
        /* eslint-enable no-unused-expressions */
        this.$backdrop.addClass('is-visible');
        this.$drawer.addClass('is-open');
        $('body').addClass('cca-instock-drawer-open');
    };

    CcaInstock.prototype.closeDrawer = function () {
        var self = this;
        this.$drawer.removeClass('is-open');
        this.$backdrop.removeClass('is-visible');
        $('body').removeClass('cca-instock-drawer-open');
        setTimeout(function () {
            if (!self.$drawer.hasClass('is-open')) {
                self.$drawer.attr('hidden', true);
                self.$backdrop.attr('hidden', true);
            }
        }, 300);
    };

    CcaInstock.prototype.fetch = function (opts) {
        opts = opts || {};
        var self = this;

        if (!this.$table.length) {
            // Toolbar-only — no table on this page. Keep URL synced.
            this.syncUrl(false);
            return;
        }

        if (this.inFlight) {
            this.inFlight.abort();
        }

        this.setLoading(true);

        var data = $.extend({}, this.state, {
            action: 'cca_instock_query',
            nonce: config.nonce,
            brands: (this.state.brands || []).join(',')
        });

        this.inFlight = $.ajax({
            url: config.ajaxurl,
            method: 'POST',
            data: data,
            dataType: 'json'
        });

        this.inFlight.done(function (response) {
            if (!response || !response.success) {
                self.renderError();
                return;
            }
            var payload = response.data;
            self.$rowsBody.html(payload.rows || self.emptyMarkup());
            self.$pagination.html(payload.pagination || '');
            self.updateCount(payload.total);
            self.updateFilterBadge();
            if (opts.pushState !== false) {
                self.syncUrl(false);
            }
            if (opts.scrollToTop) {
                self.scrollToTop();
            }
        }).fail(function (jqXHR, status) {
            if (status === 'abort') {
                return;
            }
            self.renderError();
        }).always(function () {
            self.setLoading(false);
            self.inFlight = null;
        });
    };

    CcaInstock.prototype.emptyMarkup = function () {
        return '<tr data-empty-state><td colspan="6"><div class="cca-instock-empty"><p>' + escapeHtml(config.strings.noResults) + '</p></div></td></tr>';
    };

    CcaInstock.prototype.renderError = function () {
        this.$rowsBody.html(this.emptyMarkup());
        this.$pagination.empty();
        this.updateCount(0);
    };

    CcaInstock.prototype.setLoading = function (loading) {
        if (loading) {
            this.$loading.removeAttr('hidden');
            this.$body.addClass('is-loading');
        } else {
            this.$loading.attr('hidden', true);
            this.$body.removeClass('is-loading');
        }
    };

    CcaInstock.prototype.updateCount = function (total) {
        total = parseInt(total, 10) || 0;
        this.$count.attr('data-total', total);
        var word = total === 1 ? 'cigar' : 'cigars';
        this.$count.html('<strong>' + total.toLocaleString() + '</strong> ' + word);
    };

    CcaInstock.prototype.updateFilterBadge = function () {
        if (!this.$filtersBtn.length) {
            return;
        }
        var count = (this.state.brands || []).length
            + ((this.state.min_price !== '' || this.state.max_price !== '') ? 1 : 0);

        var $badge = this.$filtersBtn.find('.cca-instock-filter-count');

        if (count > 0) {
            if ($badge.length) {
                $badge.text(count);
            } else {
                this.$filtersBtn.append('<span class="cca-instock-filter-count">' + count + '</span>');
            }
        } else if ($badge.length) {
            $badge.remove();
        }
    };

    CcaInstock.prototype.syncInputsFromState = function () {
        var self = this;
        if (this.$searchInput && this.$searchInput.length) {
            this.$searchInput.val(this.state.search || '');
        }
        this.$drawer.find('.cca-instock-filter-checkbox').each(function () {
            var param = $(this).data('filter-param');
            var val = parseInt($(this).val(), 10);
            var list = (self.state[param] || []).map(function (v) { return parseInt(v, 10); });
            $(this).prop('checked', list.indexOf(val) !== -1);
        });
        this.$drawer.find('.cca-instock-price-input').each(function () {
            var param = $(this).data('filter-param');
            $(this).val(self.state[param] === '' ? '' : self.state[param]);
        });
        this.$sortDropdown.find('.cca-instock-dropdown-option').each(function () {
            var active = $(this).data('sort') === self.state.orderby;
            $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
        });
        this.updateFilterBadge();
    };

    CcaInstock.prototype.syncUrl = function (replace) {
        if (!window.history || !window.history.pushState) {
            return;
        }
        var params = [];
        if (this.state.search) {
            params.push('search=' + encodeURIComponent(this.state.search));
        }
        if (this.state.orderby && this.state.orderby !== 'title') {
            params.push('orderby=' + encodeURIComponent(this.state.orderby));
        }
        if (this.state.paged > 1) {
            params.push('paged=' + this.state.paged);
        }
        if ((this.state.brands || []).length) {
            params.push('brands=' + this.state.brands.join(','));
        }
        if (this.state.min_price !== '' && this.state.min_price !== null) {
            params.push('min_price=' + this.state.min_price);
        }
        if (this.state.max_price !== '' && this.state.max_price !== null) {
            params.push('max_price=' + this.state.max_price);
        }

        var url = window.location.pathname + (params.length ? '?' + params.join('&') : '');
        var historyState = { ccaInstock: $.extend({}, this.state) };
        if (replace) {
            window.history.replaceState(historyState, '', url);
        } else {
            window.history.pushState(historyState, '', url);
        }
    };

    CcaInstock.prototype.scrollToTop = function () {
        var $target = this.$table.length ? this.$table : this.$standalone;
        if (!$target.length) {
            return;
        }
        var top = $target.offset().top - 40;
        $('html, body').animate({ scrollTop: Math.max(0, top) }, 300);
    };

    function escapeHtml(s) {
        return String(s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

})(jQuery);
