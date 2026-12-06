<?php
$f = $filters; $action = 'admin_inscriptions';
$th = function (string $key, string $label) use ($f, $query, $action) {
    $active = $f['sort'] === $key; $dir = $active && $f['dir'] === 'asc' ? 'desc' : 'asc';
    return '<th><a class="sort" href="' . e(list_url($action, $query, ['sort' => $key, 'dir' => $dir, 'page' => null])) . '">' . e($label) . ($active ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '') . '</a></th>';
};
$qs = array_filter($f, fn($v, $k) => !in_array($k, ['sort', 'dir', 'per', 'page'], true) && $v !== '' && $v !== 0, ARRAY_FILTER_USE_BOTH);
?>
<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> inscription<?= $total > 1 ? 's' : '' ?> correspondante<?= $total > 1 ? 's' : '' ?></p>
  <div class="fm-actions">
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin_formations_export', ['type' => 'inscriptions'] + $qs)) ?>"><svg class="ico sm"><use href="#i-download"/></svg>Exporter (CSV)</a>
    <?php if ($f['formation'] > 0): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin_formations_export', ['type' => 'participants', 'formation' => $f['formation']])) ?>"><svg class="ico sm"><use href="#i-download"/></svg>Liste des participants confirmés</a><?php endif; ?>
  </div>
</div>

<div class="fm-statline">
  <a class="<?= $f['statut'] === '' ? 'on' : '' ?>" href="<?= e(list_url($action, $query, ['statut' => null, 'page' => null])) ?>">Toutes <b><?= (int) array_sum($counts) ?></b></a>
  <?php foreach (fm_insc_statuts() as $k => $l): ?><a class="<?= $f['statut'] === $k ? 'on' : '' ?>" href="<?= e(list_url($action, $query, ['statut' => $k, 'page' => null])) ?>"><?= e($l) ?> <b><?= (int) ($counts[$k] ?? 0) ?></b></a><?php endforeach; ?>
</div>

<form class="card fm-filter-bar" method="GET" action="<?= e(url($action)) ?>" data-autofilter>
  <input type="hidden" name="action" value="<?= e($action) ?>"><input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><input type="hidden" name="dir" value="<?= e($f['dir']) ?>">
  <div><label for="q">Recherche instantanée</label><input type="search" id="q" name="q" maxlength="100" placeholder="Nom, e-mail, téléphone, formation…" value="<?= e($f['q']) ?>"></div>
  <div><label for="formation">Formation</label><select id="formation" name="formation"><option value="">Toutes</option>
    <?php foreach ($formations as $fo): ?><option value="<?= (int) $fo['id'] ?>" <?= $f['formation'] === (int) $fo['id'] ? 'selected' : '' ?>><?= e($fo['titre']) ?></option><?php endforeach; ?></select></div>
  <div><label for="gouvernorat">Gouvernorat</label><select id="gouvernorat" name="gouvernorat"><option value="">Tous</option>
    <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= $f['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
  <div><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option>
    <?php foreach (fm_insc_statuts() as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div><label for="du">Inscrit à partir du</label><input type="date" id="du" name="du" value="<?= e($f['du']) ?>"></div>
  <div><label for="au">Jusqu'au</label><input type="date" id="au" name="au" value="<?= e($f['au']) ?>"></div>
  <div><label for="per">Par page</label><select id="per" name="per"><?php foreach ($perChoices as $n): ?><option value="<?= $n ?>" <?= $f['per'] === $n ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></div>
  <div class="fm-f-actions"><span></span><span><a class="btn btn-ghost btn-sm" href="<?= e(url($action)) ?>">Réinitialiser</a> <button class="btn btn-primary btn-sm" type="submit">Filtrer</button></span></div>
</form>

<div class="card"><div class="table-wrap">
  <table class="users-table">
    <thead><tr><?= $th('nom', 'Participant') ?><?= $th('formation', 'Formation') ?><th>Téléphone</th><th>E-mail</th><?= $th('gouvernorat', 'Gouvernorat') ?><th>Exploitation</th><?= $th('date', 'Inscrit le') ?><?= $th('statut', 'Statut') ?><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$items): ?><tr><td colspan="9" class="empty-row"><?= $query ? 'Aucune inscription pour ces critères.' : 'Aucune inscription pour l\'instant.' ?></td></tr><?php endif; ?>
    <?php foreach ($items as $r): ?>
      <tr>
        <td><a href="<?= e(url('admin_inscription', ['id' => $r['id']])) ?>"><b><?= e(full_name($r['prenom'], $r['nom'], $r['username'])) ?></b></a></td>
        <td><?= e($r['titre']) ?></td><td><?= e($r['telephone'] ?: '—') ?></td><td><?= e($r['email']) ?></td><td><?= e($r['gouvernorat'] ?: '—') ?></td><td><?= e($r['expl_nom'] ?: '—') ?></td>
        <td><?= e(fm_date($r['created_at'])) ?></td><td><span class="badge badge-<?= e(fm_insc_badge($r['statut'])) ?>"><?= e(fm_insc_label($r['statut'])) ?></span></td>
        <td class="right"><div class="fm-actions">
          <a class="btn btn-ghost btn-xs" href="<?= e(url('admin_inscription', ['id' => $r['id']])) ?>">Consulter</a>
          <?php if ($r['statut'] === 'en_attente'): ?>
            <form method="POST" action="<?= e(url('admin_inscription_decide')) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="confirmer"><button class="btn btn-primary btn-xs" type="submit">Accepter</button></form>
            <a class="btn btn-danger btn-xs" href="<?= e(url('admin_inscription', ['id' => $r['id']])) ?>#decision">Refuser</a>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span><?php include __DIR__ . '/../../partials/pagination.php'; ?></div>
</div>
