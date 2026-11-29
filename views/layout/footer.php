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
    openDropdown = null;
  }

  selects.forEach(function (select) {
    if (select.multiple || select.dataset.searchable === 'false') return;
    var nonEmptyCount = Array.from(select.options).filter(function (o) { return o.value !== ''; }).length;
    if (select.dataset.searchable !== 'true' && nonEmptyCount <= 5) return;

    select.classList.add('sr-only');
    select.tabIndex = -1;

    var wrapper = document.createElement('div');
    wrapper.className = 'relative w-full font-sans';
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
    menu.className = 'absolute left-0 right-0 z-40 mt-1.5 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg';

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
      triggerLabel.textContent = selectedOpt ? selectedOpt.textContent.trim() : '-- Pilih --';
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
        btn.textContent = text;
        btn.disabled = opt.disabled;

        var isSelected = opt.value === select.value;
        btn.className = 'flex w-full items-center px-3.5 py-2 text-left text-xs transition '
          + (opt.disabled
            ? 'cursor-not-allowed text-slate-300 bg-slate-50/50'
            : (isSelected
              ? 'bg-primary/10 font-semibold text-primary'
              : 'text-slate-700 hover:bg-slate-50 focus:bg-slate-50 focus:outline-none'));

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
        menu.classList.remove('hidden');
        trigger.setAttribute('aria-expanded', 'true');
        openDropdown = { menu: menu, trigger: trigger };
        searchInput.focus();
      }
    });

    searchInput.addEventListener('input', function () {
      renderOptions(this.value);
    });

    select.addEventListener('change', syncLabel);
    syncLabel();
  });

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

</body>
</html>
