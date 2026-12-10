// IlmiyJurnal — kichik, kutubxonasiz skriptlar
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // Mobil menyu va admin yon paneli
  $$('.nav-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.getElementById(btn.getAttribute('aria-controls'));
      if (!target) return;
      var open = target.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  // Tasdiqlash so'rovi: <form data-confirm="..."> yoki <button data-confirm="...">
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var msg = form.getAttribute('data-confirm');
    var submitter = e.submitter;
    if (submitter && submitter.getAttribute('data-confirm')) msg = submitter.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // Mualliflar qatorini qo'shish / o'chirish
  document.addEventListener('click', function (e) {
    var add = e.target.closest('[data-add-row]');
    if (add) {
      var box = $(add.getAttribute('data-add-row'));
      var tpl = $(box.getAttribute('data-template'));
      box.appendChild(tpl.content.cloneNode(true));
      var inputs = $$('input', box);
      if (inputs.length) inputs[inputs.length - 4].focus();
      return;
    }
    var rm = e.target.closest('[data-remove-row]');
    if (rm) {
      var row = rm.closest('.author-row');
      if ($$('.author-row', row.parentNode).length > 1) row.remove();
      else $$('input', row).forEach(function (i) { i.value = ''; });
      return;
    }
    var copy = e.target.closest('[data-copy]');
    if (copy) {
      var text = $(copy.getAttribute('data-copy')).textContent.trim();
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(function () {
        var old = copy.textContent; copy.textContent = '✔'; setTimeout(function () { copy.textContent = old; }, 1500);
      });
      return;
    }
    var tab = e.target.closest('[data-lang-tab]');
    if (tab) {
      var lang = tab.getAttribute('data-lang-tab');
      var form = tab.closest('form');
      $$('[data-lang-tab]', form).forEach(function (b) { b.classList.toggle('active', b === tab); });
      $$('.ml-field', form).forEach(function (f) { f.classList.toggle('hidden', f.getAttribute('data-lang') !== lang); });
    }
  });

  // Tanlov o'zgarganda formani yuborish: <select data-autosubmit> (CSP tufayli inline onchange ishlatilmaydi)
  $$('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { if (el.form) el.form.submit(); });
  });

  // O'rnatuvchi: MySQL maydonlari
  $$('input[name="driver"]').forEach(function (r) {
    r.addEventListener('change', function () {
      var box = $('#mysql-fields');
      if (box) box.classList.toggle('hidden', $('input[name="driver"]:checked').value !== 'mysql');
    });
  });

  // Checkbox bilan bog'liq blokni ko'rsatish: data-toggle="#id"
  $$('[data-toggle]').forEach(function (cb) {
    var target = $(cb.getAttribute('data-toggle'));
    var sync = function () { if (target) target.classList.toggle('hidden', !cb.checked); };
    cb.addEventListener('change', sync);
    sync();
  });
})();
