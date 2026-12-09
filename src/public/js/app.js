(function () {
  var dlg = document.getElementById('confirm');
  var pending = null;

  function ask(el) {
    pending = el.closest('form');
    dlg.querySelector('[data-t]').textContent = el.dataset.confirmTitle;
    dlg.querySelector('[data-m]').innerHTML = el.dataset.confirmText || '';
    dlg.querySelector('[data-ok]').textContent = el.dataset.confirmOk || 'OK';
    dlg.showModal();
  }

  document.addEventListener('click', function (e) {
    var sw = e.target.closest('input.js-switch');
    if (sw) {
      // Pendant le clic, sw.checked vaut déjà le nouvel état demandé.
      e.preventDefault();
      if (!sw.checked && sw.dataset.confirmTitle && dlg) ask(sw); else sw.closest('form').submit();
      return;
    }
    var b = e.target.closest('button[data-confirm-title]');
    if (b && dlg) { e.preventDefault(); ask(b); return; }
    if (e.target.closest('[data-cancel]') && dlg) { dlg.close(); return; }
    if (e.target.closest('[data-ok]') && pending) { pending.submit(); return; }
    var eye = e.target.closest('[data-eye]');
    if (eye) { var i = eye.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; }
  });

  // Choix du rôle : affiche les permissions de l'assistant juridique
  var role = document.getElementById('role'), perms = document.getElementById('perms');
  if (role && perms) {
    var t = function () { perms.style.display = role.value === 'assistant' ? 'block' : 'none'; };
    role.addEventListener('change', t); t();
  }
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { el.closest('form').submit(); });
  });
})();
