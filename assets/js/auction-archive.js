/**
 * Auction Archive - client-side behavior
 *
 * The archive ships as two shortcodes that can render in the same page or
 * separately. This script locates each region by selector globally so the
 * toolbar works whether it's inside the grid's wrapper or separated:
 *
 *   - .cca-archive-toolbar-standalone  (standalone [cca_auction_archive_search])
 *   - .cca-archive:not(.cca-archive-toolbar-standalone)  (grid host)
 *
 * When both exist on the page, the standalone toolbar wins for control binding
 * and the inline toolbar inside the archive is hidden.
 *
 * Handles search, sort, view, filter drawer, pagination, and AJAX updates.
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function ($) {
    'use strict';

    if (typeof window.ccaAuctionArchive === 'undefined') {
        return;
    }

    var config = window.ccaAuctionArchive;

    $(function () {
        var $grid = $('.cca-archive').not('.cca-archive-toolbar-standalone').first();
        var $standalone = $('.cca-archive-toolbar-standalone').first();

        if (!$grid.length && !$standalone.length) {
            return;
        }

        new CcaArchive($grid, $standalone);
    });

    /**
     * Archive controller — one per page.
     *
     * @param {jQuery} $grid       The .cca-archive that holds the grid + pagination.
     * @param {jQuery} $standalone Optional standalone toolbar shortcode wrapper.
     */
    function CcaArchive($grid, $standalone) {
        this.$grid = $grid && $grid.length ? $grid : $();
        this.$standalone = $standalone && $standalone.length ? $standalone : $();

        // Events are bound to both regions so controls fire regardless of location.
        this.$regions = this.$grid.add(this.$standalone);

        // Prefer the standalone toolbar when present; otherwise fall back to the
        // toolbar rendered inside the grid wrapper.
        var $toolbarHost = this.$standalone.length ? this.$standalone : this.$grid;
        this.$toolbarHost = $toolbarHost;
        this.$toolbar = $toolbarHost.find('.cca-archive-toolbar').first();
        this.$panel = $toolbarHost.find('[data-filter-panel]').first();

        // When both exist on the page, hide the inline toolbar/drawer inside the grid
        // so we don't get duplicate filters/sort buttons.
        if (this.$standalone.length && this.$grid.length) {
            this.$grid.addClass('cca-archive-has-external-toolbar');
        }

        this.state = this.readInitialState();
        this.pending = this.clonePendingFrom(this.state);
        this.inFlight = null;
        this.searchTimer = null;

        this.cacheDom();
        this.bindEvents();
        this.initRangeSlider();
        this.syncUrl(true);
    }

    /**
     * Pending mirrors the filter values the user is editing in the panel but
     * hasn't yet committed via Update. Only the fields that live in the panel
     * are tracked here.
     */
    CcaArchive.prototype.clonePendingFrom = function (src) {
        return {
            brands: (src.brands || []).slice(),
            ring_gauge: (src.ring_gauge || []).slice(),
            length: (src.length || []).slice(),
            min_year: src.min_year === undefined ? '' : src.min_year,
            max_year: src.max_year === undefined ? '' : src.max_year
        };
    };

    /**
     * Seed state from the initial data-initial-state attribute on whichever
     * wrapper rendered it (grid-first, then standalone).
     */
    CcaArchive.prototype.readInitialState = function () {
        var defaults = {
            paged: 1,
            per_page: 8,
            orderby: 'date',
            search: '',
            brands: [],
            ring_gauge: [],
            length: [],
            min_price: '',
            max_price: '',
            min_year: '',
            max_year: '',
            view: 'grid'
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

    CcaArchive.prototype.cacheDom = function () {
        // Grid-side regions — always inside $grid.
        this.$body = this.$grid.find('.cca-archive-body');
        this.$tiles = this.$grid.find('[data-tiles-container]');
        this.$pagination = this.$grid.find('[data-pagination-container]');
        this.$count = this.$grid.find('.cca-archive-count');
        this.$loading = this.$grid.find('.cca-archive-loading');

        // Toolbar-side elements (live in the active toolbar host).
        this.$searchInput = this.$toolbar.find('.cca-archive-search-input');
        this.$filtersBtn = this.$toolbar.find('.cca-archive-filters-btn');
        this.$sortDropdown = this.$toolbar.find('[data-dropdown="sort"]');
        this.$viewDropdown = this.$toolbar.find('[data-dropdown="view"]');

        // Panel-side elements.
        this.$rangeRoot = this.$panel.find('.cca-archive-range').first();
        this.$rangeInputMin = this.$panel.find('.cca-archive-range-input-min').first();
        this.$rangeInputMax = this.$panel.find('.cca-archive-range-input-max').first();
        this.$rangeFill = this.$panel.find('[data-range-fill]').first();
        this.$rangeValueMin = this.$panel.find('[data-range-value="min"]').first();
        this.$rangeValueMax = this.$panel.find('[data-range-value="max"]').first();
    };

    CcaArchive.prototype.bindEvents = function () {
        var self = this;

        // Search (debounced). Scope to the toolbar host.
        this.$toolbar.on('input', '.cca-archive-search-input', function () {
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

        this.$toolbar.on('keydown', '.cca-archive-search-input', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(self.searchTimer);
                self.state.search = $(this).val();
                self.state.paged = 1;
                self.fetch();
            }
        });

        // Dropdown toggles
        this.$toolbar.on('click', '.cca-archive-dropdown-trigger', function (e) {
            e.stopPropagation();
            var $dropdown = $(this).closest('.cca-archive-dropdown');
            var wasOpen = $dropdown.hasClass('is-open');
            self.$toolbar.find('.cca-archive-dropdown').removeClass('is-open')
                .find('.cca-archive-dropdown-trigger').attr('aria-expanded', 'false');
            if (!wasOpen) {
                $dropdown.addClass('is-open');
                $(this).attr('aria-expanded', 'true');
            }
        });

        // Close dropdowns on outside click
        $(document).on('click.ccaArchive', function (e) {
            if (!$(e.target).closest('.cca-archive-dropdown').length) {
                self.$toolbar.find('.cca-archive-dropdown').removeClass('is-open')
                    .find('.cca-archive-dropdown-trigger').attr('aria-expanded', 'false');
            }
        });

        // Sort option
        this.$sortDropdown.on('click', '.cca-archive-dropdown-option', function () {
            var value = $(this).data('sort');
            if (!value || self.state.orderby === value) {
                self.$sortDropdown.removeClass('is-open');
                return;
            }
            self.state.orderby = value;
            self.state.paged = 1;
            self.$sortDropdown.find('.cca-archive-dropdown-option')
                .removeClass('is-active').attr('aria-selected', 'false');
            $(this).addClass('is-active').attr('aria-selected', 'true');
            self.$sortDropdown.removeClass('is-open')
                .find('.cca-archive-dropdown-trigger').attr('aria-expanded', 'false');
            self.fetch();
        });

        // View option — re-fetch so the server renders grid tiles vs list table.
        this.$viewDropdown.on('click', '.cca-archive-dropdown-option', function () {
            if ($(this).is('[disabled]')) {
                return;
            }
            var value = $(this).data('view');
            if (!value || self.state.view === value) {
                self.$viewDropdown.removeClass('is-open')
                    .find('.cca-archive-dropdown-trigger').attr('aria-expanded', 'false');
                return;
            }
            self.state.view = value;
            self.state.paged = 1;
            self.$viewDropdown.find('.cca-archive-dropdown-option')
                .removeClass('is-active').attr('aria-selected', 'false');
            $(this).addClass('is-active').attr('aria-selected', 'true');
            self.$viewDropdown.removeClass('is-open')
                .find('.cca-archive-dropdown-trigger').attr('aria-expanded', 'false');
            self.fetch();
        });

        // Filters button → toggle inline panel.
        this.$filtersBtn.on('click', function () {
            self.togglePanel();
        });

        // Stage select changes into pending state (not applied until Update).
        this.$panel.on('change', '.cca-archive-select-input', function () {
            var $sel = $(this);
            if ($sel.is(':disabled')) {
                return;
            }
            var param = $sel.data('filter-param');
            if (!param) {
                return;
            }
            var raw = $sel.val();
            var value = parseInt(raw, 10);
            self.pending[param] = (raw === '' || !value) ? [] : [value];
        });

        // Reset panel → clear pending + inputs, then apply.
        this.$panel.on('click', '[data-action="reset-filters"]', function () {
            self.pending = {
                brands: [],
                ring_gauge: [],
                length: [],
                min_year: '',
                max_year: ''
            };
            self.$panel.find('.cca-archive-select-input').each(function () {
                if (!$(this).is(':disabled')) {
                    $(this).val('');
                }
            });
            self.resetRangeSlider();
            self.applyPending();
        });

        // Update → commit pending to state and fetch.
        this.$panel.on('click', '[data-action="apply-filters"]', function () {
            self.applyPending();
        });

        // Pagination (delegated; pagination HTML is swapped on every fetch)
        this.$grid.on('click', '[data-pagination-container] .cca-archive-page-link, [data-pagination-container] .cca-archive-page-arrow', function () {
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

        // Browser back/forward
        $(window).on('popstate.ccaArchive', function (e) {
            if (e.originalEvent.state && e.originalEvent.state.ccaArchive) {
                self.state = $.extend({}, self.state, e.originalEvent.state.ccaArchive);
                self.syncInputsFromState();
                self.fetch({ pushState: false });
            }
        });
    };

    CcaArchive.prototype.togglePanel = function (force) {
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
            // Hide after transition so tabbing skips it.
            var $p = this.$panel;
            setTimeout(function () {
                if (!$p.hasClass('is-open')) {
                    $p.attr('hidden', true);
                }
            }, 250);
        }
    };

    /**
     * Wire up the dual-handle year range slider.
     * Two <input type=range> stack on top of each other; pointer-events are
     * steered so whichever handle the user grabs receives the drag.
     */
    CcaArchive.prototype.initRangeSlider = function () {
        if (!this.$rangeRoot.length || !this.$rangeInputMin.length || !this.$rangeInputMax.length) {
            return;
        }
        var self = this;
        var rangeMin = parseInt(this.$rangeRoot.attr('data-range-min'), 10);
        var rangeMax = parseInt(this.$rangeRoot.attr('data-range-max'), 10);
        if (isNaN(rangeMin) || isNaN(rangeMax) || rangeMax <= rangeMin) {
            return;
        }
        this.rangeBounds = { min: rangeMin, max: rangeMax };

        var onInput = function () {
            var minVal = parseInt(self.$rangeInputMin.val(), 10);
            var maxVal = parseInt(self.$rangeInputMax.val(), 10);
            // Prevent the handles from crossing.
            if (minVal > maxVal) {
                if (this === self.$rangeInputMin[0]) {
                    minVal = maxVal;
                    self.$rangeInputMin.val(minVal);
                } else {
                    maxVal = minVal;
                    self.$rangeInputMax.val(maxVal);
                }
            }
            self.updateRangeVisual(minVal, maxVal);
            self.pending.min_year = (minVal === self.rangeBounds.min) ? '' : minVal;
            self.pending.max_year = (maxVal === self.rangeBounds.max) ? '' : maxVal;
        };

        this.$rangeInputMin.on('input change', onInput);
        this.$rangeInputMax.on('input change', onInput);

        this.updateRangeVisual(
            parseInt(this.$rangeInputMin.val(), 10),
            parseInt(this.$rangeInputMax.val(), 10)
        );
    };

    CcaArchive.prototype.updateRangeVisual = function (minVal, maxVal) {
        if (!this.rangeBounds) {
            return;
        }
        var span = this.rangeBounds.max - this.rangeBounds.min;
        if (span <= 0) {
            return;
        }
        var left = ((minVal - this.rangeBounds.min) / span) * 100;
        var right = ((maxVal - this.rangeBounds.min) / span) * 100;
        this.$rangeFill.css({ left: left + '%', width: Math.max(0, right - left) + '%' });
        this.$rangeValueMin.text(minVal).css('left', left + '%');
        this.$rangeValueMax.text(maxVal).css('left', right + '%');
    };

    CcaArchive.prototype.resetRangeSlider = function () {
        if (!this.rangeBounds) {
            return;
        }
        this.$rangeInputMin.val(this.rangeBounds.min);
        this.$rangeInputMax.val(this.rangeBounds.max);
        this.updateRangeVisual(this.rangeBounds.min, this.rangeBounds.max);
    };

    /**
     * Commit pending panel filters into state and fetch.
     */
    CcaArchive.prototype.applyPending = function () {
        this.state.brands = (this.pending.brands || []).slice();
        this.state.ring_gauge = (this.pending.ring_gauge || []).slice();
        this.state.length = (this.pending.length || []).slice();
        this.state.min_year = this.pending.min_year;
        this.state.max_year = this.pending.max_year;
        this.state.paged = 1;
        this.fetch();
    };

    /**
     * Send AJAX request, swap results + pagination, update URL.
     */
    CcaArchive.prototype.fetch = function (opts) {
        opts = opts || {};
        var self = this;

        if (!this.$grid.length) {
            // Toolbar-only page (no grid here). Just update URL so filters persist
            // if the user navigates to a page with a grid.
            this.syncUrl(false);
            return;
        }

        if (this.inFlight) {
            this.inFlight.abort();
        }

        this.setLoading(true);

        var data = $.extend({}, this.state, {
            action: 'cca_archive_query',
            nonce: config.nonce,
            view: this.state.view || 'grid',
            brands: (this.state.brands || []).join(','),
            ring_gauge: (this.state.ring_gauge || []).join(','),
            length: (this.state.length || []).join(','),
            min_year: this.state.min_year === '' ? '' : this.state.min_year,
            max_year: this.state.max_year === '' ? '' : this.state.max_year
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
            var view = payload.view || self.state.view || 'grid';
            self.applyViewClass(view);
            self.$tiles.html(payload.tiles || self.emptyMarkup());
            self.$pagination.html(payload.pagination || '');
            self.updateCount(payload.total);
            self.updateFilterBadge();
            if (opts.pushState !== false) {
                self.syncUrl(false);
            }
            // Reinitialize carousel timers on new tiles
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

    CcaArchive.prototype.emptyMarkup = function () {
        return '<div class="cca-archive-empty"><p>' + escapeHtml(config.strings.noResults) + '</p></div>';
    };

    /**
     * Swap the results container class + body data-view to match the active view.
     * Grid view uses the carousel tile grid layout; list view drops it so the
     * inner <table> can flow naturally.
     */
    CcaArchive.prototype.applyViewClass = function (view) {
        if (!this.$tiles.length) {
            return;
        }
        var isList = view === 'list';
        this.$tiles.toggleClass('cca-auction-grid', !isList);
        this.$tiles.toggleClass('cca-no-tile-cap', !isList);
        this.$tiles.toggleClass('cca-archive-list-wrapper', isList);
        if (this.$body.length) {
            this.$body.attr('data-view', view);
        }
    };

    CcaArchive.prototype.renderError = function () {
        this.$tiles.html(this.emptyMarkup());
        this.$pagination.empty();
        this.updateCount(0);
    };

    CcaArchive.prototype.setLoading = function (loading) {
        if (loading) {
            this.$loading.removeAttr('hidden');
            this.$body.addClass('is-loading');
        } else {
            this.$loading.attr('hidden', true);
            this.$body.removeClass('is-loading');
        }
    };

    CcaArchive.prototype.updateCount = function (total) {
        total = parseInt(total, 10) || 0;
        this.$count.attr('data-total', total);
        var word = total === 1 ? 'auction' : 'auctions';
        this.$count.html('<strong>' + total.toLocaleString() + '</strong> ' + word);
    };

    CcaArchive.prototype.updateFilterBadge = function () {
        if (!this.$filtersBtn.length) {
            return;
        }
        var count = (this.state.brands || []).length
            + (this.state.ring_gauge || []).length
            + (this.state.length || []).length
            + ((this.state.min_price !== '' || this.state.max_price !== '') ? 1 : 0)
            + ((this.state.min_year !== '' || this.state.max_year !== '') ? 1 : 0);

        var $badge = this.$filtersBtn.find('.cca-archive-filter-count');

        if (count > 0) {
            if ($badge.length) {
                $badge.text(count);
            } else {
                this.$filtersBtn.append('<span class="cca-archive-filter-count">' + count + '</span>');
            }
        } else if ($badge.length) {
            $badge.remove();
        }
    };

    CcaArchive.prototype.syncInputsFromState = function () {
        var self = this;
        if (this.$searchInput && this.$searchInput.length) {
            this.$searchInput.val(this.state.search || '');
        }
        this.$panel.find('.cca-archive-select-input').each(function () {
            var $sel = $(this);
            if ($sel.is(':disabled')) {
                return;
            }
            var param = $sel.data('filter-param');
            var list = (self.state[param] || []).map(function (v) { return parseInt(v, 10); });
            $sel.val(list.length ? list[0] : '');
        });
        if (this.rangeBounds) {
            var minVal = (this.state.min_year === '' || this.state.min_year === undefined)
                ? this.rangeBounds.min : parseInt(this.state.min_year, 10);
            var maxVal = (this.state.max_year === '' || this.state.max_year === undefined)
                ? this.rangeBounds.max : parseInt(this.state.max_year, 10);
            this.$rangeInputMin.val(minVal);
            this.$rangeInputMax.val(maxVal);
            this.updateRangeVisual(minVal, maxVal);
        }
        this.pending = this.clonePendingFrom(this.state);
        this.$sortDropdown.find('.cca-archive-dropdown-option').each(function () {
            var active = $(this).data('sort') === self.state.orderby;
            $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
        });
        this.$viewDropdown.find('.cca-archive-dropdown-option').each(function () {
            var active = $(this).data('view') === self.state.view;
            $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
        });
        this.applyViewClass(this.state.view || 'grid');
        this.updateFilterBadge();
    };

    /**
     * Write current state to the URL so filters are bookmarkable.
     */
    CcaArchive.prototype.syncUrl = function (replace) {
        if (!window.history || !window.history.pushState) {
            return;
        }
        var params = [];
        if (this.state.search) {
            params.push('search=' + encodeURIComponent(this.state.search));
        }
        if (this.state.orderby && this.state.orderby !== 'date') {
            params.push('orderby=' + encodeURIComponent(this.state.orderby));
        }
        if (this.state.paged > 1) {
            params.push('paged=' + this.state.paged);
        }
        if ((this.state.brands || []).length) {
            params.push('brands=' + this.state.brands.join(','));
        }
        if ((this.state.ring_gauge || []).length) {
            params.push('ring_gauge=' + this.state.ring_gauge.join(','));
        }
        if ((this.state.length || []).length) {
            params.push('length=' + this.state.length.join(','));
        }
        if (this.state.min_price !== '' && this.state.min_price !== null) {
            params.push('min_price=' + this.state.min_price);
        }
        if (this.state.max_price !== '' && this.state.max_price !== null) {
            params.push('max_price=' + this.state.max_price);
        }
        if (this.state.min_year !== '' && this.state.min_year !== null && this.state.min_year !== undefined) {
            params.push('min_year=' + this.state.min_year);
        }
        if (this.state.max_year !== '' && this.state.max_year !== null && this.state.max_year !== undefined) {
            params.push('max_year=' + this.state.max_year);
        }
        if (this.state.view && this.state.view !== 'grid') {
            params.push('view=' + encodeURIComponent(this.state.view));
        }

        var url = window.location.pathname + (params.length ? '?' + params.join('&') : '');
        var historyState = { ccaArchive: $.extend({}, this.state) };
        if (replace) {
            window.history.replaceState(historyState, '', url);
        } else {
            window.history.pushState(historyState, '', url);
        }
    };

    CcaArchive.prototype.scrollToTop = function () {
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
