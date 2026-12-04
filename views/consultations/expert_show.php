<?php
$nm = trim(($c['prenom'] ?? '') . ' ' . ($c['nom'] ?? '')) ?: $c['username'];
$draft = (($_SESSION['reply_draft']['id'] ?? 0) === (int) $c['id']) ? $_SESSION['reply_draft'] : ['reponse' => (string) ($c['reponse'] ?? ''), 'recommandations' => (string) ($c['recommandations'] ?? '')];
unset($_SESSION['reply_draft']);
?>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('expert_requests')) ?>"><svg class="ico"><use href="#i-arrow-left"/></svg>Demandes</a>
  <?php if ($c['statut'] === 'en_attente'): ?>
  <form method="POST" action="<?= e(url('expert_take')) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
    <button class="btn btn-gold btn-sm" type="submit"><svg class="ico"><use href="#i-inbox"/></svg>Prendre en charge</button></form>
  <?php endif; ?></div>
<div class="dash">
  <section class="c-8 stack">
    <div class="card">
      <div class="card-head"><div><h2><?= e($c['sujet']) ?></h2><p><?= e(consultation_categories()[$c['categorie']] ?? '') ?> · reçue <?= e(time_ago($c['created_at'])) ?></p></div>
        <div class="chip-row"><?php if ($c['priorite'] === 'urgente'): ?><span class="badge badge-danger">Urgent</span><?php endif; ?><span class="badge badge-<?= e(consultation_statut_badge($c['statut'])) ?>"><?= e(consultation_statut_label($c['statut'])) ?></span></div></div>
      <div class="thread">
        <div class="msg"><span class="av"><?= e(initial($nm)) ?></span><div class="bubble-msg"><div class="m-head"><b><?= e($nm) ?></b><span><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></span></div><?= e($c['message']) ?></div></div>
        <?php if ($c['reponse']): ?>
        <div class="msg from-expert"><span class="av r-specialiste"><?= e(initial($c['sp_prenom'] ?: ($c['sp_username'] ?? 'E'))) ?></span><div class="bubble-msg"><div class="m-head"><b>Votre réponse</b><span><?= e($c['repondue_le'] ? date('d/m/Y H:i', strtotime($c['repondue_le'])) : '') ?></span></div><?= e($c['reponse']) ?>
          <?php if ($c['recommandations']): ?><div class="reco"><b><svg class="ico sm"><use href="#i-sparkle"/></svg>Recommandations</b><?= e($c['recommandations']) ?></div><?php endif; ?></div></div>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($canAct): ?>
    <div class="card">
      <div class="card-head"><div><h2><?= $c['reponse'] ? 'Compléter ma réponse' : 'Répondre à l\'agriculteur' ?></h2><p>L'agriculteur sera notifié dès l'envoi.</p></div></div>
      <form method="POST" action="<?= e(url('expert_reply')) ?>" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <label for="reponse">Réponse / diagnostic *</label>
        <textarea id="reponse" name="reponse" required minlength="10" maxlength="5000" rows="6" placeholder="Votre analyse de la situation…"><?= e($draft['reponse']) ?></textarea>
        <label for="recommandations">Recommandations et conseils pratiques</label>
        <textarea id="recommandations" name="recommandations" maxlength="3000" rows="4" placeholder="Actions à mener, calendrier, précautions…"><?= e($draft['recommandations']) ?></textarea>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Envoyer la réponse <svg class="ico ico-go"><use href="#i-send"/></svg></button></div>
      </form>
    </div>
    <?php endif; ?>
  </section>
  <aside class="c-4 stack">
    <div class="card">
      <div class="card-head"><h2>Agriculteur</h2><span class="badge badge-agriculteur">Agriculteur</span></div>
      <div class="cell-user" style="margin-bottom:14px"><span class="av lg"><?= e(initial($nm)) ?></span><div><b style="font-size:16px"><?= e($nm) ?></b><small><svg class="ico xs" style="vertical-align:-2px"><use href="#i-pin"/></svg> <?= e($c['gouvernorat'] ?: 'Gouvernorat non renseigné') ?></small></div></div>
      <dl class="meta-list"><div><dt>Exploitations</dt><dd><?= count($farms) ?></dd></div><div><dt>Surface totale</dt><dd><?= e(num_fr(array_sum(array_map('floatval', array_column($farms, 'superficie_ha'))), 2)) ?> ha</dd></div><div><dt>Échanges précédents avec vous</dt><dd><?= (int) $previous ?></dd></div></dl>
      <p class="muted small" style="margin:14px 0 0"><svg class="ico xs" style="vertical-align:-2px"><use href="#i-shield"/></svg> Coordonnées personnelles non communiquées.</p>
      <?php if (route_exists('agri_farmer')): ?><a class="btn btn-ghost btn-sm btn-block" href="<?= e(url('agri_farmer', ['id' => $c['agriculteur_id']])) ?>">Fiche complète</a><?php endif; ?>
    </div>
    <div class="card">
      <div class="card-head"><h2>Exploitations</h2></div>
      <?php if (!$farms): ?><div class="empty-state">Aucune exploitation enregistrée.</div><?php endif; ?>
      <?php foreach ($farms as $f): ?>
        <div class="farm" style="<?= (int) $f['id'] === (int) $c['exploitation_id'] ? 'border-color:var(--leaf);box-shadow:0 0 0 3px rgba(124,179,66,.15)' : '' ?>;margin-bottom:10px">
          <div class="fa-top"><span class="fa-ico"><svg class="ico"><use href="#i-farm"/></svg></span><?php if ((int) $f['id'] === (int) $c['exploitation_id']): ?><span class="badge badge-gold">Concernée</span><?php endif; ?></div>
          <h3><?= e($f['nom']) ?></h3><span class="fa-loc"><svg class="ico"><use href="#i-pin"/></svg><?= e($f['gouvernorat']) ?><?= $f['localite'] ? ' · ' . e($f['localite']) : '' ?></span>
          <?php if ($f['description']): ?><p class="small muted" style="margin:8px 0 0"><?= e($f['description']) ?></p><?php endif; ?>
          <div class="fa-stats"><div><b><?= e(num_fr($f['superficie_ha'], 2)) ?></b><span>hectares</span></div><div><b><?= (int) $f['nb_parcelles'] ?></b><span>parcelles</span></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </aside>
</div>
