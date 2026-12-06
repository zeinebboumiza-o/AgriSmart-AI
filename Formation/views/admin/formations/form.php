<?php
$isEdit = $f !== null;
$val = fn($k) => e($old[$k] ?? '');
$sel = fn($arr, $v) => in_array($v, (array) $arr, true) ? 'checked' : '';
?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
<?php if ($isEdit && (int) $f['reserved'] > 0): ?><div class="alert alert-info">Cette formation compte déjà <b><?= (int) $f['reserved'] ?></b> inscription(s) active(s). Un changement de date ou de lieu préviendra les inscrits dans l'application ; la capacité ne peut pas passer sous ce nombre.</div><?php endif; ?>

<form class="fm-af" method="POST" enctype="multipart/form-data" data-validate novalidate action="<?= e($isEdit ? url('admin_formation_edit', ['id' => $f['id']]) : url('admin_formation_create')) ?>">
  <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

  <div class="fm-block"><div class="fm-block-head"><span class="n">1</span><div><h2>Présentation</h2><p>Ce que l'agriculteur voit en premier sur la carte du catalogue.</p></div></div>
    <label for="titre">Titre de la formation *</label><input type="text" id="titre" name="titre" required minlength="5" maxlength="150" value="<?= $val('titre') ?>" placeholder="Ex. : Irrigation intelligente : produire plus avec moins d'eau">
    <label for="description_courte">Description courte * <span class="muted small">(affichée sur la carte)</span></label><input type="text" id="description_courte" name="description_courte" required minlength="10" maxlength="255" value="<?= $val('description_courte') ?>">
    <div class="grid-2">
      <div><label for="categorie">Catégorie agricole *</label><select id="categorie" name="categorie" required><option value="">— Choisir —</option>
        <?php foreach (fm_categories() as $k => $c): ?><option value="<?= e($k) ?>" <?= ($old['categorie'] ?? '') === $k ? 'selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?></select></div>
      <div><label for="niveau">Niveau *</label><select id="niveau" name="niveau" required><?php foreach (fm_levels() as $k => $l): ?><option value="<?= e($k) ?>" <?= ($old['niveau'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <label for="description_detaillee">Description détaillée</label><textarea id="description_detaillee" name="description_detaillee" rows="5" maxlength="8000"><?= $val('description_detaillee') ?></textarea>
    <label for="public_cible">Public cible</label><input type="text" id="public_cible" name="public_cible" maxlength="255" value="<?= $val('public_cible') ?>" placeholder="Ex. : Oléiculteurs, maraîchers, jeunes exploitants…">
  </div>

  <div class="fm-block"><div class="fm-block-head"><span class="n">2</span><div><h2>Contenu pédagogique</h2><p>Une ligne = un objectif / une étape. Requis pour publier.</p></div></div>
    <div class="grid-2">
      <div><label for="objectifs">Objectifs pédagogiques</label><textarea id="objectifs" name="objectifs" rows="6" maxlength="3000" placeholder="Calculer le besoin en eau d'une culture&#10;Régler un goutte-à-goutte"><?= $val('objectifs') ?></textarea></div>
      <div><label for="programme">Programme détaillé</label><textarea id="programme" name="programme" rows="6" maxlength="4000" placeholder="Matin : bilan hydrique&#10;Après-midi : atelier terrain"><?= $val('programme') ?></textarea></div>
    </div>
    <label for="formateur">Formateur / intervenant</label><input type="text" id="formateur" name="formateur" maxlength="120" value="<?= $val('formateur') ?>">
    <label for="conditions">Conditions particulières</label><textarea id="conditions" name="conditions" rows="3" maxlength="2000" placeholder="Matériel à apporter, repas, accès…"><?= $val('conditions') ?></textarea>
  </div>

  <div class="fm-block"><div class="fm-block-head"><span class="n">3</span><div><h2>Date, lieu et capacité</h2></div></div>
    <div class="grid-2">
      <div><label for="date_debut">Début *</label><input type="datetime-local" id="date_debut" name="date_debut" required value="<?= $val('date_debut') ?>"></div>
      <div><label for="date_fin">Fin *</label><input type="datetime-local" id="date_fin" name="date_fin" required value="<?= $val('date_fin') ?>"></div>
      <div><label for="duree_heures">Durée totale (heures) *</label><input type="number" id="duree_heures" name="duree_heures" required min="1" max="500" value="<?= $val('duree_heures') ?>"></div>
      <div><label for="capacite_max">Nombre maximal de participants *</label><input type="number" id="capacite_max" name="capacite_max" required min="<?= $isEdit ? max(1, (int) $f['reserved']) : 1 ?>" max="2000" value="<?= $val('capacite_max') ?>"></div>
      <div><label for="lieu">Lieu *</label><input type="text" id="lieu" name="lieu" required minlength="2" maxlength="160" value="<?= $val('lieu') ?>"></div>
      <div><label for="gouvernorat">Gouvernorat du lieu</label><select id="gouvernorat" name="gouvernorat"><option value="">—</option>
        <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= ($old['gouvernorat'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
    </div>
  </div>

  <div class="fm-block"><div class="fm-block-head"><span class="n">4</span><div><h2>Ciblage (recommandations)</h2><p>Permet de proposer cette formation aux agriculteurs dont les parcelles correspondent.</p></div></div>
    <label>Cultures concernées</label>
    <div class="fm-pills"><?php foreach ($cultures as $c): ?><label><input type="checkbox" name="cultures[]" value="<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $old['cultures'], true) ? 'checked' : '' ?>><?= e($c['nom']) ?></label><?php endforeach; ?></div>
    <label>Types de sol visés</label>
    <div class="fm-pills"><?php foreach (['sableux' => 'Sableux', 'limoneux' => 'Limoneux', 'argileux' => 'Argileux', 'calcaire' => 'Calcaire'] as $k => $l): ?><label><input type="checkbox" name="sols_cibles[]" value="<?= $k ?>" <?= $sel($old['sols_cibles'], $k) ?>><?= $l ?></label><?php endforeach; ?></div>
    <label>Méthodes d'irrigation visées</label>
    <div class="fm-pills"><?php foreach (['goutte_a_goutte' => 'Goutte-à-goutte', 'aspersion' => 'Aspersion', 'gravitaire' => 'Gravitaire', 'aucune' => 'Pluvial'] as $k => $l): ?><label><input type="checkbox" name="irrigations_cibles[]" value="<?= $k ?>" <?= $sel($old['irrigations_cibles'], $k) ?>><?= $l ?></label><?php endforeach; ?></div>
  </div>

  <div class="fm-block"><div class="fm-block-head"><span class="n">5</span><div><h2>Inscriptions et publication</h2></div></div>
    <div class="grid-2">
      <div><label for="statut_publication">Statut de publication</label><select id="statut_publication" name="statut_publication">
        <option value="brouillon" <?= ($old['statut_publication'] ?? '') === 'brouillon' ? 'selected' : '' ?>>Brouillon (non visible)</option>
        <option value="publiee" <?= ($old['statut_publication'] ?? '') === 'publiee' ? 'selected' : '' ?>>Publiée (visible des agriculteurs)</option></select></div>
      <div><label for="ouverture_inscriptions_le">Ouverture des inscriptions <span class="muted small">(vide = immédiate)</span></label><input type="datetime-local" id="ouverture_inscriptions_le" name="ouverture_inscriptions_le" value="<?= $val('ouverture_inscriptions_le') ?>"></div>
      <div><label for="annulation_limite_jours">Annulation possible jusqu'à (jours avant le début)</label><input type="number" id="annulation_limite_jours" name="annulation_limite_jours" min="0" max="60" required value="<?= $val('annulation_limite_jours') ?>"></div>
      <div style="display:grid;gap:12px;align-content:end;padding-bottom:6px">
        <label class="fm-switch"><input type="checkbox" name="inscriptions_ouvertes" value="1" <?= ($old['inscriptions_ouvertes'] ?? '1') === '1' ? 'checked' : '' ?>>Inscriptions ouvertes</label>
        <label class="fm-switch"><input type="checkbox" name="exige_exploitation" value="1" <?= ($old['exige_exploitation'] ?? '0') === '1' ? 'checked' : '' ?>>Exploitation obligatoire dans le formulaire</label></div>
    </div>
  </div>

  <div class="fm-block"><div class="fm-block-head"><span class="n">6</span><div><h2>Image de couverture</h2><p>JPG, PNG ou WebP, 3 Mo max. Sans image, une illustration propre au domaine est utilisée.</p></div></div>
    <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">
      <div class="fm-cover-prev"><?= fm_cover(['id' => $f['id'] ?? 0, 'image' => $old['image'] ?? '', 'categorie' => $old['categorie'] ?: 'durable']) ?></div>
      <div><input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <?php if (!empty($old['image'])): ?><label class="fm-switch" style="margin-top:10px"><input type="checkbox" name="remove_image" value="1">Retirer l'image actuelle</label><?php endif; ?></div>
    </div>
  </div>

  <div class="fm-sticky-actions"><a class="btn btn-ghost" href="<?= e(url('admin_formations_gestion')) ?>">Annuler</a>
    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer la formation' ?></button></div>
</form>
