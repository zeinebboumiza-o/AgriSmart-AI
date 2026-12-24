<?php
$f = $filters;
// El lien mta3 el tri fi esm el colonne: ki t3awed tenzel 3lih yet9leb el tri (▲ ▼).
$th = function (string $key, string $label) use ($f, $query) {
    $active = $f['sort'] === $key;
    $dir = $active && $f['dir'] === 'asc' ? 'desc' : 'asc';
    $arrow = $active ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<th><a class="sort" href="' . e(list_url('parcelles', $query, ['sort' => $key, 'dir' => $dir, 'page' => null])) . '">' . e($label) . $arrow . '</a></th>';
};
// Ken famma filtre avancé mesta3mel, nkhalliw « Filtres avancés » ma7loula.
$advanced = $f['sol'] !== '' || $f['eau'] !== '' || $f['methode'] !== '' || $f['smin'] !== '' || $f['smax'] !== '' || $f['libre'] !== '';
$filtre = $advanced || $f['q'] !== '' || $f['statut'] !== '' || $f['exploitation'] !== '' || $f['culture'] !== '';
$libre = max(0, $surface - $cultivee);
?>
<?php /* El cartes mta3 el statistiques: surface totale, cultivée w libre. */ ?>
<div class="kpis stagger">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Surface totale</span></div><div class="kpi-value"><?= e(num_fr($surface, 2)) ?> ha</div><div class="kpi-foot"><?= (int) $total ?> parcelle<?= $total > 1 ? 's' : '' ?><?= $filtre ? ' (selon les filtres)' : '' ?></div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Surface cultivée</span></div><div class="kpi-value"><?= e(num_fr($cultivee, 2)) ?> ha</div><div class="kpi-foot"><?= $surface > 0 ? (int) round($cultivee / $surface * 100) : 0 ?> % de la surface</div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Surface libre</span></div><div class="kpi-value"><?= e(num_fr($libre, 2)) ?> ha</div><div class="kpi-foot">Sans culture en cours</div></div>
</div>
<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> parcelle<?= $total > 1 ? 's' : '' ?><?= $filtre ? ' correspondant aux critères' : '' ?></p>
  <span><?php if ($total > 0): ?><a class="btn btn-outline btn-sm" href="<?= e(list_url('parcelles_export', $query)) ?>"><svg class="ico"><use href="#i-report"/></svg>Exporter (Excel)</a><?php endif; ?>
    <a class="btn btn-primary btn-sm" href="<?= e(url('parcelle_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvelle parcelle</a></span>
</div>
<?php /* El formulaire mta3 el recherche: yab3ath el filtres fel URL (GET). */ ?>
<form class="card filters" method="GET" action="<?= e(url('parcelles')) ?>">
  <input type="hidden" name="action" value="parcelles">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label><input type="search" id="q" name="q" maxlength="100" value="<?= e($f['q']) ?>" placeholder="Nom de la parcelle ou de l'exploitation"></div>
    <div><label for="exploitation">Exploitation</label><select id="exploitation" name="exploitation"><option value="">Toutes</option><?php $opts = array_column($exploitations, 'nom', 'id'); $sel = $f['exploitation']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
    <div><label for="culture">Culture en cours</label><select id="culture" name="culture"><option value="">Toutes</option><?php $opts = array_column($cultures, 'nom', 'id'); $sel = $f['culture']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
    <div><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option><?php $opts = Parcelle::STATUTS; $sel = $f['statut']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
  </div>
  <?php /* El filtres avancés: sol, source d'eau, méthode d'irrigation w surface. */ ?>
  <details class="more" <?= $advanced ? 'open' : '' ?>>
    <summary>Filtres avancés</summary>
    <div class="filter-row">
      <div><label for="sol">Type de sol</label><select id="sol" name="sol"><option value="">Tous</option><?php $opts = Parcelle::TYPES_SOL; $sel = $f['sol']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="eau">Source d'eau</label><select id="eau" name="eau"><option value="">Toutes</option><?php $opts = Parcelle::SOURCES_EAU; $sel = $f['eau']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="methode">Méthode d'irrigation</label><select id="methode" name="methode"><option value="">Toutes</option><?php $opts = Parcelle::METHODES; $sel = $f['methode']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="smin">Surface min. (ha)</label><input type="text" inputmode="decimal" id="smin" name="smin" value="<?= e($f['smin']) ?>"></div>
      <div><label for="smax">Surface max. (ha)</label><input type="text" inputmode="decimal" id="smax" name="smax" value="<?= e($f['smax']) ?>"></div>
      <div class="check"><label><input type="checkbox" name="libre" value="1" <?= $f['libre'] === '1' ? 'checked' : '' ?>> Avec surface libre</label></div>
    </div>
  </details>
  <div class="filter-row end">
    <div><label for="per">Par page</label><select id="per" name="per"><?php $opts = array_combine($perChoices, $perChoices); $sel = $f['per']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
    <input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><input type="hidden" name="dir" value="<?= e($f['dir']) ?>">
    <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('parcelles')) ?>">Réinitialiser</a>
  </div>
</form>
<?php /* El tableau mta3 el parcelles: enzel 3la esm el colonne bech tetratteb el liste. */ ?>
<div class="card"><div class="table-wrap">
  <table class="users-table">
    <thead><tr><?= $th('nom', 'Parcelle') ?><?= $th('exploitation', 'Exploitation') ?><?= $th('surface', 'Surface') ?><?= $th('sol', 'Sol') ?><?= $th('methode', 'Irrigation') ?><?= $th('cultures', 'Cultures') ?><?= $th('statut', 'Statut') ?><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$items): ?><tr><td colspan="8" class="empty-row"><?= $filtre ? 'Aucune parcelle pour ces critères.' : 'Aucune parcelle pour l\'instant. Cliquez sur « Nouvelle parcelle » pour commencer.' ?></td></tr><?php endif; ?>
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
