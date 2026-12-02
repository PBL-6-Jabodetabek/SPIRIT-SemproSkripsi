</main> <!-- End Main Content Container -->

  </div> <!-- End Main Area Wrapper -->

</div> <!-- End App Wrapper -->

<!-- Searchable Select Enhancer -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  var selects = Array.from(document.querySelectorAll('select'));
  var openDropdown = null;

  function closeAll() {
    if (!openDropdown) return;
    openDropdown.menu.classList.add('hidden');
    openDropdown.trigger.setAttribute('aria-expanded', 'false');
    if (openDropdown.overflowContainer) {
      openDropdown.overflowContainer.style.overflow = openDropdown.previousOverflow;
    }
    openDropdown = null;
  }

  function enhanceSelect(select) {
    if (!select || select.dataset.searchableEnhanced === '1') return;
    if (select.multiple || select.dataset.searchable === 'false') return;
    var nonEmptyCount = Array.from(select.options).filter(function (o) { return o.value !== ''; }).length;
    if (select.dataset.searchable !== 'true' && nonEmptyCount <= 5) return;

    select.dataset.searchableEnhanced = '1';
    var hasQuotaSelect = select.hasAttribute('data-advisor-select') || select.hasAttribute('data-examiner-select');
    select.classList.add('sr-only');
    select.tabIndex = -1;

    var wrapper = document.createElement('div');
    var widthClasses = Array.from(select.classList).filter(function (c) {
      return /^(sm:|md:|lg:|xl:)?(w-|shrink-)/.test(c);
    });
    wrapper.className = 'searchable-select-wrapper relative font-sans ' + (widthClasses.length ? widthClasses.join(' ') : 'w-full');
    select.parentNode.insertBefore(wrapper, select.nextSibling);

    var trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.className = 'flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-left text-sm text-slate-800 shadow-sm transition hover:border-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400';

    var triggerLabel = document.createElement('span');
    triggerLabel.className = 'truncate';

    var chevron = document.createElement('span');
    chevron.className = 'shrink-0 text-slate-400';
    chevron.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>';

    trigger.appendChild(triggerLabel);
    trigger.appendChild(chevron);

    var menu = document.createElement('div');
    menu.className = 'absolute left-0 right-0 z-40 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg';

    var searchWrap = document.createElement('div');
    searchWrap.className = 'border-b border-slate-100 p-2';

    var searchInput = document.createElement('input');
    searchInput.type = 'search';
    searchInput.placeholder = 'Cari pilihan...';
    searchInput.className = 'block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20';
    searchWrap.appendChild(searchInput);

    var list = document.createElement('ul');
    list.setAttribute('role', 'listbox');
    list.className = 'max-h-56 overflow-y-auto py-1 text-sm';

    menu.appendChild(searchWrap);
    menu.appendChild(list);
    wrapper.appendChild(trigger);
    wrapper.appendChild(menu);

    function syncLabel() {
      var selectedOpt = select.options[select.selectedIndex];
      var quotaUsed = Number(selectedOpt && selectedOpt.dataset.quotaUsed);
      var quotaMax = Number(selectedOpt && selectedOpt.dataset.quotaMax);
      var hasQuota = hasQuotaSelect
        && selectedOpt
        && selectedOpt.value !== ''
        && selectedOpt.dataset.quotaUsed !== ''
        && selectedOpt.dataset.quotaMax !== ''
        && Number.isFinite(quotaUsed)
        && Number.isFinite(quotaMax)
        && quotaMax > 0;

      triggerLabel.replaceChildren();
      triggerLabel.className = 'truncate';
      if (hasQuota) {
        triggerLabel.className = 'flex min-w-0 items-center gap-2';

        var dosenName = document.createElement('span');
        dosenName.className = 'truncate';
        dosenName.textContent = selectedOpt.dataset.advisorName || selectedOpt.dataset.dosenName || selectedOpt.textContent.trim();

        var quota = document.createElement('span');
        // PERBAIKAN 1: Label kuota di dropdown terpilih
        quota.className = 'inline-flex h-5 shrink-0 items-center justify-center rounded-full bg-primary/10 px-2 text-xs font-bold whitespace-nowrap text-primary';
        quota.textContent = '(' + quotaUsed + '/' + quotaMax + ')';
        quota.setAttribute('aria-label', 'Kuota terpakai ' + quotaUsed + ' dari ' + quotaMax);

        triggerLabel.appendChild(dosenName);
        triggerLabel.appendChild(quota);
      } else {
        triggerLabel.textContent = selectedOpt ? selectedOpt.textContent.trim() : '-- Pilih --';
      }
      triggerLabel.classList.toggle('text-slate-400', !select.value);
      trigger.disabled = select.disabled;
    }

    function renderOptions(query) {
      list.innerHTML = '';
      var q = String(query || '').toLowerCase().trim();
      var count = 0;

      Array.from(select.options).forEach(function (opt) {
        var text = opt.textContent.trim();
        if (q !== '' && !text.toLowerCase().includes(q)) return;
        count++;

        var li = document.createElement('li');
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.disabled = opt.disabled;

        var isSelected = opt.value === select.value;
        var quotaUsed = Number(opt.dataset.quotaUsed);
        var quotaMax = Number(opt.dataset.quotaMax);
        var hasQuota = hasQuotaSelect
          && opt.value !== ''
          && opt.dataset.quotaUsed !== ''
          && opt.dataset.quotaMax !== ''
          && Number.isFinite(quotaUsed)
          && Number.isFinite(quotaMax)
          && quotaMax > 0;

        if (hasQuota) {
          btn.className = 'flex w-full items-center justify-between gap-3 px-3.5 py-2 text-left text-xs transition '
            + (opt.disabled
              ? 'cursor-not-allowed bg-slate-50/50'
              : (isSelected
                ? 'bg-primary/10 text-primary'
                : 'text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none'));

          // Lecturer option layout: name and identifier on the left, quota badge on the right.
          var details = document.createElement('span');
          details.className = 'flex min-w-0 flex-col gap-1';

          var name = document.createElement('span');
          name.className = 'truncate font-semibold ' + (opt.disabled ? 'text-slate-400' : '');
          name.textContent = opt.dataset.advisorName || opt.dataset.dosenName || text;
          details.appendChild(name);

          if (opt.dataset.advisorIdentity) {
            var identity = document.createElement('span');
            identity.className = 'truncate text-xs text-slate-500';
            identity.textContent = opt.dataset.advisorIdentity || opt.dataset.dosenIdentity;
            details.appendChild(identity);
          }

          var quota = document.createElement('span');
          // PERBAIKAN 2: Label kuota di dalam list dropdown
          quota.className = 'inline-flex h-6 shrink-0 items-center justify-center rounded-full px-2.5 text-xs font-bold whitespace-nowrap '
            + (opt.disabled
              ? 'bg-slate-50 text-slate-700'
              : 'bg-primary text-white');
          quota.textContent = '(' + quotaUsed + '/' + quotaMax + ')';
          quota.setAttribute('aria-label', 'Kuota terpakai ' + quotaUsed + ' dari ' + quotaMax);

          btn.appendChild(details);
          btn.appendChild(quota);
        } else {
          btn.textContent = text;
          btn.className = 'flex w-full items-center px-3.5 py-2 text-left text-xs transition '
            + (opt.disabled
              ? 'cursor-not-allowed text-slate-300 bg-slate-50/50'
              : (isSelected
                ? 'bg-primary/10 font-semibold text-primary'
                : 'text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none'));
        }

        btn.addEventListener('click', function () {
          if (opt.disabled) return;
          select.value = opt.value;
          syncLabel();
          closeAll();
          select.dispatchEvent(new Event('change', { bubbles: true }));
        });

        li.appendChild(btn);
        list.appendChild(li);
      });

      if (count === 0) {
        var empty = document.createElement('li');
        empty.className = 'px-3.5 py-3 text-center text-xs italic text-slate-400';
        empty.textContent = 'Tidak ada hasil ditemukan';
        list.appendChild(empty);
      }
    }

    trigger.addEventListener('click', function () {
      if (select.disabled) return;
      var wasOpen = !menu.classList.contains('hidden');
      closeAll();
      if (!wasOpen) {
        searchInput.value = '';
        renderOptions('');

        // Auto drop-up if near bottom of viewport
        var rect = trigger.getBoundingClientRect();
        var spaceBelow = window.innerHeight - rect.bottom;
        var spaceAbove = rect.top;
        if (spaceBelow < 280 && spaceAbove > spaceBelow) {
          menu.style.top = 'auto';
          menu.style.bottom = '100%';
          menu.style.marginTop = '0';
          menu.style.marginBottom = '6px';
        } else {
          menu.style.bottom = 'auto';
          menu.style.top = '100%';
          menu.style.marginTop = '6px';
          menu.style.marginBottom = '0';
        }

        var overflowContainer = select.closest('[data-searchable-select-container]');
        var previousOverflow = '';
        if (overflowContainer) {
          previousOverflow = overflowContainer.style.overflow;
          overflowContainer.style.overflow = 'visible';
        }

        menu.classList.remove('hidden');
        trigger.setAttribute('aria-expanded', 'true');
        openDropdown = { menu: menu, trigger: trigger, overflowContainer: overflowContainer, previousOverflow: previousOverflow };
        searchInput.focus();
      }
    });

    searchInput.addEventListener('input', function () {
      renderOptions(this.value);
    });

    select.addEventListener('change', syncLabel);
    syncLabel();
  }

  window.enhanceSearchableSelect = enhanceSelect;
  selects.forEach(enhanceSelect);

  document.addEventListener('click', function (e) {
    if (openDropdown && !openDropdown.menu.parentNode.contains(e.target)) {
      closeAll();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeAll();
  });
});
</script>

<!-- Client-Side Table Pagination Enhancer (for tables without server-side pagination) -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  var perPage = 10;
  var tables = Array.from(document.querySelectorAll('table'));

  tables.forEach(function (table) {
    if (table.dataset.paginate === 'false') return;
    var tbody = table.querySelector('tbody');
    if (!tbody) return;

    // Skip tables that already have server-side pagination in the same card/container
    var container = table.closest('section, div.rounded-2xl, div.bg-white') || table.parentNode;
    if (container && container.querySelector('nav[aria-label*="Pagination"], nav[aria-label*="pagination"]')) return;

    var rows = Array.from(tbody.querySelectorAll('tr')).filter(function (tr) {
      return !tr.querySelector('td[colspan]');
    });

    if (rows.length <= perPage) return;

    var currentPage = 1;
    var totalPages = Math.ceil(rows.length / perPage);

    var footer = document.createElement('div');
    footer.className = 'flex flex-col gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3.5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 font-sans';

    var info = document.createElement('span');
    var nav = document.createElement('nav');
    nav.setAttribute('aria-label', 'Pagination');
    nav.className = 'flex flex-wrap items-center gap-1.5';

    footer.appendChild(info);
    footer.appendChild(nav);

    var scrollWrap = table.closest('.overflow-x-auto') || table;
    scrollWrap.parentNode.insertBefore(footer, scrollWrap.nextSibling);

    function renderPage(page) {
      currentPage = Math.min(Math.max(1, page), totalPages);
      var start = (currentPage - 1) * perPage;
      var end = Math.min(start + perPage, rows.length);

      rows.forEach(function (row, idx) {
        row.classList.toggle('hidden', idx < start || idx >= end);
      });

      info.innerHTML = 'Menampilkan <strong class="text-slate-700">' + (start + 1) + '–' + end + '</strong> dari <strong class="text-slate-700">' + rows.length + '</strong> data';
      nav.innerHTML = '';

      var prevBtn = document.createElement('button');
      prevBtn.type = 'button';
      prevBtn.textContent = 'Sebelumnya';
      prevBtn.disabled = currentPage <= 1;
      prevBtn.className = 'rounded-lg border px-3 py-1.5 text-xs font-medium transition focus:outline-none focus:ring-2 focus:ring-primary/30 '
        + (currentPage <= 1
          ? 'border-slate-200 bg-slate-50 text-slate-300 cursor-not-allowed'
          : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50');
      prevBtn.addEventListener('click', function () { renderPage(currentPage - 1); });
      nav.appendChild(prevBtn);

      for (var p = 1; p <= totalPages; p++) {
        (function (pageNum) {
          var pageBtn = document.createElement('button');
          pageBtn.type = 'button';
          pageBtn.textContent = String(pageNum);
          var isActive = pageNum === currentPage;
          pageBtn.className = 'flex h-8 w-8 items-center justify-center rounded-lg border text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-primary/30 '
            + (isActive
              ? 'border-primary bg-primary text-white shadow-sm'
              : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50');
          pageBtn.addEventListener('click', function () { renderPage(pageNum); });
          nav.appendChild(pageBtn);
        })(p);
      }

      var nextBtn = document.createElement('button');
      nextBtn.type = 'button';
      nextBtn.textContent = 'Selanjutnya';
      nextBtn.disabled = currentPage >= totalPages;
      nextBtn.className = 'rounded-lg border px-3 py-1.5 text-xs font-medium transition focus:outline-none focus:ring-2 focus:ring-primary/30 '
        + (currentPage >= totalPages
          ? 'border-slate-200 bg-slate-50 text-slate-300 cursor-not-allowed'
          : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50');
      nextBtn.addEventListener('click', function () { renderPage(currentPage + 1); });
      nav.appendChild(nextBtn);
    }

    renderPage(1);
  });
});
</script>

<!-- Modal Konfirmasi Global -->
<div id="modalGlobalConfirm" class="fixed inset-0 z-50 hidden overflow-y-auto font-sans" role="dialog" aria-modal="true" aria-labelledby="modal-global-title">
  <div id="modalGlobalBackdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity"></div>

  <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
    <div class="relative w-full max-w-sm transform overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 text-left shadow-xl transition-all space-y-5">
      <div class="flex items-start gap-4">
        <div id="modalGlobalIconWrap" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
          <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
            <line x1="12" y1="9" x2="12" y2="13"></line>
            <line x1="12" y1="17" x2="12.01" y2="17"></line>
          </svg>
        </div>
        <div>
          <h3 id="modal-global-title" class="text-base font-bold text-slate-800">Konfirmasi Tindakan</h3>
          <p id="modalGlobalMessage" class="mt-1 text-xs leading-relaxed text-slate-500">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
        </div>
      </div>

      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <button id="btnCancelGlobalConfirm" type="button" class="inline-flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 sm:w-auto">
          Batal
        </button>
        <button id="btnProceedGlobalConfirm" type="button" class="inline-flex w-full items-center justify-center rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400 sm:w-auto">
          Ya, Lanjutkan
        </button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var globalModal = document.getElementById('modalGlobalConfirm');
  var globalBackdrop = document.getElementById('modalGlobalBackdrop');
  var globalMsg = document.getElementById('modalGlobalMessage');
  var btnCancel = document.getElementById('btnCancelGlobalConfirm');
  var btnProceed = document.getElementById('btnProceedGlobalConfirm');
  var onConfirmCallback = null;
  var isGloballyConfirming = false;

  var originalConfirm = window.confirm;
  window.confirm = function (msg) {
    if (isGloballyConfirming) {
      return true;
    }
    return originalConfirm(msg);
  };

  function closeGlobalModal() {
    if (!globalModal) return;
    globalModal.classList.add('hidden');
    if (btnCancel) btnCancel.classList.remove('hidden');
    if (btnProceed) btnProceed.textContent = 'Ya, Lanjutkan';
    onConfirmCallback = null;
  }

  window.showGlobalConfirm = function (opts, callback) {
    if (typeof opts === 'string') opts = { message: opts };
    if (globalMsg) globalMsg.textContent = opts.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
    if (btnCancel) btnCancel.classList.remove('hidden');
    if (btnProceed) btnProceed.textContent = 'Ya, Lanjutkan';
    onConfirmCallback = callback;
    if (globalModal) globalModal.classList.remove('hidden');
  };

  window.showGlobalAlert = function (msg) {
    if (globalMsg) globalMsg.textContent = String(msg || '');
    if (btnCancel) btnCancel.classList.add('hidden');
    if (btnProceed) btnProceed.textContent = 'Mengerti';
    onConfirmCallback = null;
    if (globalModal) globalModal.classList.remove('hidden');
  };

  window.alert = window.showGlobalAlert;

  if (btnCancel) btnCancel.addEventListener('click', closeGlobalModal);
  if (globalBackdrop) globalBackdrop.addEventListener('click', closeGlobalModal);
  if (btnProceed) {
    btnProceed.addEventListener('click', function () {
      var cb = onConfirmCallback;
      closeGlobalModal();
      if (typeof cb === 'function') cb();
    });
  }

  // Intercept form submissions with data-confirm or onsubmit confirm()
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form._globalConfirmed) {
      delete form._globalConfirmed;
      return;
    }

    var message = form.dataset.confirm || '';
    if (!message) {
      var onsubmitAttr = form.getAttribute('onsubmit') || '';
      if (onsubmitAttr.includes('confirm(')) {
        var match = onsubmitAttr.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/);
        if (match && match[2]) {
          message = match[2];
        }
      }
    }

    if (!message && e.submitter && e.submitter.dataset.confirm) {
      message = e.submitter.dataset.confirm;
    }

    if (message) {
      e.preventDefault();
      e.stopImmediatePropagation();
      window.showGlobalConfirm({ message: message }, function () {
        form._globalConfirmed = true;
        isGloballyConfirming = true;
        var origOnsubmit = form.getAttribute('onsubmit');
        if (origOnsubmit) form.removeAttribute('onsubmit');
        try {
          if (typeof form.requestSubmit === 'function') {
            form.requestSubmit(e.submitter);
          } else {
            form.submit();
          }
        } finally {
          setTimeout(function () {
            isGloballyConfirming = false;
            if (origOnsubmit) form.setAttribute('onsubmit', origOnsubmit);
          }, 100);
        }
      });
    }
  }, true);
});
</script>

</body>
</html>