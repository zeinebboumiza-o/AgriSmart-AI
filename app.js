/* AgriSmart AI : comportements UI (aucun script inline, compatible CSP). */
document.addEventListener('DOMContentLoaded', function () {
  // Bouton menu : bascule la classe "open" sur la cible
  document.querySelectorAll('[data-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var t = document.querySelector(btn.getAttribute('data-toggle'));
      if (t) { var o = t.classList.toggle('open'); btn.setAttribute('aria-expanded', o ? 'true' : 'false'); }
    });
  });
  // Confirmation avant action destructive (aucun script inline : compatible CSP)
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) { ev.preventDefault(); }
    });
  });
  // Afficher/masquer un mot de passe
  document.querySelectorAll('[data-reveal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var i = document.getElementById(btn.getAttribute('data-reveal'));
      if (i) { i.type = i.type === 'password' ? 'text' : 'password'; }
    });
  });
  // Apparition douce des sections
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
  }
});

/* Contrôle de saisie côté navigateur (formulaires <form data-validate>).
   Complément de l'UX uniquement : le serveur (PHP) revalide TOUJOURS toutes les données. */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var clear = function (f) {
      f.classList.remove('invalid');
      var n = f.nextElementSibling;
      if (n && n.classList.contains('field-error')) { n.remove(); }
    };
    var fail = function (f, msg) {
      f.classList.add('invalid');
      var s = document.createElement('span');
      s.className = 'field-error';
      s.textContent = msg;
      f.insertAdjacentElement('afterend', s);   // message juste sous le champ concerné
      return false;
    };
    var check = function (f) {
      clear(f);
      var v = (f.value || '').trim();
      if ((f.hasAttribute('required') || f.hasAttribute('data-required')) && v === '') { return fail(f, 'Ce champ est obligatoire.'); }
      if (v === '') { return true; }
      var minL = f.getAttribute('data-minlength') || f.getAttribute('minlength');
      var maxL = f.getAttribute('data-maxlength') || f.getAttribute('maxlength');
      var longueur = Array.from(v).length;
      if (minL && longueur < parseInt(minL, 10)) { return fail(f, 'Minimum ' + minL + ' caractères.'); }
      if (maxL && longueur > parseInt(maxL, 10)) { return fail(f, 'Maximum ' + maxL + ' caractères.'); }
      if (f.hasAttribute('data-words') && (v.match(/\p{L}/gu) || []).length < 3) {
        return fail(f, 'Le texte doit contenir des mots.');
      }
      if (f.getAttribute('data-type') === 'date') {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v);
        var d = m ? new Date(Date.UTC(+m[1], +m[2] - 1, +m[3])) : null;
        if (!d || isNaN(d.getTime()) || d.toISOString().slice(0, 10) !== v) { return fail(f, 'Date invalide (format AAAA-MM-JJ).'); }
        var dMax = f.getAttribute('data-date-max');
        if (dMax && v > dMax) { return fail(f, 'La date ne peut pas être dans le futur.'); }
        var source = document.getElementById(f.getAttribute('data-date-min-from') || '');
        var choix = source && source.selectedOptions ? source.selectedOptions[0] : null;
        var dMin = choix ? choix.getAttribute('data-semis') : null;
        if (dMin && v < dMin) { return fail(f, 'La date ne peut pas précéder le semis (' + dMin + ').'); }
      }
      if (f.type === 'file' && f.files.length) {
        var fichier = f.files[0];
        var exts = (f.getAttribute('data-ext') || '').split(',');
        if (exts[0] && exts.indexOf(fichier.name.split('.').pop().toLowerCase()) === -1) {
          return fail(f, 'Format accepté : ' + exts.join(', ') + '.');
        }
        var taille = parseInt(f.getAttribute('data-max-size') || '0', 10);
        if (taille && fichier.size > taille) { return fail(f, 'Fichier trop volumineux (2 Mo maximum).'); }
      }
      var isNum = f.getAttribute('data-type') === 'number' || f.type === 'number';
      if (isNum) {
        var x = Number(v.replace(',', '.'));
        if (isNaN(x)) { return fail(f, 'Veuillez saisir un nombre valide.'); }
        var min = f.getAttribute('data-min') !== null ? f.getAttribute('data-min') : f.getAttribute('min');
        var max = f.getAttribute('data-max') !== null ? f.getAttribute('data-max') : f.getAttribute('max');
        if (min !== null && x < Number(min)) { return fail(f, 'La valeur doit être au moins ' + min + '.'); }
        if (max !== null && x > Number(max)) { return fail(f, 'La valeur doit être au plus ' + max + '.'); }
      }
      return true;
    };
    var fields = form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]), select, textarea');
    fields.forEach(function (f) {
      f.addEventListener('blur', function () { check(f); });
      // Dès que la saisie est corrigée, le message disparaît (le bouton ne « saute » pas au moment du clic).
      ['input', 'change'].forEach(function (type) {
        f.addEventListener(type, function () { if (f.classList.contains('invalid')) { check(f); } });
      });
    });
    form.addEventListener('submit', function (ev) {
      var ok = true;
      fields.forEach(function (f) { if (!check(f)) { ok = false; } });
      var la = form.querySelector('[name=latitude]'), lo = form.querySelector('[name=longitude]');
      if (la && lo && ((la.value.trim() === '') !== (lo.value.trim() === ''))) {
        var target = la.value.trim() === '' ? la : lo;
        clear(target); fail(target, 'Renseignez latitude ET longitude, ou aucune des deux.'); ok = false;
      }
      if (!ok) { ev.preventDefault(); var first = form.querySelector('.invalid'); if (first) { first.focus(); } }
    });
  });
});
