<?php
[$code, $elabel, $etone] = fm_etat($f);
$parcellesJson = json_encode(array_map(fn($p) => ['id' => (int) $p['id'], 'e' => (int) $p['exploitation_id'], 'n' => $p['nom'] . ' (' . num_fr($p['surface_ha'], 1) . ' ha)'], $parcelles), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT);
$left = fm_places_left($f);
$needExpl = (int) $f['exige_exploitation'] === 1;
?>
<div class="fm-reg">
  <div>
    <?php if ($blocked): ?>
      <div class="fm-block"><div class="fm-status-box danger"><svg class="ico"><use href="#i-lock"/></svg><div><b>Inscription impossible</b><br><?= e($blocked) ?></div></div>
        <a class="btn btn-primary" href="<?= e(url('formations')) ?>">Voir les autres formations</a></div>
    <?php else: ?>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
    <?php if ($reactivation): ?><div class="alert alert-info">Vous aviez annulé votre précédente inscription : vous pouvez en déposer une nouvelle.</div><?php endif; ?>

    <form method="POST" id="fm-form" data-validate data-fm-register novalidate action="<?= e(url('formation_register', ['id' => $f['id']])) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

      <div class="fm-block">
        <div class="fm-block-head"><span class="n">1</span><div><h2>Vos coordonnées</h2><p>Reprises de votre compte : rien à ressaisir.</p></div></div>
        <div class="fm-identity">
          <div class="fm-ro"><small>Prénom</small><b><?= e($user->getPrenom() ?: '—') ?></b></div>
          <div class="fm-ro"><small>Nom</small><b><?= e($user->getNom() ?: '—') ?></b></div>
          <div class="fm-ro <?= $emailOk ? '' : 'bad' ?>"><small>Adresse e-mail (confirmation envoyée ici)</small><b><?= e($user->getEmail()) ?></b></div>
          <div class="fm-ro"><small>Gouvernorat</small><b><?= e($user->getGouvernorat() ?: 'Non renseigné') ?></b></div>
          <?php if ($phoneOk): ?>
            <div class="fm-ro"><small>Téléphone mobile (SMS)</small><b><?= e($user->getTelephone()) ?></b></div>
          <?php else: ?>
            <div class="fm-ro bad" style="grid-column:1/-1"><small>Téléphone mobile (SMS)</small>
              <b><?= $user->getTelephone() ? 'Le numéro enregistré (' . e($user->getTelephone()) . ') n\'est pas valide.' : 'Aucun numéro enregistré.' ?></b>
              <label for="telephone" style="margin-top:10px">Votre numéro de mobile *</label>
              <input type="tel" id="telephone" name="telephone" inputmode="tel" autocomplete="tel" required data-phone placeholder="ex. 22 123 456" value="<?= e($old['telephone']) ?>">
              <span class="small muted">Mobile tunisien : 8 chiffres commençant par 2, 4, 5 ou 9. Il sera aussi enregistré dans votre profil.</span></div>
          <?php endif; ?>
        </div>
        <?php if (!$emailOk): ?><p class="small" style="margin:12px 0 0;color:#a3302a">Votre adresse e-mail semble invalide.<?php if (route_exists('profil')): ?> <a href="<?= e(url('profil')) ?>">Corriger mon profil</a><?php endif; ?></p><?php endif; ?>
      </div>

      <div class="fm-block">
        <div class="fm-block-head"><span class="n">2</span><div><h2>Votre exploitation</h2><p><?= $needExpl ? 'Cette formation nécessite de préciser l\'exploitation concernée.' : 'Facultatif : aidez-nous à adapter la formation à vos besoins.' ?></p></div></div>
        <?php if (!$exploitations): ?>
          <p class="muted" style="margin:0">Vous n'avez pas encore d'exploitation enregistrée.<?php if (route_exists('exploitation_create')): ?> <a href="<?= e(url('exploitation_create')) ?>">Ajouter une exploitation</a><?php endif; ?><?= $needExpl ? ' (obligatoire pour cette formation).' : '' ?></p>
        <?php else: ?>
        <div class="grid-2">
          <div><label for="exploitation_id">Exploitation<?= $needExpl ? ' *' : '' ?></label>
            <select id="exploitation_id" name="exploitation_id" <?= $needExpl ? 'required' : '' ?> data-parcelles-src="<?= e($parcellesJson) ?>" data-parcelle-target="#parcelle_id">
              <option value="">— <?= $needExpl ? 'Choisir' : 'Aucune précision' ?> —</option>
              <?php foreach ($exploitations as $x): ?><option value="<?= (int) $x['id'] ?>" <?= $old['exploitation_id'] == $x['id'] ? 'selected' : '' ?>><?= e($x['nom']) ?> · <?= e($x['gouvernorat']) ?></option><?php endforeach; ?></select></div>
          <div><label for="parcelle_id">Parcelle concernée</label>
            <select id="parcelle_id" name="parcelle_id" data-selected="<?= e($old['parcelle_id']) ?>"><option value="">— Aucune précision —</option></select></div>
        </div>
        <?php endif; ?>
      </div>

      <div class="fm-block">
        <div class="fm-block-head"><span class="n">3</span><div><h2>Vos attentes</h2><p>Facultatif : un besoin particulier, une question à poser au formateur.</p></div></div>
        <label for="motivation" class="sr-only">Motivation</label>
        <textarea id="motivation" name="motivation" rows="4" maxlength="600" data-counter="#mot-count" placeholder="Ex. : j'ai un problème de gaspillage d'eau sur mes oliviers…"><?= e($old['motivation']) ?></textarea>
        <div class="fm-count-hint"><span id="mot-count">0</span>/600</div>
      </div>

      <div class="fm-confirm-check"><input type="checkbox" id="confirm_box" name="confirm" value="1" required><label for="confirm_box">Je confirme ma demande d'inscription et l'exactitude de mes coordonnées. Je serai informé(e) de la décision par e-mail et par SMS.</label></div>
      <div class="form-actions"><button type="submit" class="btn btn-gold btn-lg" id="fm-submit">Envoyer ma demande d'inscription</button>
        <a class="btn btn-ghost btn-lg" href="<?= e(url('formation_show', ['id' => $f['id']])) ?>">Retour à la formation</a></div>
    </form>

    <dialog class="fm-dialog" id="fm-dialog" aria-labelledby="fm-dlg-t"><div class="fm-dialog-in">
      <h3 id="fm-dlg-t">Confirmer votre demande ?</h3><p class="muted" style="margin:0">Vérifiez les informations avant l'envoi.</p>
      <dl><div><dt>Formation</dt><dd><?= e($f['titre']) ?></dd></div><div><dt>Date</dt><dd><?= e(fm_range($f['date_debut'], $f['date_fin'])) ?></dd></div>
        <div><dt>Exploitation</dt><dd id="dlg-expl">Non précisée</dd></div><div><dt>Parcelle</dt><dd id="dlg-parc">Non précisée</dd></div></dl>
      <div class="fm-dialog-actions"><button type="button" class="btn btn-ghost" id="dlg-cancel">Modifier</button><button type="button" class="btn btn-primary" id="dlg-ok">Oui, envoyer ma demande</button></div></div></dialog>
    <?php endif; ?>
  </div>

  <aside class="fm-recap" aria-label="Récapitulatif">
    <div class="fm-cover"><?= fm_cover($f) ?></div>
    <div class="fm-recap-body">
      <h3><?= e($f['titre']) ?></h3>
      <ul>
        <li><svg class="ico"><use href="#i-calendar"/></svg><?= e(fm_range($f['date_debut'], $f['date_fin'])) ?></li>
        <li><svg class="ico"><use href="#i-clock"/></svg><?= e(fm_duree($f)) ?></li>
        <li><svg class="ico"><use href="#i-pin"/></svg><?= e($f['lieu']) ?></li>
        <li><svg class="ico"><use href="#i-users"/></svg><?= $left ?> place<?= $left > 1 ? 's' : '' ?> restante<?= $left > 1 ? 's' : '' ?></li>
      </ul>
      <div class="fm-recap-foot">Votre demande sera étudiée par l'équipe AgriSmart AI. Annulation possible jusqu'au <?= e(fm_cancel_deadline($f)) ?>.</div>
    </div>
  </aside>
</div>
