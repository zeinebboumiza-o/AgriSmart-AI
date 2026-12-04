<?php
$f = $filtres;
?>
<div class="kpis stagger">
  <a class="kpi tone-gold" href="<?= e(url('admin_observations', ['statut' => 'ouverte'])) ?>"><div class="kpi-top"><span class="kpi-label">Ouvertes</span><span class="kpi-ico"><svg class="ico"><use href="#i-clock"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $compteurs['ouverte'] ?>"><?= (int) $compteurs['ouverte'] ?></div><div class="kpi-foot">sans conseil ou rouvertes</div></a>
  <a class="kpi tone-water" href="<?= e(url('admin_observations', ['statut' => 'conseillee'])) ?>"><div class="kpi-top"><span class="kpi-label">Conseillées</span><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $compteurs['conseillee'] ?>"><?= (int) $compteurs['conseillee'] ?></div></a>
  <a class="kpi" href="<?= e(url('admin_observations', ['statut' => 'resolue'])) ?>"><div class="kpi-top"><span class="kpi-label">Résolues</span><span class="kpi-ico"><svg class="ico"><use href="#i-check-circle"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $compteurs['resolue'] ?>"><?= (int) $compteurs['resolue'] ?></div></a>
  <a class="kpi tone-violet" href="<?= e(url('admin_sante_stats')) ?>"><div class="kpi-top"><span class="kpi-label">Conseils donnés</span><span class="kpi-ico"><svg class="ico"><use href="#i-star"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $nbConseils ?>"><?= (int) $nbConseils ?></div><div class="kpi-foot">voir l'efficacité ›</div></a>
</div>

<div class="toolbar"><p class="muted"><b><?= (int) $total ?></b> observation<?= $total > 1 ? 's' : '' ?></p>
  <a class="btn btn-primary btn-sm" href="<?= e(url('admin_observation_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvelle observation</a></div>
<div class="card">
  <form class="filter-row" method="GET" action="<?= e(url('admin_observations')) ?>" style="margin-bottom:18px">
    <input type="hidden" name="action" value="admin_observations">
    <div class="grow"><label for="q">Recherche</label><input type="search" id="q" name="q" maxlength="100" value="<?= e($f['q']) ?>" placeholder="Description, parcelle, agriculteur…"></div>
    <div><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option>
      <?php foreach (Observation::STATUTS as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div><label for="culture">Culture</label><select id="culture" name="culture"><option value="">Toutes</option>
      <?php foreach ($cultures as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['culture'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?></select></div>
    <div><label for="gouvernorat">Gouvernorat</label><select id="gouvernorat" name="gouvernorat"><option value="">Tous</option>
      <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= $f['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
    <div><label for="du">Du</label><input type="date" id="du" name="du" value="<?= e($f['du']) ?>"></div>
    <div><label for="au">Au</label><input type="date" id="au" name="au" value="<?= e($f['au']) ?>"></div>
    <button class="btn btn-primary btn-sm" type="submit">Filtrer</button><a class="btn btn-ghost btn-sm" href="<?= e(url('admin_observations')) ?>">Réinitialiser</a>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Date</th><th>Culture / parcelle</th><th>Agriculteur</th><th>Symptômes</th><th>Statut</th><th>Conseils</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$liste): ?><tr><td colspan="8" class="empty-row">Aucune observation.</td></tr><?php endif; ?>
    <?php foreach ($liste as $o): ?>
      <tr><td class="muted">#<?= (int) $o['id'] ?></td>
        <td><?= e(date('d/m/Y', strtotime($o['date_observation']))) ?></td>
        <td><b><?= e($o['culture']) ?></b><br><small class="muted"><?= e($o['parcelle']) ?> · <?= e($o['exploitation']) ?></small></td>
        <td><?= e(full_name($o['agri_prenom'], $o['agri_nom'], $o['agri_username'])) ?><br><small class="muted"><?= e($o['gouvernorat']) ?></small></td>
        <td><div class="sym-tags"><?php foreach (symptomes_labels($o['symptomes']) as $s): ?><span class="sym-tag"><?= e($s) ?></span><?php endforeach; ?></div></td>
        <td><span class="badge badge-<?= e(observation_statut_badge($o['statut'])) ?>"><?= e(observation_statut_label($o['statut'])) ?></span></td>
        <td><?= (int) $o['nb_conseils'] ?></td>
        <td class="right actions">
          <a class="btn btn-ghost btn-xs" href="<?= e(url('admin_observation', ['id' => $o['id']])) ?>">Superviser</a>
          <a class="btn btn-outline btn-xs" href="<?= e(url('admin_observation_edit', ['id' => $o['id']])) ?>">Modifier</a>
          <form class="inline" method="POST" action="<?= e(url('admin_observation_delete')) ?>" data-confirm="Supprimer l'observation #<?= (int) $o['id'] ?> et ses <?= (int) $o['nb_conseils'] ?> conseil(s) ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
            <button class="btn btn-danger btn-xs" type="submit">Supprimer</button></form>
        </td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <div class="table-foot"><span class="muted small"><?= (int) $total ?> observation(s) · page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = 'admin_observations'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
