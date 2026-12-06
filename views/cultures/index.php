<div class="toolbar">
  <p class="muted"><b><?= count($items) ?></b> culture<?= count($items) > 1 ? 's' : '' ?> au catalogue. Les valeurs « hypothèse de démonstration » sont à valider.</p>
  <a class="btn btn-primary btn-sm" href="<?= e(url('culture_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvelle culture</a>
</div>
<div class="card"><div class="table-wrap"><table class="users-table">
  <thead><tr><th>Culture</th><th>Catégorie</th><th>Cycle</th><th>Eau (m³/ha/saison)</th><th>Kc</th><th>Engrais (DT/ha)</th><th>Parcelles</th><th>État</th><th class="right">Actions</th></tr></thead>
  <tbody>
  <?php if (!$items): ?><tr><td colspan="9" class="empty-row">Catalogue vide.</td></tr><?php endif; ?>
  <?php foreach ($items as $x): ?>
    <tr>
      <td><b><?= e($x->getNom()) ?></b></td><td><span class="badge badge-mute plain"><?= e($x->getCategorieLabel()) ?></span></td>
      <td><?= (int) $x->getCycleJours() ?> j</td><td><?= e(num_fr($x->getBesoinEau())) ?></td><td><?= $x->getKcMoyen() !== null ? e(num_fr($x->getKcMoyen(), 2)) : '—' ?></td>
      <td><?= e(num_fr($x->getBesoinEngrais())) ?></td><td><?= (int) $x->getNbParcelles() ?></td>
      <td><span class="badge <?= $x->isActif() ? 'badge-ok' : 'badge-mute' ?> plain"><?= $x->isActif() ? 'Active' : 'Désactivée' ?></span>
        <?php if ($x->getStatutValeur() === 'hypothese_demo'): ?><br><span class="muted small">hypothèse démo</span><?php endif; ?></td>
      <td class="right actions">
        <a class="btn btn-outline btn-xs" href="<?= e(url('culture_edit', ['id' => $x->getId()])) ?>">Modifier</a>
        <form class="inline" method="POST" action="<?= e(url('culture_delete')) ?>" data-confirm="Supprimer la culture « <?= e($x->getNom()) ?> » ?">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $x->getId() ?>">
          <button class="btn btn-danger btn-xs" type="submit">Supprimer</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
