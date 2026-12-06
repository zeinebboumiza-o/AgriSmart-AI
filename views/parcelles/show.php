<?php $pid = $parcelle->getId(); $ratio = $besoinSaison > 0 ? min(100, round($apportTotal / $besoinSaison * 100)) : 0; ?>
<div class="toolbar">
  <p class="muted"><?= e($parcelle->getExploitationNom()) ?> · <?= e($parcelle->getTypeSolLabel()) ?> · <?= e($parcelle->getSourceEauLabel()) ?> · <?= e($parcelle->getMethodeLabel()) ?>
    · <span class="badge <?= $parcelle->getStatut() === 'active' ? 'badge-ok' : 'badge-mute' ?> plain"><?= e($parcelle->getStatutLabel()) ?></span></p>
  <span><a class="btn btn-ghost btn-sm" href="<?= e(url('parcelles')) ?>">‹ Retour</a>
    <a class="btn btn-outline btn-sm" href="<?= e(url('parcelle_edit', ['id' => $pid])) ?>">Modifier</a></span>
</div>
<div class="kpis stagger">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Surface totale</span></div><div class="kpi-value"><?= e(num_fr($parcelle->getSurfaceHa(), 2)) ?> ha</div><div class="kpi-foot"><?= e(num_fr($parcelle->getSurfaceLibre(), 2)) ?> ha libres</div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Besoin en eau (saison)</span></div><div class="kpi-value"><?= e(num_fr($besoinSaison)) ?> m³</div><div class="kpi-foot">Cultures en cours</div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Eau apportée</span></div><div class="kpi-value"><?= e(num_fr($apportTotal)) ?> m³</div><div class="kpi-foot"><?= $besoinSaison > 0 ? (int) $ratio . ' % du besoin estimé' : 'Aucun besoin estimé' ?></div></div>
</div>

<div class="card">
  <div class="card-head"><h2>Cultures de la parcelle</h2>
    <a class="btn btn-primary btn-sm" href="<?= e(url('parcelle_culture_add', ['parcelle' => $pid])) ?>"><svg class="ico"><use href="#i-plus"/></svg>Associer une culture</a></div>
  <div class="table-wrap"><table class="users-table">
    <thead><tr><th>Culture</th><th>Surface</th><th>Semis</th><th>Récolte prévue</th><th>Stade</th><th>Statut</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$cultures): ?><tr><td colspan="7" class="empty-row">Aucune culture sur cette parcelle.</td></tr><?php endif; ?>
    <?php foreach ($cultures as $pc): ?>
      <tr>
        <td><b><?= e($pc->getCultureNom()) ?></b></td><td><?= e(num_fr($pc->getSurfaceHa(), 2)) ?> ha</td>
        <td><?= e($pc->getDateSemis()) ?></td><td><?= $pc->getDateRecoltePrevue() ? e($pc->getDateRecoltePrevue()) : '—' ?></td>
        <td><?= e($pc->getStadeLabel()) ?></td>
        <td><span class="badge <?= $pc->getStatut() === 'en_cours' ? 'badge-ok' : 'badge-mute' ?> plain"><?= e($pc->getStatutLabel()) ?></span></td>
        <td class="right actions">
          <a class="btn btn-outline btn-xs" href="<?= e(url('parcelle_culture_edit', ['id' => $pc->getId()])) ?>">Modifier</a>
          <form class="inline" method="POST" action="<?= e(url('parcelle_culture_delete')) ?>" data-confirm="Retirer « <?= e($pc->getCultureNom()) ?> » de cette parcelle ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $pc->getId() ?>">
            <button class="btn btn-danger btn-xs" type="submit">Retirer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="card">
  <div class="card-head"><h2>Dernières irrigations</h2>
    <span><a class="btn btn-ghost btn-sm" href="<?= e(url('irrigations', ['parcelle' => $pid])) ?>">Tout voir</a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('irrigation_create', ['parcelle' => $pid])) ?>"><svg class="ico"><use href="#i-plus"/></svg>Irriguer</a></span></div>
  <div class="table-wrap"><table class="users-table">
    <thead><tr><th>Date</th><th>Volume</th><th>Culture</th><th>Méthode</th><th>Coût</th><th>Type</th></tr></thead>
    <tbody>
    <?php if (!$irrigations): ?><tr><td colspan="6" class="empty-row">Aucune irrigation enregistrée.</td></tr><?php endif; ?>
    <?php foreach ($irrigations as $i): ?>
      <tr><td><?= e($i->getDateIrrigation()) ?></td><td><?= e(num_fr($i->getVolumeM3(), 1)) ?> m³</td><td><?= $i->getCultureNom() !== '' ? e($i->getCultureNom()) : '—' ?></td>
        <td><?= e($i->getMethodeLabel()) ?></td><td><?= e(num_fr($i->getCoutDt(), 2)) ?> DT</td>
        <td><span class="badge <?= $i->getType() === 'realisee' ? 'badge-ok' : 'badge-info' ?> plain"><?= e($i->getTypeLabel()) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
