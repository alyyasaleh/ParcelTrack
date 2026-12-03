// public/assets/app.js - small UI helpers (no server code, no data leaves the page)
document.addEventListener('DOMContentLoaded', function () {

  // 1. "Show / Hide" button on every password box, plus a live length hint on new passwords
  document.querySelectorAll('input[type=password]').forEach(function (input) {
    var wrap = document.createElement('div');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    var toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'pw-toggle';
    toggle.textContent = 'Show';
    toggle.setAttribute('aria-label', 'Show or hide password');
    toggle.addEventListener('click', function () {
      var hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      toggle.textContent = hidden ? 'Hide' : 'Show';
    });
    wrap.appendChild(toggle);

    var min = parseInt(input.getAttribute('minlength') || '0', 10);
    if (min > 0 && input.getAttribute('autocomplete') === 'new-password') {
      var hint = document.createElement('div');
      hint.className = 'hint';
      wrap.parentNode.appendChild(hint);
      var update = function () {
        var n = input.value.length;
        hint.textContent = n + ' / ' + min + ' characters minimum';
        hint.className = 'hint' + (n >= min ? ' good' : '');
      };
      input.addEventListener('input', update);
      update();
    }
  });

  // 2. Ask "Are you sure?" before buttons marked data-confirm (for example Disable account)
  document.querySelectorAll('[data-confirm]').forEach(function (btn) {
    btn.addEventListener('click', function (ev) {
      if (!window.confirm(btn.getAttribute('data-confirm'))) { ev.preventDefault(); }
    });
  });

  // 3. Stop double clicks: after a form is sent, its submit button is disabled
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (ev.defaultPrevented) { return; }
      var b = form.querySelector('button[type=submit]');
      if (b) { setTimeout(function () { b.disabled = true; }, 0); }
    });
  });
  window.addEventListener('pageshow', function () {   // back button: make buttons usable again
    document.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = false; });
  });
  // 4. Dashboard page only: stat cards, donut chart and bars built from the table that is already there.
  //    Nothing is changed or sent anywhere; the original table stays on the page.
  (function () {
    if (!/\/m3\/dashboard\.php$/.test(window.location.pathname)) { return; }
    var table = document.querySelector('main table');
    if (!table) { return; }
    var COLORS = { 'Registered': ['#2563eb', '#38bdf8'], 'Assigned': ['#7c3aed', '#e879f9'], 'Out for Delivery': ['#f59e0b', '#fb7185'], 'Delivered': ['#059669', '#5eead4'], 'Failed': ['#dc2626', '#fb7185'] };
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var data = [];
    Array.prototype.slice.call(table.querySelectorAll('tr')).forEach(function (tr) {
      var c = tr.querySelectorAll('td');
      if (c.length < 2) { return; }
      data.push({ tr: tr, cell: c[1], name: c[0].textContent.trim(), n: parseInt(c[1].textContent, 10) || 0 });
    });
    if (!data.length) { return; }
    var total = data.reduce(function (s, d) { return s + d.n; }, 0);
    data.forEach(function (d) { var pair = COLORS[d.name] || ['#475569', '#94a3b8'];
      d.color = pair[0]; d.color2 = pair[1]; d.pct = total ? Math.round(d.n * 100 / total) : 0; });

    function el(tag, cls, text) {
      var e = document.createElement(tag);
      if (cls) { e.className = cls; }
      if (text !== undefined) { e.textContent = text; }
      return e;
    }

    // layout: donut on the left, cards on the right
    var wrap = el('section', 'dash');
    wrap.setAttribute('aria-label', 'Parcels by status');
    var donut = el('div', 'dash-donut');
    donut.setAttribute('role', 'img');
    donut.setAttribute('aria-label', 'Donut chart of ' + total + ' parcels by status');
    var hole = el('div', 'dash-hole');
    var totalNum = el('strong', '', '0');
    hole.appendChild(totalNum);
    hole.appendChild(el('span', '', 'parcels'));
    donut.appendChild(hole);
    var cards = el('div', 'dash-cards');
    wrap.appendChild(donut);
    wrap.appendChild(cards);

    var selected = null, hovered = null;

    function paintDonut() {
      var active = selected !== null ? selected : hovered;
      if (!total) { donut.style.background = '#e5e9f2'; return; }
      var stops = [], acc = 0;
      data.forEach(function (d, i) {
        var from = acc * 100 / total;
        acc += d.n;
        var to = acc * 100 / total;
        var on = (active === null || active === i);
        stops.push((on ? d.color : d.color + '33') + ' ' + from + '%', (on ? d.color2 : d.color2 + '33') + ' ' + to + '%');
      });
      donut.style.background = 'conic-gradient(' + stops.join(', ') + ')';
    }
    function refresh() {
      var active = selected !== null ? selected : hovered;
      data.forEach(function (d, i) {
        var dim = active !== null && active !== i;
        d.card.classList.toggle('is-dim', dim);
        d.card.classList.toggle('is-selected', selected === i);
        d.card.setAttribute('aria-pressed', selected === i ? 'true' : 'false');
        d.tr.classList.toggle('is-dim', dim);
        d.tr.classList.toggle('is-active', active === i);
      });
      paintDonut();
    }
    function toggle(i) { selected = (selected === i) ? null : i; refresh(); }

    data.forEach(function (d, i) {
      var card = el('div', 'dash-card');
      card.style.setProperty('--c', d.color);
      card.style.setProperty('--c2', d.color2);
      card.setAttribute('role', 'button');
      card.setAttribute('tabindex', '0');
      card.setAttribute('aria-pressed', 'false');
      card.appendChild(el('span', 'dash-label', d.name));
      var num = el('strong', 'dash-num', '0');
      card.appendChild(num);
      card.appendChild(el('span', 'dash-share', d.pct + '% of all parcels'));
      card.addEventListener('click', function () { toggle(i); });
      card.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); toggle(i); } });
      card.addEventListener('mouseenter', function () { hovered = i; refresh(); });
      card.addEventListener('mouseleave', function () { hovered = null; refresh(); });
      d.card = card; d.numEl = num;
      cards.appendChild(card);

      // table row: colour dot, percentage, proportion bar (original text and numbers stay)
      var dot = el('span', 'dash-dot');
      dot.style.background = 'linear-gradient(135deg, ' + d.color + ', ' + d.color2 + ')';
      d.tr.cells[0].insertBefore(dot, d.tr.cells[0].firstChild);
      d.cell.appendChild(el('span', 'dash-pct', d.pct + '%'));
      var bar = el('span', 'dash-bar');
      var fill = el('i');
      fill.style.background = 'linear-gradient(90deg, ' + d.color + ', ' + d.color2 + ')';
      bar.appendChild(fill);
      d.cell.appendChild(bar);
      d.fill = fill;
      d.tr.classList.add('dash-row');
      d.tr.addEventListener('click', function () { toggle(i); });
      d.tr.addEventListener('mouseenter', function () { hovered = i; refresh(); });
      d.tr.addEventListener('mouseleave', function () { hovered = null; refresh(); });
    });

    table.parentNode.insertBefore(wrap, table);
    refresh();

    // count-up animation and bar growth (skipped for people who prefer reduced motion)
    function setNums(k) {
      totalNum.textContent = Math.round(total * k);
      data.forEach(function (d) { d.numEl.textContent = Math.round(d.n * k); });
    }
    function setBars(on) {
      data.forEach(function (d) { d.fill.style.width = on ? d.pct + '%' : '0%'; });
    }
    if (reduce) { setNums(1); setBars(true); return; }
    setBars(false);
    window.requestAnimationFrame(function () { window.requestAnimationFrame(function () { setBars(true); }); });
    var start = null, dur = 800;
    function step(ts) {
      if (start === null) { start = ts; }
      var k = Math.min(1, (ts - start) / dur);
      setNums(1 - Math.pow(1 - k, 3));
      if (k < 1) { window.requestAnimationFrame(step); } else { setNums(1); }
    }
    window.requestAnimationFrame(step);
  })();
});
