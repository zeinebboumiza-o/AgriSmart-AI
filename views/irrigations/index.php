<div class="kpis stagger">
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Volume réalisé</span><span class="kpi-ico"><svg class="ico"><use href="#i-drop"/></svg></span></div><div class="kpi-value"><?= e(num_fr($volume)) ?> m³</div><div class="kpi-foot">Selon les filtres</div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Coût de l'eau</span></div><div class="kpi-value"><?= e(num_fr($cout, 2)) ?> DT</div><div class="kpi-foot">Irrigations réalisées</div></div>
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Enregistrements</span></div><div class="kpi-value"><?= (int) $total ?></div><div class="kpi-foot">Réalisées et planifiées</div></div>
</div>
<div class="toolbar"><span></span>
  <a class="btn btn-primary btn-sm" href="<?= e(url('irrigation_create', $fParcelle ? ['parcelle' => $fParcelle] : [])) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvelle irrigation</a></div>
<form class="card filters" method="GET" action="<?= e(url('irrigations')) ?>">
  <input type="hidden" name="action" value="irrigations">
  <div class="filter-row">
    <div class="grow"><label for="parcelle">Parcelle</label><select id="parcelle" name="parcelle"><option value="">Toutes</option>
      <?php foreach ($parcelles as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $fParcelle === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?></select></div>
    <div><label for="type">Type</label><select id="type" name="type"><option value="">Tous</option><?php $opts = Irrigation::TYPES; $sel = $fType; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('irrigations')) ?>">Réinitialiser</a>
  </div>
</form>
<div class="card"><div class="table-wrap"><table class="users-table">
  <thead><tr><th>Date</th><th>Parcelle</th><th>Culture</th><th>Volume</th><th>Durée</th><th>Méthode</th><th>Coût</th><th>Type</th><th class="right">Actions</th></tr></thead>
  <tbody>
  <?php if (!$items): ?><tr><td colspan="9" class="empty-row">Aucune irrigation enregistrée.</td></tr><?php endif; ?>
  <?php foreach ($items as $i): ?>
    <tr>
      <td><?= e($i->getDateIrrigation()) ?></td><td><a href="<?= e(url('parcelle_show', ['id' => $i->getParcelleId()])) ?>"><?= e($i->getParcelleNom()) ?></a></td>
      <td><?= $i->getCultureNom() !== '' ? e($i->getCultureNom()) : '—' ?></td><td><?= e(num_fr($i->getVolumeM3(), 1)) ?> m³</td>
      <td><?= $i->getDureeMin() !== null ? (int) $i->getDureeMin() . ' min' : '—' ?></td><td><?= e($i->getMethodeLabel()) ?></td><td><?= e(num_fr($i->getCoutDt(), 2)) ?> DT</td>
      <td><span class="badge <?= $i->getType() === 'realisee' ? 'badge-ok' : 'badge-info' ?> plain"><?= e($i->getTypeLabel()) ?></span></td>
      <td class="right actions">
        <a class="btn btn-outline btn-xs" href="<?= e(url('irrigation_edit', ['id' => $i->getId()])) ?>">Modifier</a>
        <form class="inline" method="POST" action="<?= e(url('irrigation_delete')) ?>" data-confirm="Supprimer cette irrigation ?">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $i->getId() ?>">
          <button class="btn btn-danger btn-xs" type="submit">Supprimer</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = 'irrigations'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
