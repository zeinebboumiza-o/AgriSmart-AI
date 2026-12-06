/* Module Formations : filtres automatiques, formulaire d'inscription, compteurs. Aucun script inline (CSP du projet). */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {

    // ---- Filtres : soumission automatique (recherche « instantanée » avec temporisation)
    document.querySelectorAll('form[data-autofilter]').forEach(function (form) {
      var timer = null;
      var submit = function (id) {
        try { if (id) { sessionStorage.setItem('fm-focus', id); } } catch (e) {}
        var page = form.querySelector('input[name=page]'); if (page) { page.remove(); }
        form.submit();
      };
      var search = form.querySelector('input[type=search]');
      if (search) {
        search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { submit(search.id); }, 450); });
        try {
          if (sessionStorage.getItem('fm-focus') === search.id) {
            sessionStorage.removeItem('fm-focus');
            search.focus(); var l = search.value.length; search.setSelectionRange(l, l);
          }
        } catch (e) {}
      }
      form.querySelectorAll('select, input[type=date]').forEach(function (el) {
        el.addEventListener('change', function () { clearTimeout(timer); submit(null); });
      });
    });

    // ---- Compteur de caractères
    document.querySelectorAll('[data-counter]').forEach(function (ta) {
      var out = document.querySelector(ta.getAttribute('data-counter'));
      var upd = function () { if (out) { out.textContent = ta.value.length; } };
      ta.addEventListener('input', upd); upd();
    });

    // ---- Formulaire d'inscription
    var form = document.querySelector('form[data-fm-register]');
    if (!form) { return; }
    var expl = form.querySelector('#exploitation_id');
    var parc = form.querySelector('#parcelle_id');
    var all = [];
    if (expl) { try { all = JSON.parse(expl.getAttribute('data-parcelles-src') || '[]'); } catch (e) { all = []; } }
    var fillParcelles = function (keep) {
      if (!parc) { return; }
      var eid = expl ? parseInt(expl.value || '0', 10) : 0;
      parc.innerHTML = '';
      var none = document.createElement('option'); none.value = ''; none.textContent = eid ? '— Aucune précision —' : '— Choisissez d\'abord une exploitation —'; parc.appendChild(none);
      all.filter(function (p) { return p.e === eid; }).forEach(function (p) {
        var o = document.createElement('option'); o.value = p.id; o.textContent = p.n;
        if (keep && String(p.id) === String(keep)) { o.selected = true; }
        parc.appendChild(o);
      });
      parc.disabled = !eid;
    };
    if (expl) { expl.addEventListener('change', function () { fillParcelles(''); }); }
    fillParcelles(parc ? parc.getAttribute('data-selected') : '');

    var phone = form.querySelector('[data-phone]');
    var phoneOk = function () {
      if (!phone) { return true; }
      var d = phone.value.replace(/\D+/g, '');
      if (d.indexOf('00216') === 0) { d = d.slice(5); } else if (d.indexOf('216') === 0 && d.length === 11) { d = d.slice(3); }
      return /^[2459]\d{7}$/.test(d);
    };
    var showErr = function (el, msg) {
      var n = el.parentNode.querySelector('.fm-phone-err'); if (n) { n.remove(); }
      el.classList.toggle('invalid', !!msg);
      if (msg) { var s = document.createElement('span'); s.className = 'field-error fm-phone-err'; s.textContent = msg; el.parentNode.appendChild(s); }
    };
    if (phone) { phone.addEventListener('blur', function () { showErr(phone, phone.value && !phoneOk() ? 'Mobile tunisien invalide (8 chiffres commençant par 2, 4, 5 ou 9).' : ''); }); }

    var dlg = document.getElementById('fm-dialog');
    var submitBtn = document.getElementById('fm-submit');
    form.addEventListener('submit', function (ev) {
      if (form.getAttribute('data-confirmed') === '1') { return; }
      ev.preventDefault();
      if (phone && !phoneOk()) { showErr(phone, 'Mobile tunisien invalide (8 chiffres commençant par 2, 4, 5 ou 9).'); phone.focus(); return; }
      if (!form.checkValidity()) { form.reportValidity(); return; }
      if (!dlg || typeof dlg.showModal !== 'function') { form.setAttribute('data-confirmed', '1'); form.submit(); return; }
      var eo = expl && expl.selectedIndex > 0 ? expl.options[expl.selectedIndex].textContent : 'Non précisée';
      var po = parc && parc.selectedIndex > 0 ? parc.options[parc.selectedIndex].textContent : 'Non précisée';
      document.getElementById('dlg-expl').textContent = eo;
      document.getElementById('dlg-parc').textContent = po;
      dlg.showModal();
    });
    if (dlg) {
      document.getElementById('dlg-cancel').addEventListener('click', function () { dlg.close(); });
      document.getElementById('dlg-ok').addEventListener('click', function () {
        form.setAttribute('data-confirmed', '1');
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Envoi en cours…'; }
        dlg.close(); form.submit();
      });
    }
  });
})();
