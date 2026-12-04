// MINASA — search overlay + add to cart (vanilla JS)
(function () {
  var cfg = window.MINASA || { base: '', csrf: '' };
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; };

  // ---------- TOAST ----------
  var toastTimer;
  function toast(msg, isError) {
    var t = $('toast'); if (!t) return;
    t.textContent = msg; t.style.background = isError ? 'var(--color-danger)' : '';
    t.classList.add('is-visible');
    clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.classList.remove('is-visible'); }, 2200);
  }

  // ---------- ADD TO CART ----------
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.js-add'); if (!b || b.disabled) return;
    b.disabled = true;
    var fd = new FormData();
    fd.append('csrf', cfg.csrf); fd.append('action', 'add');
    fd.append('product_id', b.dataset.id); fd.append('qty', '1'); fd.append('offer', b.dataset.offer || '0');
    fetch(cfg.base + '/cart_action.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        b.disabled = false;
        if (!res.ok) { toast(res.error || 'Could not add to cart', true); return; }
        var c = $('cartCount'); if (c) c.textContent = res.count;
        toast('✓ Added to cart');
      })
      .catch(function () { b.disabled = false; toast('Network error', true); });
  });

  // ---------- SEARCH ----------
  var overlay = $('searchOverlay'), input = $('searchInput'), results = $('searchResults'), timer;
  if (!overlay) return;
  var hint = '<div class="search-hint">পণ্যের নাম বা কোড লিখুন…</div>';
  function openSearch() { overlay.classList.add('is-open'); input.value = ''; results.innerHTML = hint; input.focus(); }
  function closeSearch() { overlay.classList.remove('is-open'); }
  $('searchBtn').addEventListener('click', openSearch);
  $('searchClose').addEventListener('click', closeSearch);
  overlay.addEventListener('click', function (e) { if (e.target === overlay) closeSearch(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSearch();
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); openSearch(); }
  });
  input.addEventListener('input', function () {
    clearTimeout(timer);
    var q = input.value.trim();
    if (!q) { results.innerHTML = hint; return; }
    timer = setTimeout(function () {
      fetch(cfg.base + '/search.php?q=' + encodeURIComponent(q))
        .then(function (r) { return r.json(); })
        .then(function (list) {
          if (!list.length) { results.innerHTML = '<div class="search-hint">কোনো পণ্য পাওয়া যায়নি।</div>'; return; }
          results.innerHTML = list.map(function (p) {
            return '<a class="search-result-item" href="' + cfg.base + '/product.php?id=' + p.id + '">' +
              '<img src="' + esc(p.image) + '" alt="">' +
              '<div class="search-result-info"><div class="search-result-name">' + esc(p.name) + '</div>' +
              '<div class="search-result-meta"><span class="product-card__code" style="position:static;font-size:11px;padding:2px 6px;">' + esc(p.code) + '</span> ' +
              '<span style="color:var(--color-clay);font-weight:700;">' + esc(p.price) + '</span></div></div></a>';
          }).join('');
        });
    }, 250);
  });
})();
