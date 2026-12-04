<?php
$f = $filtres;
?>
<div class="kpis stagger">
  <a class="kpi tone-gold" href="<?= e(url('observations', ['statut' => 'ouverte'])) ?>"><div class="kpi-top"><span class="kpi-label">Ouvertes</span><span class="kpi-ico"><svg class="ico"><use href="#i-clock"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $compteurs['ouverte'] ?>"><?= (int) $compteurs['ouverte'] ?></div><div class="kpi-foot">en attente d'un conseil</div></a>
  <a class="kpi tone-water" href="<?= e(url('observations', ['statut' => 'conseillee'])) ?>"><div class="kpi-top"><span class="kpi-label">Conseillées</span><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $compteurs['conseillee'] ?>"><?= (int) $compteurs['conseillee'] ?></div><div class="kpi-foot">conseil à essayer</div></a>
  <a class="kpi" href="<?= e(url('observations', ['statut' => 'resolue'])) ?>"><div class="kpi-top"><span class="kpi-label">Résolues</span><span class="kpi-ico"><svg class="ico"><use href="#i-check-circle"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $compteurs['resolue'] ?>"><?= (int) $compteurs['resolue'] ?></div></a>
  <div class="kpi tone-violet"><div class="kpi-top"><span class="kpi-label">Cultures suivies</span><span class="kpi-ico"><svg class="ico"><use href="#i-sprout"/></svg></span></div><div class="kpi-value"><?= (int) $nbCulturesEnCours ?></div><div class="kpi-foot">en cours sur vos parcelles</div></div>
</div>

<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> observation<?= $total > 1 ? 's' : '' ?></p>
  <?php if ($nbCulturesEnCours > 0): ?>
    <a class="btn btn-primary btn-sm" href="<?= e(url('observation_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvelle observation</a>
  <?php else: ?>
    <span class="muted small">Aucune culture en cours : ajoutez d'abord une culture sur une parcelle.</span>
  <?php endif; ?>
</div>

<form class="card filters" method="GET" action="<?= e(url('observations')) ?>">
  <input type="hidden" name="action" value="observations">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label><input type="search" id="q" name="q" maxlength="100" placeholder="Description, parcelle…" value="<?= e($f['q']) ?>"></div>
    <div><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option>
      <?php foreach (Observation::STATUTS as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div><label for="culture">Culture</label><select id="culture" name="culture"><option value="">Toutes</option>
      <?php foreach ($cultures as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['culture'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?></select></div>
    <div><label for="symptome">Symptôme</label><select id="symptome" name="symptome"><option value="">Tous</option>
      <?php foreach (Observation::SYMPTOMES as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['symptome'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('observations')) ?>">Réinitialiser</a>
  </div>
</form>

<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr><th>Date</th><th>Culture / parcelle</th><th>Symptômes</th><th>Statut</th><th>Conseils</th><th class="right">Actions</th></tr></thead>
      <tbody>
      <?php if (!$liste): ?><tr><td colspan="6" class="empty-row"><?= $total === 0 && !array_filter($query) ? 'Aucune observation pour l\'instant. Signalez le premier problème repéré sur vos cultures.' : 'Aucun résultat pour ces critères.' ?></td></tr><?php endif; ?>
      <?php foreach ($liste as $o): $modifiable = $o['statut'] === 'ouverte' && (int) $o['nb_conseils'] === 0; ?>
        <tr>
          <td><?= e(date('d/m/Y', strtotime($o['date_observation']))) ?></td>
          <td><a href="<?= e(url('observation_show', ['id' => $o['id']])) ?>"><b><?= e($o['culture']) ?></b></a><br><small class="muted"><?= e($o['parcelle']) ?> · <?= e($o['exploitation']) ?></small></td>
          <td><div class="sym-tags"><?php foreach (symptomes_labels($o['symptomes']) as $s): ?><span class="sym-tag"><?= e($s) ?></span><?php endforeach; ?></div></td>
          <td><span class="badge badge-<?= e(observation_statut_badge($o['statut'])) ?>"><?= e(observation_statut_label($o['statut'])) ?></span></td>
          <td><?= (int) $o['nb_conseils'] ?></td>
          <td class="right actions">
            <a class="btn btn-ghost btn-xs" href="<?= e(url('observation_show', ['id' => $o['id']])) ?>">Voir</a>
            <?php if ($modifiable): ?>
              <a class="btn btn-outline btn-xs" href="<?= e(url('observation_edit', ['id' => $o['id']])) ?>">Modifier</a>
              <form class="inline" method="POST" action="<?= e(url('observation_delete')) ?>" data-confirm="Supprimer cette observation ?">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                <button class="btn btn-danger btn-xs" type="submit">Supprimer</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = 'observations'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
