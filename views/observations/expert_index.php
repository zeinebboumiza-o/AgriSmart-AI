<?php
$f = $filtres;
$chip = function (string $statut, string $libelle, int $n) use ($f, $query) {
    $actif = $f['statut'] === $statut;
    return '<a class="chip' . ($actif ? ' active' : '') . '" href="' . e(list_url('expert_observations', $query, ['statut' => $statut, 'page' => null])) . '">'
        . e($libelle) . ' <span class="n">' . $n . '</span></a>';
};
?>
<div class="chip-row" style="margin-bottom:16px">
  <?= $chip('', 'Toutes', array_sum($compteurs)) ?>
  <?= $chip('ouverte', 'Ouvertes (à traiter)', $compteurs['ouverte']) ?>
  <?= $chip('conseillee', 'Conseillées', $compteurs['conseillee']) ?>
  <?= $chip('resolue', 'Résolues', $compteurs['resolue']) ?>
</div>

<form class="card filters" method="GET" action="<?= e(url('expert_observations')) ?>">
  <input type="hidden" name="action" value="expert_observations"><input type="hidden" name="statut" value="<?= e($f['statut']) ?>">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label><input type="search" id="q" name="q" maxlength="100" placeholder="Description, parcelle, agriculteur…" value="<?= e($f['q']) ?>"></div>
    <div><label for="culture">Culture</label><select id="culture" name="culture"><option value="">Toutes</option>
      <?php foreach ($cultures as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['culture'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?></select></div>
    <div><label for="gouvernorat">Gouvernorat</label><select id="gouvernorat" name="gouvernorat"><option value="">Tous</option>
      <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= $f['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
    <div><label for="symptome">Symptôme</label><select id="symptome" name="symptome"><option value="">Tous</option>
      <?php foreach (Observation::SYMPTOMES as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['symptome'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('expert_observations')) ?>">Réinitialiser</a>
  </div>
</form>

<div class="card">
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Culture</th><th>Agriculteur</th><th>Symptômes</th><th>Statut</th><th>Conseils</th><th></th></tr></thead>
    <tbody>
    <?php if (!$liste): ?><tr><td colspan="7" class="empty-row">Aucune observation pour ces critères.</td></tr><?php endif; ?>
    <?php foreach ($liste as $o): ?>
      <tr>
        <td><?= e(date('d/m/Y', strtotime($o['date_observation']))) ?><br><small class="muted"><?= e(time_ago($o['created_at'])) ?></small></td>
        <td><b><?= e($o['culture']) ?></b><br><small class="muted"><?= e($o['parcelle']) ?></small></td>
        <td><?= e(full_name($o['agri_prenom'], $o['agri_nom'], $o['agri_username'])) ?><br><small class="muted"><?= e($o['gouvernorat']) ?></small></td>
        <td><div class="sym-tags"><?php foreach (symptomes_labels($o['symptomes']) as $s): ?><span class="sym-tag"><?= e($s) ?></span><?php endforeach; ?></div></td>
        <td><span class="badge badge-<?= e(observation_statut_badge($o['statut'])) ?>"><?= e(observation_statut_label($o['statut'])) ?></span></td>
        <td><?= (int) $o['nb_conseils'] ?></td>
        <td class="right"><a class="btn <?= $o['statut'] === 'ouverte' ? 'btn-primary' : 'btn-ghost' ?> btn-xs" href="<?= e(url('expert_observation', ['id' => $o['id']])) ?>"><?= $o['statut'] === 'ouverte' ? 'Conseiller' : 'Voir' ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <div class="table-foot"><span class="muted small"><?= (int) $total ?> observation(s) · page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = 'expert_observations'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
