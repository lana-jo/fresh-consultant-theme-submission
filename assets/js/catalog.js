/**
 * Fresh Consultant: filter katalog dan pagination via AJAX.
 */
(function () {
  'use strict';

  var state = { pages: { s: 1, n: 1 }, loading: false };
  var $ = FreshUI.$;
  var $$ = FreshUI.$$;

  function pageLabel(number) {
    return freshData.i18n.page + ' ' + number;
  }

  function collectFilterData(pages) {
    var form = $('#fc-filter-form');
    var data = form ? new FormData(form) : new FormData();
    data.append('action', 'fc_filter_pelatihan');
    data.append('nonce', freshData.nonce);
    data.append('page_s', pages.s);
    data.append('page_n', pages.n);
    return data;
  }

  function renderPagination(key, pages, current) {
    var nav = $('[data-pagination="' + key + '"]');
    if (!nav) {
      return;
    }
    if (pages < 2) {
      nav.innerHTML = '';
      return;
    }
    var html = '';
    if (current > 1) {
      html +=
        '<a class="fc-page" href="#" data-page="' + (current - 1) + '" aria-label="' + freshData.i18n.prevPage + '">&lsaquo;</a>';
    }
    for (var i = 1; i <= pages; i++) {
      var active = i === current;
      html +=
        '<a class="fc-page' + (active ? ' is-active' : '') + '" href="#" data-page="' + i + '" aria-label="' + pageLabel(i) + '"' +
        (active ? ' aria-current="page"' : '') + '>' + i + '</a>';
    }
    if (current < pages) {
      html +=
        '<a class="fc-page" href="#" data-page="' + (current + 1) + '" aria-label="' + freshData.i18n.nextPage + '">&rsaquo;</a>';
    }
    nav.innerHTML = html;
  }

  function toggleSections(sertifikasi) {
    var sertifikasiSection = $('[data-section="s"]');
    if (sertifikasiSection) {
      sertifikasiSection.hidden = sertifikasi === '0';
    }
    var nonSertifikasiSection = $('[data-section="n"]');
    if (nonSertifikasiSection) {
      nonSertifikasiSection.hidden = sertifikasi === '1';
    }
  }

  function renderSkeleton(grid) {
    grid.setAttribute('aria-busy', 'true');
    var html = '';
    for (var i = 0; i < 4; i++) {
      html += '<div class="fc-skeleton-card">'
        + '<div class="fc-skeleton-card__media fc-skeleton-line"></div>'
        + '<div class="fc-skeleton-card__body">'
        + '<div class="fc-skeleton-line"></div>'
        + '<div class="fc-skeleton-line"></div>'
        + '<div class="fc-skeleton-line"></div>'
        + '</div></div>';
    }
    grid.innerHTML = html;
  }

  function loadResults(pages, scrollTarget) {
    if (state.loading) {
      return;
    }
    state.loading = true;
    var previous = {};
    $$('.fc-grid').forEach(function (grid) {
      previous[grid.getAttribute('data-grid')] = grid.innerHTML;
      renderSkeleton(grid);
    });

    fetch(freshData.ajaxUrl, { method: 'POST', body: collectFilterData(pages), credentials: 'same-origin' })
      .then(function (response) {
        return response.json();
      })
      .then(function (result) {
        if (!result || !result.success) {
          throw new Error('failed');
        }
        ['s', 'n'].forEach(function (key) {
          var grid = $('[data-grid="' + key + '"]');
          if (grid) {
            grid.innerHTML = result.data['html_' + key];
            grid.removeAttribute('aria-busy');
          }
          state.pages[key] = result.data['page_' + key];
          renderPagination(key, result.data['pages_' + key], result.data['page_' + key]);
        });
        toggleSections(result.data.sertifikasi);
        if (scrollTarget) {
          var section = $('[data-section="' + scrollTarget + '"]');
          if (section) {
            FreshUI.scrollTo(section);
          }
        }
      })
      .catch(function () {
        $$('.fc-grid').forEach(function (grid) {
          var key = grid.getAttribute('data-grid');
          if (previous[key] !== undefined) {
            grid.innerHTML = previous[key];
          }
          grid.removeAttribute('aria-busy');
        });
        FreshUI.toast(freshData.i18n.error, 'error');
      })
      .finally(function () {
        state.loading = false;
      });
  }

  function initFilter() {
    var form = $('#fc-filter-form');
    if (!form) {
      return;
    }

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      loadResults({ s: 1, n: 1 }, null);
    });

    $$('.fc-chip select', form).forEach(function (select) {
      select.addEventListener('change', function () {
        loadResults({ s: 1, n: 1 }, null);
      });
    });

    document.addEventListener('click', function (event) {
      if (event.target.closest('.fc-empty__reset')) {
        form.reset();
        loadResults({ s: 1, n: 1 }, null);
        return;
      }
      var link = event.target.closest('[data-pagination] .fc-page');
      if (!link) {
        return;
      }
      event.preventDefault();
      var key = link.closest('[data-pagination]').getAttribute('data-pagination');
      var page = parseInt(link.getAttribute('data-page'), 10);
      var pages = { s: state.pages.s, n: state.pages.n };
      pages[key] = page;
      loadResults(pages, key);
    });
  }

  document.addEventListener('DOMContentLoaded', initFilter);
})();
