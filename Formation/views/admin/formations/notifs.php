<?php $f = $filters; $action = 'admin_formations_notifs'; $tones = ['envoye' => 'ok', 'en_attente' => 'warn', 'echoue' => 'danger']; $labels = ['envoye' => 'Envoyé', 'en_attente' => 'En attente', 'echoue' => 'Échoué']; ?>
<div class="fm-config">
  <?php foreach (['email' => ['E-mail (SMTP / PHPMailer)', 'mail'], 'sms' => ['SMS (API REST)', 'phone']] as $k => [$lbl, $ic]): ?>
    <div class="<?= $channels[$k] ? 'on' : 'off' ?>"><svg class="ico"><use href="#i-<?= $ic ?>"/></svg>
      <div><b><?= e($lbl) ?> : <?= $channels[$k] ? 'configuré' : 'non configuré' ?></b><br><span class="small"><?= $channels[$k] ? 'Les messages sont envoyés réellement.' : 'Aucun message n\'est envoyé : les tentatives sont enregistrées en échec, renvoyables une fois le canal configuré (voir docs/MODULE_FORMATIONS.md).' ?></span></div></div>
  <?php endforeach; ?>
</div>

<div class="toolbar">
  <div class="fm-statline" style="margin:0">
    <a class="<?= $f['statut'] === '' ? 'on' : '' ?>" href="<?= e(list_url($action, $query, ['statut' => null, 'page' => null])) ?>">Toutes <b><?= (int) array_sum($sum) ?></b></a>
    <?php foreach ($labels as $k => $l): ?><a class="<?= $f['statut'] === $k ? 'on' : '' ?>" href="<?= e(list_url($action, $query, ['statut' => $k, 'page' => null])) ?>"><?= $l ?> <b><?= (int) ($sum[$k] ?? 0) ?></b></a><?php endforeach; ?>
  </div>
  <?php if (!empty($sum['echoue'])): ?>
    <form method="POST" action="<?= e(url('admin_formation_notif_retry_all')) ?>" data-confirm="Relancer l'envoi de toutes les notifications en échec ?"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <button class="btn btn-primary btn-sm" type="submit"><svg class="ico sm"><use href="#i-refresh"/></svg>Relancer tous les échecs</button></form><?php endif; ?>
</div>

<form class="card fm-filter-bar" method="GET" action="<?= e(url($action)) ?>" data-autofilter>
  <input type="hidden" name="action" value="<?= e($action) ?>">
  <div><label for="q">Recherche</label><input type="search" id="q" name="q" maxlength="100" placeholder="Destinataire, e-mail, téléphone, formation…" value="<?= e($f['q']) ?>"></div>
  <div><label for="canal">Type</label><select id="canal" name="canal"><option value="">Tous</option><option value="email" <?= $f['canal'] === 'email' ? 'selected' : '' ?>>E-mail</option><option value="sms" <?= $f['canal'] === 'sms' ? 'selected' : '' ?>>SMS</option></select></div>
  <div><label for="evenement">Événement</label><select id="evenement" name="evenement"><option value="">Tous</option><?php foreach (fm_events() as $k => $l): ?><option value="<?= $k ?>" <?= $f['evenement'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option><?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="fm-f-actions"><span></span><span><a class="btn btn-ghost btn-sm" href="<?= e(url($action)) ?>">Réinitialiser</a> <button class="btn btn-primary btn-sm" type="submit">Filtrer</button></span></div>
</form>

<div class="card"><div class="table-wrap"><table class="users-table">
  <thead><tr><th>Destinataire</th><th>Type</th><th>Événement / modèle</th><th>Contenu</th><th>Dernière tentative</th><th>Statut</th><th class="right">Action</th></tr></thead>
  <tbody>
  <?php if (!$items): ?><tr><td colspan="7" class="empty-row">Aucune notification enregistrée.</td></tr><?php endif; ?>
  <?php foreach ($items as $n): ?>
    <tr>
      <td><a href="<?= e(url('admin_inscription', ['id' => $n['insc_id']])) ?>"><b><?= e(full_name($n['prenom'], $n['nom'], $n['username'])) ?></b></a><br><small class="muted"><?= e($n['canal'] === 'sms' ? ($n['telephone'] ?: 'numéro absent') : $n['email']) ?></small></td>
      <td><span class="badge badge-<?= $n['canal'] === 'sms' ? 'info' : 'agriculteur' ?> plain"><svg class="ico xs"><use href="#i-<?= $n['canal'] === 'sms' ? 'phone' : 'mail' ?>"/></svg><?= $n['canal'] === 'sms' ? 'SMS' : 'E-mail' ?></span></td>
      <td><?= e(fm_events()[$n['evenement']]) ?><br><small class="muted"><?= e($n['modele']) ?> · <?= e($n['titre']) ?></small></td>
      <td><?php if ($n['contenu']): ?><details class="fm-more"><summary><?= e($n['sujet'] ?: 'Voir le message') ?></summary><pre><?= e($n['contenu']) ?></pre></details><?php else: ?><span class="muted small">—</span><?php endif; ?></td>
      <td><?= $n['derniere_tentative_le'] ? e(fm_date($n['derniere_tentative_le']) . ' ' . date('H:i', strtotime($n['derniere_tentative_le']))) : '—' ?><br><small class="muted"><?= (int) $n['tentatives'] ?>/<?= (int) $maxAttempts ?> tentative(s)</small></td>
      <td><span class="badge badge-<?= $tones[$n['statut']] ?>"><?= $labels[$n['statut']] ?></span><?php if ($n['erreur']): ?><br><small style="color:#a3302a;display:block;max-width:260px"><?= e($n['erreur']) ?></small><?php endif; ?><?php if ($n['fournisseur_id']): ?><br><small class="muted">réf. <?= e($n['fournisseur_id']) ?></small><?php endif; ?></td>
      <td class="right"><?php if ($n['statut'] !== 'envoye' && (int) $n['tentatives'] < (int) $maxAttempts): ?>
        <form method="POST" action="<?= e(url('admin_formation_notif_retry')) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><input type="hidden" name="back_statut" value="<?= e($f['statut']) ?>">
          <button class="btn btn-soft btn-xs" type="submit"><svg class="ico xs"><use href="#i-refresh"/></svg>Réessayer</button></form>
      <?php elseif ($n['statut'] !== 'envoye'): ?><span class="small muted">Limite atteinte</span><?php endif; ?></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span><?php include __DIR__ . '/../../partials/pagination.php'; ?></div></div>
