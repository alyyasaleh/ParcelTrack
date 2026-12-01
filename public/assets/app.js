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
});
