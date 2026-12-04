document.addEventListener('DOMContentLoaded', function () {

  function effacer(zone) {
    zone.classList.remove('invalid');
    var ancien = zone.parentNode.querySelector('.field-error.js-sante');
    if (ancien) { ancien.remove(); }
  }
  function erreur(zone, message) {
    zone.classList.add('invalid');
    var s = document.createElement('span');
    s.className = 'field-error js-sante';
    s.textContent = message;
    zone.parentNode.appendChild(s);
    return false;
  }
  function aujourdhui() {
    var d = new Date(), m = String(d.getMonth() + 1), j = String(d.getDate());
    return d.getFullYear() + '-' + (m.length < 2 ? '0' + m : m) + '-' + (j.length < 2 ? '0' + j : j);
  }
  function frDate(iso) { var p = iso.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }

  document.querySelectorAll('textarea[data-counter]').forEach(function (t) {
    var c = document.querySelector('[data-counter-for="' + t.id + '"]');
    if (!c) { return; }
    var maj = function () {
      var n = t.value.trim().length, max = parseInt(t.getAttribute('maxlength') || '0', 10), min = parseInt(t.getAttribute('minlength') || '0', 10);
      c.textContent = n + (max ? ' / ' + max : '');
      c.classList.toggle('over', (max && n > max) || (min && n > 0 && n < min));
    };
    t.addEventListener('input', maj); maj();
  });

  document.querySelectorAll('form[data-observation]').forEach(function (form) {
    var culture = form.querySelector('[name=parcelle_culture_id]');
    var date = form.querySelector('[name=date_observation]');
    var groupe = form.querySelector('[data-symptomes]');
    var photo = form.querySelector('[name=photo]');

    var majMin = function () {
      var opt = culture.options[culture.selectedIndex];
      var semis = opt ? opt.getAttribute('data-semis') : null;
      if (semis) { date.setAttribute('min', semis); } else { date.removeAttribute('min'); }
    };
    culture.addEventListener('change', majMin); majMin();

    var verifierDate = function () {
      effacer(date);
      var v = date.value;
      if (!v) { return true; }
      if (v > aujourdhui()) { return erreur(date, 'La date ne peut pas être dans le futur.'); }
      var min = date.getAttribute('min');
      if (min && v < min) { return erreur(date, 'La date ne peut pas précéder le semis (' + frDate(min) + ').'); }
      return true;
    };

    var verifierSymptomes = function () {
      effacer(groupe.querySelector('.sym-grid'));
      groupe.classList.remove('invalid');
      if (!groupe.querySelector('input[type=checkbox]:checked')) {
        groupe.classList.add('invalid');
        return erreur(groupe.querySelector('.sym-grid'), 'Cochez au moins un symptôme.');
      }
      return true;
    };

    var verifierPhoto = function () {
      effacer(photo);
      if (!photo.files || !photo.files.length) { return true; }
      var f = photo.files[0], max = parseInt(photo.getAttribute('data-max'), 10);
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) { return erreur(photo, 'Format refusé : JPG, PNG ou WEBP uniquement.'); }
      if (f.size > max) { return erreur(photo, 'La photo dépasse 2 Mo (' + (f.size / 1048576).toFixed(1) + ' Mo).'); }
      return true;
    };

    date.addEventListener('change', verifierDate);
    photo.addEventListener('change', verifierPhoto);
    groupe.querySelectorAll('input[type=checkbox]').forEach(function (cb) { cb.addEventListener('change', verifierSymptomes); });

    form.addEventListener('submit', function (ev) {
      var ok = verifierDate();
      ok = verifierSymptomes() && ok;
      ok = verifierPhoto() && ok;
      if (!ok) {
        ev.preventDefault();
        var premier = form.querySelector('.invalid');
        if (premier && premier.scrollIntoView) { premier.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
      }
    });
  });

  document.querySelectorAll('form[data-retour]').forEach(function (form) {
    var eff = form.querySelector('[name=efficacite]');
    var com = form.querySelector('[name=commentaire_retour]');
    var radios = form.querySelectorAll('input[name=applique]');
    radios.forEach(function (r) {
      r.addEventListener('change', function () { form.setAttribute('data-applique', r.value); });
    });
    form.addEventListener('submit', function (ev) {
      var ok = true, choix = form.querySelector('input[name=applique]:checked');
      var row = form.querySelector('.radio-row');
      effacer(row); effacer(eff); effacer(com);
      if (!choix) { ok = erreur(row, 'Indiquez si vous avez appliqué le conseil.'); }
      else if (choix.value === '1') {
        if (!eff.value) { ok = erreur(eff, 'Choisissez le résultat obtenu.'); }
        else if (eff.value === 'inefficace' && com.value.trim().length < 5) { ok = erreur(com, 'Expliquez en quelques mots ce qui n\'a pas fonctionné.'); }
      }
      if (com.value.trim().length > 500) { ok = erreur(com, '500 caractères maximum.'); }
      if (!ok) { ev.preventDefault(); }
    });
  });
});
