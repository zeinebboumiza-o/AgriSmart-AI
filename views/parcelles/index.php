<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> parcelle<?= $total > 1 ? 's' : '' ?><?= ($q !== '' || $statut !== '') ? ' correspondant aux critères' : '' ?></p>
  <a class="btn btn-primary btn-sm" href="<?= e(url('parcelle_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvelle parcelle</a>
</div>
<form class="card filters" method="GET" action="<?= e(url('parcelles')) ?>">
  <input type="hidden" name="action" value="parcelles">
  <div class="filter-row">
    <div class="grow"><label for="q">Rechercher par nom</label><input type="search" id="q" name="q" maxlength="100" value="<?= e($q) ?>" placeholder="Ex. Oliviers Nord"></div>
    <div><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option><?php $opts = Parcelle::STATUTS; $sel = $statut; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
    <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('parcelles')) ?>">Réinitialiser</a>
  </div>
</form>
<div class="card"><div class="table-wrap">
  <table class="users-table">
    <thead><tr><th>Parcelle</th><th>Exploitation</th><th>Surface</th><th>Sol</th><th>Irrigation</th><th>Cultures</th><th>Statut</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$items): ?><tr><td colspan="8" class="empty-row"><?= ($q !== '' || $statut !== '') ? 'Aucune parcelle pour ces critères.' : 'Aucune parcelle pour l\'instant. Cliquez sur « Nouvelle parcelle » pour commencer.' ?></td></tr><?php endif; ?>
    <?php foreach ($items as $x): ?>
      <tr>
        <td><a href="<?= e(url('parcelle_show', ['id' => $x->getId()])) ?>"><b><?= e($x->getNom()) ?></b></a></td>
        <td><?= e($x->getExploitationNom()) ?></td>
        <td><?= e(num_fr($x->getSurfaceHa(), 2)) ?> ha<br><span class="muted small"><?= e(num_fr($x->getSurfaceLibre(), 2)) ?> ha libres</span></td>
        <td><?= e($x->getTypeSolLabel()) ?></td>
        <td><?= e($x->getMethodeLabel()) ?><br><span class="muted small"><?= e($x->getSourceEauLabel()) ?></span></td>
        <td><?= (int) $x->getNbCultures() ?></td>
        <td><span class="badge <?= $x->getStatut() === 'active' ? 'badge-ok' : 'badge-mute' ?> plain"><?= e($x->getStatutLabel()) ?></span></td>
        <td class="right actions">
          <a class="btn btn-ghost btn-xs" href="<?= e(url('parcelle_show', ['id' => $x->getId()])) ?>">Détails</a>
          <a class="btn btn-outline btn-xs" href="<?= e(url('parcelle_edit', ['id' => $x->getId()])) ?>">Modifier</a>
          <form class="inline" method="POST" action="<?= e(url('parcelle_delete')) ?>" data-confirm="Supprimer la parcelle « <?= e($x->getNom()) ?> » ainsi que ses cultures et irrigations ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $x->getId() ?>">
            <button class="btn btn-danger btn-xs" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = 'parcelles'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
