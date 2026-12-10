/** Fresh Consultant: filter katalog, pagination, dan sinkronisasi URL via AJAX. */
(function () {
  'use strict';

  var $ = FreshUI.$;
  var $$ = FreshUI.$$;

  var FILTER_NAMES = ['fc_q', 'kategori', 'metode', 'sertifikasi', 'lokasi', 'urutkan'];
  var state = { pages: { s: 1, n: 1 }, loading: false, controller: null };
  var lastGood = {};
  var lastQuery = null;
  var summaryRegion = null;

  function buildUrl(pages) {
    var params = new URLSearchParams();
    var form = $('#fc-filter-form');
    FILTER_NAMES.forEach(function (name) {
      var input = form.elements[name];
      if (input && input.value && !(name === 'urutkan' && input.value === 'terbaru')) {
        params.set(name, input.value);
      }
    });
    if (pages.s > 1) { params.set('paged', String(pages.s)); }
    if (pages.n > 1) { params.set('paged_n', String(pages.n)); }
    var query = params.toString();
    return window.location.pathname + (query ? '?' + query : '') + window.location.hash;
  }

  function escapeAttr(value) {
    return String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function navLink(key, page, label, content, isCurrent) {
    var pages = { s: state.pages.s, n: state.pages.n };
    pages[key] = page;
    return '<a class="fc-page' + (isCurrent ? ' is-active' : '') + '" href="' + buildUrl(pages)
      + '" data-page="' + page + '" aria-label="' + escapeAttr(label) + '"'
      + (isCurrent ? ' aria-current="page"' : '') + '>' + content + '</a>';
  }

  function renderPagination(key, pages, current) {
    var nav = $('[data-pagination="' + key + '"]');
    if (!nav) { return; }
    if (pages < 2) { nav.innerHTML = ''; return; }
    var html = '';
    if (current > 1) { html += navLink(key, current - 1, freshData.i18n.prevPage, '\u2039', false); }
    for (var i = 1; i <= pages; i++) {
      html += navLink(key, i, freshData.i18n.page + ' ' + i, String(i), i === current);
    }
    if (current < pages) { html += navLink(key, current + 1, freshData.i18n.nextPage, '\u203A', false); }
    nav.innerHTML = html;
  }

  function toggleSections(sertifikasi) {
    var sectionS = $('[data-section="s"]'), sectionN = $('[data-section="n"]');
    if (sectionS) { sectionS.hidden = sertifikasi === '0'; }
    if (sectionN) { sectionN.hidden = sertifikasi === '1'; }
  }

  function renderSkeleton(grid) {
    grid.setAttribute('aria-busy', 'true');
    var card = '<div class="fc-skeleton-card"><div class="fc-skeleton-card__media fc-skeleton-line"></div><div class="fc-skeleton-card__body"><div class="fc-skeleton-line"></div><div class="fc-skeleton-line"></div><div class="fc-skeleton-line"></div></div></div>';
    grid.innerHTML = card.repeat(4);
  }

  function restoreGrids() {
    $$('.fc-grid').forEach(function (grid) {
      var html = lastGood[grid.getAttribute('data-grid')];
      if (html !== undefined) { grid.innerHTML = html; }
      grid.removeAttribute('aria-busy');
    });
  }

  function ensureSummaryRegion() {
    if (summaryRegion) { return; }
    var firstSection = $('[data-section]');
    if (!firstSection) { return; }
    summaryRegion = document.createElement('p');
    summaryRegion.id = 'fc-catalog-summary';
    summaryRegion.className = 'fc-sr-only';
    summaryRegion.setAttribute('role', 'status'); summaryRegion.setAttribute('aria-live', 'polite');
    firstSection.parentNode.insertBefore(summaryRegion, firstSection);
  }

  function updateSummary() {
    ensureSummaryRegion();
    if (!summaryRegion) { return; }
    var count = 0;
    $$('.fc-grid').forEach(function (grid) {
      var section = grid.closest('.fc-section');
      if (!section || !section.hidden) { count += $$('.fc-card', grid).length; }
    });
    var template = freshData.i18n && freshData.i18n.resultsFound;
    summaryRegion.textContent = template ? template.replace('%1$d', count).replace('%d', count) : String(count);
  }

  function readDomPages() {
    var pages = { s: 1, n: 1 };
    ['s', 'n'].forEach(function (key) {
      var nav = $('[data-pagination="' + key + '"]');
      var active = nav ? $('.fc-page.is-active', nav) : null;
      if (active) { pages[key] = parseInt(active.getAttribute('data-page'), 10) || 1; }
    });
    return pages;
  }

  function applyUrlState(form) {
    var params = new URLSearchParams(window.location.search);
    FILTER_NAMES.forEach(function (name) {
      var value = params.get(name);
      var input = form.elements[name];
      if (!value || !input) { return; }
      input.value = value;
      if (input.tagName === 'SELECT' && input.value !== value) { input.value = ''; }
    });
    var pagedS = parseInt(params.get('paged'), 10);
    var pagedN = parseInt(params.get('paged_n'), 10);
    var domPages = readDomPages();
    state.pages = { s: pagedS > 0 ? pagedS : domPages.s, n: pagedN > 0 ? pagedN : domPages.n };
  }

  function hasUrlFilter() {
    var params = new URLSearchParams(window.location.search);
    return FILTER_NAMES.some(function (name) { return Boolean(params.get(name)); });
  }

  function loadResults(pages, scrollTarget) {
    if (state.controller) { state.controller.abort(); }
    var controller = state.controller = new AbortController();
    state.loading = true;
    var previousPages = { s: state.pages.s, n: state.pages.n };
    var timedOut = false;
    var timer = setTimeout(function () { timedOut = true; controller.abort(); }, 15000);

    var data;
    try {
      var form = $('#fc-filter-form');
      var sertifikasi = form.elements['sertifikasi'].value;
      var hiddenKey = sertifikasi === '0' ? 's' : (sertifikasi === '1' ? 'n' : '');
      $$('.fc-grid').forEach(function (grid) {
        if (grid.getAttribute('data-grid') !== hiddenKey) { renderSkeleton(grid); }
      });
      data = new FormData(form);
      data.append('action', 'fc_filter_pelatihan');
      data.append('nonce', freshData.nonce);
      data.append('page_s', pages.s);
      data.append('page_n', pages.n);
    } catch (error) {
      clearTimeout(timer);
      state.loading = false; state.controller = null;
      restoreGrids();
      console.error(error);
      FreshUI.toast(freshData.i18n.error, 'error');
      return;
    }

    fetch(freshData.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin', signal: controller.signal })
      .then(function (response) { return response.json(); })
      .then(function (result) {
        if (state.controller !== controller) { return; }
        if (!result || !result.success) {
          restoreGrids();
          FreshUI.toast((result && result.data && result.data.message) || freshData.i18n.error, 'error');
          return;
        }
        ['s', 'n'].forEach(function (key) {
          var grid = $('[data-grid="' + key + '"]');
          if (grid) {
            grid.innerHTML = result.data['html_' + key];
            lastGood[key] = grid.innerHTML;
            grid.removeAttribute('aria-busy');
          }
          state.pages[key] = result.data['page_' + key];
        });
        renderPagination('s', result.data.pages_s, result.data.page_s);
        renderPagination('n', result.data.pages_n, result.data.page_n);
        toggleSections(result.data.sertifikasi);
        updateSummary();
        window.history.replaceState(null, '', buildUrl(state.pages));
        lastQuery = window.location.search.replace(/^\?/, '');
        if (scrollTarget) {
          var section = $('[data-section="' + scrollTarget + '"]');
          if (section) { FreshUI.scrollTo(section); }
          var nav = $('[data-pagination="' + scrollTarget + '"]');
          var active = nav ? $('.fc-page.is-active', nav) : null;
          if (active) { active.setAttribute('tabindex', '-1'); active.focus({ preventScroll: true }); }
        }
      })
      .catch(function () {
        if (state.controller !== controller) { return; }
        state.pages = previousPages;
        restoreGrids();
        FreshUI.toast(timedOut ? (freshData.i18n.timeout || 'Koneksi lambat. Coba lagi.') : freshData.i18n.error, 'error');
      })
      .finally(function () {
        clearTimeout(timer);
        if (state.controller !== controller) { return; }
        state.loading = false; state.controller = null;
        $$('.fc-grid').forEach(function (grid) { grid.removeAttribute('aria-busy'); });
      });
  }

  function initFilter() {
    var form = $('#fc-filter-form');
    if (!form) { return; }

    $$('.fc-grid').forEach(function (grid) {
      lastGood[grid.getAttribute('data-grid')] = grid.innerHTML;
    });
    ensureSummaryRegion();
    applyUrlState(form);
    lastQuery = window.location.search.replace(/^\?/, '');
    if (hasUrlFilter()) { loadResults({ s: state.pages.s, n: state.pages.n }, null); }

    form.addEventListener('submit', function (event) { event.preventDefault(); loadResults({ s: 1, n: 1 }, null); });

    $$('.fc-chip select', form).forEach(function (select) {
      select.addEventListener('change', function () { loadResults({ s: 1, n: 1 }, null); });
    });

    document.addEventListener('click', function (event) {
      if (event.target.closest('.fc-empty__reset')) {
        event.preventDefault();
        form.reset();
        loadResults({ s: 1, n: 1 }, null);
        return;
      }
      var link = event.target.closest('[data-pagination] .fc-page');
      if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) { return; }
      event.preventDefault();
      var key = link.closest('[data-pagination]').getAttribute('data-pagination');
      var pages = { s: state.pages.s, n: state.pages.n };
      pages[key] = parseInt(link.getAttribute('data-page'), 10);
      loadResults(pages, key);
    });

    window.addEventListener('popstate', function () {
      var query = window.location.search.replace(/^\?/, '');
      if (query === lastQuery) { return; }
      applyUrlState(form);
      lastQuery = query;
      loadResults({ s: state.pages.s, n: state.pages.n }, null);
    });
  }

  document.addEventListener('DOMContentLoaded', initFilter);
})();
