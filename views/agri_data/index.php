<?php  $f = $filters;
$th = function (string $key, string $label) use ($f, $query) {
    $active = $f['sort'] === $key; $dir = $active && $f['dir'] === 'asc' ? 'desc' : 'asc';
    $arrow = $active ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<th><a class="sort" href="' . e(list_url('agri_data', $query, ['sort' => $key, 'dir' => $dir, 'page' => null])) . '">' . e($label) . $arrow . '</a></th>';
};
?>
<div class="alert alert-info">Consultation en <b>lecture seule</b>. Les coordonnées personnelles des agriculteurs ne sont pas affichées.</div>
<form class="card filters" method="GET" action="<?= e(url('agri_data')) ?>">
  <input type="hidden" name="action" value="agri_data">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label><input type="search" id="q" name="q" maxlength="100" placeholder="Nom ou prénom…" value="<?= e($f['q']) ?>"></div>
    <div><label for="gouvernorat">Gouvernorat</label>
      <select id="gouvernorat" name="gouvernorat"><option value="">Tous</option>
        <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= $f['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
    <div><label for="per">Par page</label>
      <select id="per" name="per"><?php foreach ($perChoices as $n): ?><option value="<?= (int) $n ?>" <?= $f['per'] === $n ? 'selected' : '' ?>><?= (int) $n ?></option><?php endforeach; ?></select></div>
    <input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><input type="hidden" name="dir" value="<?= e($f['dir']) ?>">
    <button class="btn btn-primary btn-sm" type="submit">Rechercher</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('agri_data')) ?>">Réinitialiser</a>
  </div>
</form>
<div class="card">
  <p class="muted"><b><?= (int) $total ?></b> agriculteur<?= $total > 1 ? 's' : '' ?></p>
  <div class="table-wrap"><table class="users-table">
    <thead><tr><?= $th('nom', 'Agriculteur') ?><?= $th('gouvernorat', 'Gouvernorat') ?><?= $th('nb_exploitations', 'Exploitations') ?><?= $th('surface', 'Surface (ha)') ?><th class="right"></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty-row">Aucun agriculteur trouvé.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $name = trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? '')) ?: $r['username']; ?>
      <tr><td><b><?= e($name) ?></b></td><td><?= e($r['gouvernorat'] ?: '—') ?></td><td><?= (int) $r['nb_exploitations'] ?></td>
        <td><?= e(number_format((float) $r['surface'], 2, ',', ' ')) ?></td>
        <td class="right"><a class="btn btn-outline btn-xs" href="<?= e(url('agri_farmer', ['id' => $r['id']])) ?>">Consulter</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = 'agri_data'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
