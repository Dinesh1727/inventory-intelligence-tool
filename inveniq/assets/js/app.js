// InvenIQ — small UI helpers
(function(){
  const root = document.documentElement;
  const savedTheme = localStorage.getItem('iq-theme') || 'light';
  root.setAttribute('data-bs-theme', savedTheme);
  const tt = document.getElementById('themeToggle');
  if (tt) tt.addEventListener('click', () => {
    const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-bs-theme', next);
    localStorage.setItem('iq-theme', next);
  });

  const tog = document.getElementById('sidebarToggle');
  if (tog) tog.addEventListener('click', () => document.querySelector('.sidebar').classList.toggle('open'));

  // Global product search autocomplete
  const input = document.getElementById('globalSearch');
  const out = document.getElementById('searchResults');
  if (input && out) {
    let t;
    input.addEventListener('input', () => {
      clearTimeout(t);
      const q = input.value.trim();
      if (!q) { out.classList.remove('show'); out.innerHTML=''; return; }
      t = setTimeout(async () => {
        const res = await fetch(window.BASE_URL + 'api/search.php?q=' + encodeURIComponent(q));
        const data = await res.json();
        out.innerHTML = data.length ? data.map(p =>
          `<a href="${window.BASE_URL}modules/products/edit.php?id=${p.id}"><span>${p.name} <small style="color:var(--muted)">${p.sku}</small></span><span>Stock: ${p.stock}</span></a>`
        ).join('') : '<a><span>No products found</span></a>';
        out.classList.add('show');
      }, 180);
    });
    document.addEventListener('click', (e) => {
      if (!out.contains(e.target) && e.target !== input) out.classList.remove('show');
    });
  }
})();
