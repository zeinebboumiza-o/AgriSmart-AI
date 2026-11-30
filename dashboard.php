<?php /** Attend : $stats (exploitations, parcelles, surface), $currentUser */ ?>
<div class="hello">
  <h2>Bonjour <?= e($currentUser->getPrenom() ?: $currentUser->getUsername()) ?> 👋</h2>
  <p class="muted">Voici l'état de votre exploitation, calculé à partir de vos données enregistrées.</p>
</div>
<div class="stats-grid">
  <div class="stat"><span class="stat-ico green"><svg class="ico"><use href="#i-field"/></svg></span><div class="label">Exploitations</div><div class="value"><?= (int) $stats['exploitations'] ?></div></div>
  <div class="stat"><span class="stat-ico gold"><svg class="ico"><use href="#i-leaf"/></svg></span><div class="label">Parcelles</div><div class="value"><?= (int) $stats['parcelles'] ?></div></div>
  <div class="stat"><span class="stat-ico blue"><svg class="ico"><use href="#i-drop"/></svg></span><div class="label">Surface totale (ha)</div><div class="value"><?= e(number_format((float) $stats['surface'], 2, ',', ' ')) ?></div></div>
</div>
<?php if ($stats['exploitations'] === 0): ?>
<div class="card empty">
  <h3>Commencez par enregistrer votre exploitation</h3>
  <p class="muted">Étape 1 du parcours : <b>Enregistrer</b>. Ensuite : suivre, irriguer, photographier, recevoir, simuler, comprendre.</p>
</div>
<?php endif; ?>
<div class="two-col">
  <div class="card">
    <div class="toolbar"><h2>Mes exploitations</h2><a class="btn btn-primary btn-sm" href="<?= e(url('exploitation_create')) ?>">+ Ajouter</a></div>
    <?php if (!$exploitations): ?><p class="muted">Aucune exploitation pour l'instant.</p><?php else: ?>
    <table><tbody><?php foreach ($exploitations as $x): ?>
      <tr><td><a href="<?= e(url('exploitation_show', ['id' => $x['id']])) ?>"><b><?= e($x['nom']) ?></b></a><br><span class="muted small"><?= e($x['gouvernorat']) ?></span></td>
        <td class="right"><?= e(number_format((float) $x['superficie_ha'], 2, ',', ' ')) ?> ha</td></tr>
    <?php endforeach; ?></tbody></table>
    <p><a href="<?= e(url('exploitations')) ?>">Voir toutes mes exploitations ›</a></p><?php endif; ?>
  </div>
  <div class="card">
    <h2>Dernières notifications</h2>
    <?php if (!$notifs): ?><p class="muted">Aucune notification.</p><?php else: ?>
    <ul class="notif-list compact"><?php foreach ($notifs as $n): ?>
      <li class="<?= (int) $n['lu'] === 0 ? 'unread' : '' ?>"><div class="notif-main"><b><?= e($n['titre']) ?></b><br><small class="muted"><?= e($n['created_at']) ?></small></div></li>
    <?php endforeach; ?></ul>
    <p><a href="<?= e(url('notifications')) ?>">Toutes les notifications ›</a></p><?php endif; ?>
    <p style="margin-top:14px"><a class="btn btn-outline btn-sm" href="<?= e(url('specialists')) ?>">Trouver un spécialiste</a></p>
  </div>
</div>
