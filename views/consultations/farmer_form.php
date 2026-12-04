<div class="dash">
  <div class="card c-8">
    <?php if ($errors): ?><div class="alert alert-error"><svg class="ico sm"><use href="#i-alert"/></svg><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
    <form method="POST" action="<?= e(url('consultation_create')) ?>" data-validate novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <div class="grid-2">
        <div><label for="specialiste_id">Expert</label>
          <select id="specialiste_id" name="specialiste_id"><option value="">Tous les experts disponibles</option>
            <?php foreach ($experts as $id => $x): ?><option value="<?= (int) $id ?>" <?= $old['specialiste_id'] === (string) $id ? 'selected' : '' ?>><?= e(trim($x['prenom'] . ' ' . $x['nom']) ?: $x['username']) ?> · <?= e($x['specialite']) ?></option><?php endforeach; ?>
          </select><div class="hint">Laissez « Tous » pour que le premier expert disponible vous réponde.</div></div>
        <div><label for="exploitation_id">Exploitation concernée</label>
          <select id="exploitation_id" name="exploitation_id"><option value="">-- Aucune en particulier --</option>
            <?php foreach ($exploitations as $id => $x): ?><option value="<?= (int) $id ?>" <?= $old['exploitation_id'] === (string) $id ? 'selected' : '' ?>><?= e($x['nom']) ?> (<?= e($x['gouvernorat']) ?>)</option><?php endforeach; ?>
          </select></div>
        <div><label for="categorie">Thème *</label>
          <select id="categorie" name="categorie" required><?php foreach (consultation_categories() as $k => $l): ?><option value="<?= e($k) ?>" <?= $old['categorie'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div><label>Priorité</label>
          <div class="chip-row" style="margin-top:4px">
            <label class="check chip" style="margin:0"><input type="radio" name="priorite" value="normale" <?= $old['priorite'] !== 'urgente' ? 'checked' : '' ?>> Normale</label>
            <label class="check chip" style="margin:0"><input type="radio" name="priorite" value="urgente" <?= $old['priorite'] === 'urgente' ? 'checked' : '' ?>> Urgente</label>
          </div></div>
      </div>
      <label for="sujet">Sujet *</label>
      <input type="text" id="sujet" name="sujet" required minlength="5" maxlength="150" placeholder="Ex. : Feuilles d'olivier qui jaunissent" value="<?= e($old['sujet']) ?>">
      <label for="message">Votre question *</label>
      <textarea id="message" name="message" required minlength="10" maxlength="3000" rows="7" placeholder="Décrivez la situation : culture, symptômes, depuis quand, irrigation pratiquée…"><?= e($old['message']) ?></textarea>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Envoyer la demande <svg class="ico ico-go"><use href="#i-send"/></svg></button><a class="btn btn-ghost" href="<?= e(url('consultations')) ?>">Annuler</a></div>
    </form>
  </div>
  <aside class="c-4 stack">
    <div class="promo"><h3>Comment ça marche ?</h3><p>Un expert prend votre demande en charge, consulte les informations de l'exploitation et vous répond par écrit.</p><?= illustration('auth-plant.jpg', '', 664, 882) ?></div>
    <div class="card"><div class="card-head"><h2>Conseils pour une bonne réponse</h2></div>
      <ul class="feed">
        <li><span class="f-ico"><svg class="ico"><use href="#i-farm"/></svg></span><div class="f-main"><b>Indiquez l'exploitation</b><span>L'expert verra sa superficie et sa localisation.</span></div></li>
        <li><span class="f-ico"><svg class="ico"><use href="#i-leaf"/></svg></span><div class="f-main"><b>Soyez précis</b><span>Culture, stade, symptômes, date d'apparition.</span></div></li>
        <li><span class="f-ico"><svg class="ico"><use href="#i-shield"/></svg></span><div class="f-main"><b>Vos coordonnées restent privées</b><span>Ni e-mail ni téléphone ne sont transmis.</span></div></li>
      </ul></div>
  </aside>
</div>
