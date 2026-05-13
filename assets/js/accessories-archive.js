/**
 * Accessories Archive - client-side behavior
 *
 * Handles search, sort, filter panel, category tabs, pagination, and AJAX updates
 * for the [cca_accessories_archive] shortcode and the standalone
 * [cca_accessories_archive_search] toolbar.
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function ($) {
    'use strict';

    if (typeof window.ccaAccessoriesArchive === 'undefined') {
        return;
    }

    var config = window.ccaAccessoriesArchive;

    $(function () {
        var $grid = $('.cca-accessories-archive').not('.cca-accessories-archive-toolbar-standalone').first();
        var $standalone = $('.cca-accessories-archive-toolbar-standalone').first();

        if (!$grid.length && !$standalone.length) {
            return;
        }

        new CcaAccessoriesArchive($grid, $standalone);
    });

    function CcaAccessoriesArchive($grid, $standalone) {
        this.$grid = $grid && $grid.length ? $grid : $();
        this.$standalone = $standalone && $standalone.length ? $standalone : $();
        this.$regions = this.$grid.add(this.$standalone);

        var $toolbarHost = this.$standalone.length ? this.$standalone : this.$grid;
        this.$toolbarHost = $toolbarHost;
        this.$toolbar = $toolbarHost.find('.cca-accessories-archive-toolbar').first();
        this.$panel = $toolbarHost.find('[data-filter-panel]').first();

        // Tabs can live on either host; grid is the natural owner but standalone may also have them.
        this.$tabs = this.$regions.find('[data-accessories-tab]');

        if (this.$standalone.length && this.$grid.length) {
            this.$grid.addClass('cca-accessories-archive-has-external-toolbar');
        }

        this.state = this.readInitialState();
        this.pending = this.clonePendingFrom(this.state);
        this.inFlight = null;
        this.searchTimer = null;

        this.cacheDom();
        this.bindEvents();
        this.syncUrl(true);
    }

    CcaAccessoriesArchive.prototype.clonePendingFrom = function (src) {
        return {
            brands: (src.brands || []).slice(),
            min_price: src.min_price === undefined ? '' : src.min_price,
            max_price: src.max_price === undefined ? '' : src.max_price
        };
    };

    CcaAccessoriesArchive.prototype.readInitialState = function () {
        var defaults = {
            paged: 1,
            per_page: 12,
            orderby: 'menu_order',
            search: '',
            brands: [],
            min_price: '',
            max_price: '',
            accessory_cat: 0
        };
        var raw = this.$grid.attr('data-initial-state') || this.$standalone.attr('data-initial-state') || '';
        if (!raw) {
            return defaults;
        }
        try {
            return $.extend(defaults, JSON.parse(raw));
        } catch (e) {
            return defaults;
        }
    };

    CcaAccessoriesArchive.prototype.cacheDom = function () {
        this.$body = this.$grid.find('.cca-accessories-archive-body');
        this.$tiles = this.$grid.find('[data-tiles-container]');
        this.$pagination = this.$grid.find('[data-pagination-container]');
        this.$count = this.$grid.find('.cca-accessories-archive-count');
        this.$loading = this.$grid.find('.cca-accessories-archive-loading');

        this.$searchInput = this.$toolbar.find('.cca-accessories-archive-search-input');
        this.$filtersBtn = this.$toolbar.find('.cca-accessories-archive-filters-btn');
        this.$sortDropdown = this.$toolbar.find('[data-dropdown="sort"]');
    };

    CcaAccessoriesArchive.prototype.bindEvents = function () {
        var self = this;

        // Search (debounced).
        this.$toolbar.on('input', '.cca-accessories-archive-search-input', function () {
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

        this.$toolbar.on('keydown', '.cca-accessories-archive-search-input', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(self.searchTimer);
                self.state.search = $(this).val();
                self.state.paged = 1;
                self.fetch();
            }
        });

        // Dropdown toggles.
        this.$toolbar.on('click', '.cca-accessories-archive-dropdown-trigger', function (e) {
            e.stopPropagation();
            var $dropdown = $(this).closest('.cca-accessories-archive-dropdown');
            var wasOpen = $dropdown.hasClass('is-open');
            self.$toolbar.find('.cca-accessories-archive-dropdown').removeClass('is-open')
                .find('.cca-accessories-archive-dropdown-trigger').attr('aria-expanded', 'false');
            if (!wasOpen) {
                $dropdown.addClass('is-open');
                $(this).attr('aria-expanded', 'true');
            }
        });

        $(document).on('click.ccaAccessoriesArchive', function (e) {
            if (!$(e.target).closest('.cca-accessories-archive-dropdown').length) {
                self.$toolbar.find('.cca-accessories-archive-dropdown').removeClass('is-open')
                    .find('.cca-accessories-archive-dropdown-trigger').attr('aria-expanded', 'false');
            }
        });

        // Sort option.
        this.$sortDropdown.on('click', '.cca-accessories-archive-dropdown-option', function () {
            var value = $(this).data('sort');
            if (!value || self.state.orderby === value) {
                self.$sortDropdown.removeClass('is-open');
                return;
            }
            self.state.orderby = value;
            self.state.paged = 1;
            self.$sortDropdown.find('.cca-accessories-archive-dropdown-option')
                .removeClass('is-active').attr('aria-selected', 'false');
            $(this).addClass('is-active').attr('aria-selected', 'true');
            self.$sortDropdown.removeClass('is-open')
                .find('.cca-accessories-archive-dropdown-trigger').attr('aria-expanded', 'false');
            self.fetch();
        });

        // Filters button toggles the inline panel.
        this.$filtersBtn.on('click', function () {
            self.togglePanel();
        });

        // Brand select → pending.
        this.$panel.on('change', '.cca-accessories-archive-select-input', function () {
            var $sel = $(this);
            if ($sel.is(':disabled')) {
                return;
            }
            var param = $sel.data('filter-param');
            if (!param) {
                return;
            }
            var raw = $sel.val();
            self.pending[param] = (raw === '' || raw == null) ? [] : [String(raw)];
        });

        // Price inputs → pending.
        this.$panel.on('input change', '.cca-accessories-archive-price-input', function () {
            var $inp = $(this);
            var param = $inp.data('filter-param');
            if (!param) {
                return;
            }
            var raw = $inp.val();
            self.pending[param] = (raw === '' ? '' : parseFloat(raw));
        });

        // Apply filters.
        this.$panel.on('click', '[data-action="apply-filters"]', function () {
            self.applyPending();
        });

        // Category tabs (live on both regions).
        this.$regions.on('click', '[data-accessories-tab]', function (e) {
            e.preventDefault();
            var catId = parseInt($(this).data('accessories-tab'), 10) || 0;
            if (self.state.accessory_cat === catId) {
                return;
            }
            self.state.accessory_cat = catId;
            self.state.paged = 1;
            self.$regions.find('[data-accessories-tab]').removeClass('is-active')
                .attr('aria-selected', 'false');
            self.$regions.find('[data-accessories-tab="' + catId + '"]')
                .addClass('is-active').attr('aria-selected', 'true');
            self.fetch();
        });

        // Pagination (delegated — pagination HTML is swapped on every fetch).
        this.$grid.on('click', '[data-pagination-container] .cca-accessories-archive-page-link, [data-pagination-container] .cca-accessories-archive-page-arrow', function () {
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

        // Disabled-cart modal trigger is handled by the existing membership modal JS.

        // Back/forward.
        $(window).on('popstate.ccaAccessoriesArchive', function (e) {
            if (e.originalEvent.state && e.originalEvent.state.ccaAccessoriesArchive) {
                self.state = $.extend({}, self.state, e.originalEvent.state.ccaAccessoriesArchive);
                self.syncInputsFromState();
                self.fetch({ pushState: false });
            }
        });
    };

    CcaAccessoriesArchive.prototype.togglePanel = function (force) {
        if (!this.$panel.length) {
            return;
        }
        var shouldOpen = (typeof force === 'boolean') ? force : !this.$panel.hasClass('is-open');
        if (shouldOpen) {
            this.$panel.removeAttr('hidden').addClass('is-open');
            this.$filtersBtn.addClass('is-active').attr('aria-expanded', 'true');
        } else {
            this.$panel.removeClass('is-open');
            this.$filtersBtn.removeClass('is-active').attr('aria-expanded', 'false');
            var $p = this.$panel;
            setTimeout(function () {
                if (!$p.hasClass('is-open')) {
                    $p.attr('hidden', true);
                }
            }, 250);
        }
    };

    CcaAccessoriesArchive.prototype.applyPending = function () {
        this.state.brands = (this.pending.brands || []).slice();
        this.state.min_price = this.pending.min_price;
        this.state.max_price = this.pending.max_price;
        this.state.paged = 1;
        this.fetch();
    };

    CcaAccessoriesArchive.prototype.fetch = function (opts) {
        opts = opts || {};
        var self = this;

        if (!this.$grid.length) {
            this.syncUrl(false);
            return;
        }

        if (this.inFlight) {
            this.inFlight.abort();
        }

        this.setLoading(true);

        var data = $.extend({}, this.state, {
            action: 'cca_accessories_archive_query',
            nonce: config.nonce,
            brands: (this.state.brands || []).join(','),
            min_price: this.state.min_price === '' ? '' : this.state.min_price,
            max_price: this.state.max_price === '' ? '' : this.state.max_price,
            accessory_cat: this.state.accessory_cat || 0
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
            self.$tiles.html(payload.tiles || self.emptyMarkup());
            self.$pagination.html(payload.pagination || '');
            self.updateCount(payload.total);
            self.updateFilterBadge();
            if (opts.pushState !== false) {
                self.syncUrl(false);
            }
            $(document).trigger('ajaxComplete');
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

    CcaAccessoriesArchive.prototype.emptyMarkup = function () {
        return '<div class="cca-accessories-archive-empty"><p>' + escapeHtml(config.strings.noResults) + '</p></div>';
    };

    CcaAccessoriesArchive.prototype.renderError = function () {
        this.$tiles.html(this.emptyMarkup());
        this.$pagination.empty();
        this.updateCount(0);
    };

    CcaAccessoriesArchive.prototype.setLoading = function (loading) {
        if (loading) {
            this.$loading.removeAttr('hidden');
            this.$body.addClass('is-loading');
        } else {
            this.$loading.attr('hidden', true);
            this.$body.removeClass('is-loading');
        }
    };

    CcaAccessoriesArchive.prototype.updateCount = function (total) {
        total = parseInt(total, 10) || 0;
        this.$count.attr('data-total', total);
        var word = total === 1 ? 'product' : 'products';
        this.$count.html('<strong>' + total.toLocaleString() + '</strong> ' + word);
    };

    CcaAccessoriesArchive.prototype.updateFilterBadge = function () {
        if (!this.$filtersBtn.length) {
            return;
        }
        var count = (this.state.brands || []).length
            + ((this.state.min_price !== '' && this.state.min_price !== null) || (this.state.max_price !== '' && this.state.max_price !== null) ? 1 : 0);

        var $badge = this.$filtersBtn.find('.cca-accessories-archive-filter-count');

        if (count > 0) {
            if ($badge.length) {
                $badge.text(count);
            } else {
                this.$filtersBtn.append('<span class="cca-accessories-archive-filter-count">' + count + '</span>');
            }
        } else if ($badge.length) {
            $badge.remove();
        }
    };

    CcaAccessoriesArchive.prototype.syncInputsFromState = function () {
        var self = this;
        if (this.$searchInput && this.$searchInput.length) {
            this.$searchInput.val(this.state.search || '');
        }
        this.$panel.find('.cca-accessories-archive-select-input').each(function () {
            var $sel = $(this);
            if ($sel.is(':disabled')) {
                return;
            }
            var param = $sel.data('filter-param');
            var list = (self.state[param] || []).map(function (v) { return parseInt(v, 10); });
            $sel.val(list.length ? list[0] : '');
        });
        this.$panel.find('.cca-accessories-archive-price-input').each(function () {
            var $inp = $(this);
            var param = $inp.data('filter-param');
            var v = self.state[param];
            $inp.val(v === '' || v === undefined || v === null ? '' : v);
        });
        this.pending = this.clonePendingFrom(this.state);
        this.$sortDropdown.find('.cca-accessories-archive-dropdown-option').each(function () {
            var active = $(this).data('sort') === self.state.orderby;
            $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
        });
        this.$regions.find('[data-accessories-tab]').each(function () {
            var active = parseInt($(this).data('accessories-tab'), 10) === (parseInt(self.state.accessory_cat, 10) || 0);
            $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
        });
        this.updateFilterBadge();
    };

    CcaAccessoriesArchive.prototype.syncUrl = function (replace) {
        if (!window.history || !window.history.pushState) {
            return;
        }
        var params = [];
        if (this.state.search) {
            params.push('search=' + encodeURIComponent(this.state.search));
        }
        if (this.state.orderby && this.state.orderby !== 'menu_order') {
            params.push('orderby=' + encodeURIComponent(this.state.orderby));
        }
        if (this.state.paged > 1) {
            params.push('paged=' + this.state.paged);
        }
        if ((this.state.brands || []).length) {
            params.push('brands=' + this.state.brands.join(','));
        }
        if (this.state.min_price !== '' && this.state.min_price !== null && this.state.min_price !== undefined) {
            params.push('min_price=' + this.state.min_price);
        }
        if (this.state.max_price !== '' && this.state.max_price !== null && this.state.max_price !== undefined) {
            params.push('max_price=' + this.state.max_price);
        }
        if (parseInt(this.state.accessory_cat, 10) > 0) {
            params.push('accessory_cat=' + parseInt(this.state.accessory_cat, 10));
        }

        var url = window.location.pathname + (params.length ? '?' + params.join('&') : '');
        var historyState = { ccaAccessoriesArchive: $.extend({}, this.state) };
        if (replace) {
            window.history.replaceState(historyState, '', url);
        } else {
            window.history.pushState(historyState, '', url);
        }
    };

    CcaAccessoriesArchive.prototype.scrollToTop = function () {
        var $target = this.$grid.length ? this.$grid : this.$standalone;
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
