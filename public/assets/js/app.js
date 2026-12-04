(function () {
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fr = function (v, dec) { return Number(v).toLocaleString('fr-FR', { minimumFractionDigits: dec, maximumFractionDigits: dec }); };

  document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        var t = document.querySelector(btn.getAttribute('data-toggle'));
        if (t) { var o = t.classList.toggle('open'); btn.setAttribute('aria-expanded', o ? 'true' : 'false'); }
      });
    });
    document.addEventListener('click', function (ev) {
      var sb = document.getElementById('sidebar');
      if (sb && sb.classList.contains('open') && !sb.contains(ev.target)) { sb.classList.remove('open'); }
      document.querySelectorAll('details.profile-menu[open]').forEach(function (d) { if (!d.contains(ev.target)) { d.removeAttribute('open'); } });
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') { document.querySelectorAll('details.profile-menu[open]').forEach(function (d) { d.removeAttribute('open'); }); }
      if (ev.key === '/' && !/input|textarea|select/i.test((document.activeElement || {}).tagName || '')) {
        var s = document.querySelector('.search input'); if (s) { ev.preventDefault(); s.focus(); }
      }
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (ev) { if (!window.confirm(f.getAttribute('data-confirm'))) { ev.preventDefault(); } });
    });

    document.querySelectorAll('[data-reveal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var i = document.getElementById(btn.getAttribute('data-reveal'));
        if (i) { i.type = i.type === 'password' ? 'text' : 'password'; btn.setAttribute('aria-pressed', i.type === 'text' ? 'true' : 'false'); }
      });
    });

    var head = document.querySelector('.site-header');
    if (head) { var onS = function () { head.classList.toggle('scrolled', window.scrollY > 8); }; onS(); window.addEventListener('scroll', onS, { passive: true }); }

    var runCount = function (el) {
      var end = parseFloat(el.getAttribute('data-count')) || 0, dec = parseInt(el.getAttribute('data-dec') || '0', 10);
      if (reduce || end === 0) { el.textContent = fr(end, dec); return; }
      var t0 = null, dur = 1400;
      var step = function (ts) {
        if (!t0) { t0 = ts; }
        var p = Math.min((ts - t0) / dur, 1), e = 1 - Math.pow(1 - p, 3);
        el.textContent = fr(end * e, dec);
        if (p < 1) { requestAnimationFrame(step); }
      };
      requestAnimationFrame(step);
    };

    var targets = document.querySelectorAll('.reveal, [data-count]');
    if ('IntersectionObserver' in window && !reduce) {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) {
          if (!e.isIntersecting) { return; }
          e.target.classList.add('in');
          if (e.target.hasAttribute('data-count')) { runCount(e.target); }
          io.unobserve(e.target);
        });
      }, { threshold: 0.15 });
      targets.forEach(function (el) { io.observe(el); });
    } else {
      targets.forEach(function (el) { el.classList.add('in'); if (el.hasAttribute('data-count')) { runCount(el); } });
    }

    var tip = document.createElement('div');
    tip.className = 'chart-tip'; tip.setAttribute('role', 'tooltip');
    document.body.appendChild(tip);
    document.querySelectorAll('[data-tip]').forEach(function (el) {
      el.addEventListener('mouseenter', function () { tip.textContent = el.getAttribute('data-tip'); tip.classList.add('on'); });
      el.addEventListener('mousemove', function (ev) { tip.style.left = ev.clientX + 'px'; tip.style.top = ev.clientY + 'px'; });
      el.addEventListener('mouseleave', function () { tip.classList.remove('on'); });
    });

    var tilt = document.querySelector('[data-tilt]');
    if (tilt && !reduce && window.matchMedia('(pointer:fine)').matches) {
      var zone = tilt.closest('.hero') || document.body;
      zone.addEventListener('mousemove', function (ev) {
        var r = zone.getBoundingClientRect(), x = (ev.clientX - r.left) / r.width - 0.5, y = (ev.clientY - r.top) / r.height - 0.5;
        tilt.style.transform = 'translate3d(' + (x * 14) + 'px,' + (y * 10) + 'px,0) rotateY(' + (x * 4) + 'deg)';
        document.querySelectorAll('[data-depth]').forEach(function (b) {
          var d = parseFloat(b.getAttribute('data-depth'));
          b.style.translate = (x * 30 * d) + 'px ' + (y * 24 * d) + 'px';
        });
      });
      zone.addEventListener('mouseleave', function () { tilt.style.transform = ''; });
    }

    document.querySelectorAll('form[data-account]').forEach(function (form) {
      var sync = function () {
        var v = (form.querySelector('input[name=account_type]:checked') || {}).value;
        form.classList.toggle('is-expert', v === 'specialiste');
        form.querySelectorAll('.expert-only [data-req]').forEach(function (f) { if (v === 'specialiste') { f.setAttribute('required', ''); } else { f.removeAttribute('required'); } });
        var btn = form.querySelector('[data-submit-label]');
        if (btn) { btn.firstChild.textContent = v === 'specialiste' ? 'Envoyer ma demande d’inscription' : 'Créer un compte'; }
      };
      form.querySelectorAll('input[name=account_type]').forEach(function (r) { r.addEventListener('change', sync); });
      sync();
    });

    document.querySelectorAll('form[data-login]').forEach(function (form) {
      var lbl = form.querySelector('[data-role-label]');
      var sync = function () {
        var c = form.querySelector('input[name=role]:checked');
        if (c && lbl) { lbl.textContent = c.getAttribute('data-label'); }
      };
      form.querySelectorAll('input[name=role]').forEach(function (r) { r.addEventListener('change', sync); });
      sync();
    });
  });
})();

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var clear = function (f) {
      f.classList.remove('invalid');
      var n = f.parentNode.querySelector('.field-error');
      if (n) { n.remove(); }
    };
    var fail = function (f, msg) {
      f.classList.add('invalid');
      var s = document.createElement('span');
      s.className = 'field-error';
      s.textContent = msg;
      f.parentNode.appendChild(s);
      return false;
    };
    var check = function (f) {
      clear(f);
      var v = (f.value || '').trim();
      if (f.hasAttribute('required') && v === '') { return fail(f, 'Ce champ est obligatoire.'); }
      if (v === '') { return true; }
      if (f.getAttribute('minlength') && v.length < parseInt(f.getAttribute('minlength'), 10)) {
        return fail(f, 'Minimum ' + f.getAttribute('minlength') + ' caractères.');
      }
      if (f.getAttribute('maxlength') && v.length > parseInt(f.getAttribute('maxlength'), 10)) {
        return fail(f, 'Maximum ' + f.getAttribute('maxlength') + ' caractères.');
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
    fields.forEach(function (f) { f.addEventListener('blur', function () { check(f); }); });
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
