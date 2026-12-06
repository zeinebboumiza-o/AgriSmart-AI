<?php $periodAction = 'admin_formations_stats'; ?>
<div class="toolbar"><p class="muted">Rapports détaillés par formation et par période, exportables au format CSV (ouvrable dans Excel).</p>
  <div class="fm-actions">
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin_formations_export', ['type' => 'formations'] + $exportQuery)) ?>"><svg class="ico sm"><use href="#i-download"/></svg>Rapport par formation</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin_formations_export', ['type' => 'periode'] + $exportQuery)) ?>"><svg class="ico sm"><use href="#i-download"/></svg>Rapport par période</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin_formations_export', ['type' => 'participants'])) ?>"><svg class="ico sm"><use href="#i-download"/></svg>Tous les participants confirmés</a>
  </div></div>
<?php require __DIR__ . '/_period.php'; ?>
<p class="fm-scope">Période : <b><?= e($per['label']) ?></b> · <?= (int) $k['inscriptions'] ?> inscription(s) déposée(s) · <?= (int) $k['participants'] ?> participant(s) confirmé(s). <a href="<?= e(url('admin_formations', array_filter(['periode' => $per['code'], 'du' => $per['du'], 'au' => $per['au']]))) ?>">Voir les graphiques</a></p>

<div class="card" style="margin-bottom:22px"><div class="card-head"><div><h2>Performance par formation</h2><p>Formations dont le début tombe dans la période.</p></div></div>
  <div class="table-wrap"><table class="users-table">
    <thead><tr><th>Formation</th><th>Début</th><th>Capacité</th><th>Demandes</th><th>Confirmées</th><th>En attente</th><th>Refusées</th><th>Annulées</th><th>Remplissage</th></tr></thead>
    <tbody>
    <?php if (!$parFormation): ?><tr><td colspan="9" class="empty-row">Aucune formation sur cette période.</td></tr><?php endif; ?>
    <?php foreach ($parFormation as $r): $occ = (int) $r['attente'] + (int) $r['confirmees']; $pct = min(100, (int) round($occ / max(1, $r['capacite_max']) * 100)); ?>
      <tr><td><a href="<?= e(url('admin_inscriptions', ['formation' => $r['id']])) ?>"><b><?= e($r['titre']) ?></b></a><br><small class="muted"><?= e(fm_cat_label($r['categorie'])) ?><?= $r['statut_publication'] === 'brouillon' ? ' · brouillon' : '' ?></small></td>
        <td><?= e(fm_date($r['date_debut'])) ?></td><td><?= (int) $r['capacite_max'] ?></td><td><b><?= (int) $r['total'] ?></b></td>
        <td><?= (int) $r['confirmees'] ?></td><td><?= (int) $r['attente'] ?></td><td><?= (int) $r['refusees'] ?></td><td><?= (int) $r['annulees'] ?></td>
        <td style="min-width:130px"><b><?= $pct ?> %</b><div class="fm-mini <?= $pct >= 100 ? 'full' : '' ?>"><i style="--w:<?= $pct ?>%"></i></div></td></tr>
    <?php endforeach; ?></tbody></table></div></div>

<div class="card"><div class="card-head"><div><h2>Inscriptions par mois</h2><p>Selon la date de dépôt des demandes.</p></div></div>
  <div class="table-wrap"><table class="users-table">
    <thead><tr><th>Mois</th><th>Demandes</th><th>Confirmées</th><th>En attente</th><th>Refusées</th><th>Annulées</th></tr></thead>
    <tbody>
    <?php if (!$parMois): ?><tr><td colspan="6" class="empty-row">Aucune inscription sur cette période.</td></tr><?php endif; ?>
    <?php foreach ($parMois as $m): $t = strtotime($m['mois'] . '-01'); ?>
      <tr><td><b><?= e(fr_months()[(int) date('n', $t) - 1] . ' ' . date('Y', $t)) ?></b></td><td><?= (int) $m['total'] ?></td><td><?= (int) $m['confirmees'] ?></td><td><?= (int) $m['attente'] ?></td><td><?= (int) $m['refusees'] ?></td><td><?= (int) $m['annulees'] ?></td></tr>
    <?php endforeach; ?></tbody></table></div></div>
