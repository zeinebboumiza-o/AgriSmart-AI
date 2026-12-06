<?php $f = $filters; $action = 'admin_formations_gestion'; ?>
<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> formation<?= $total > 1 ? 's' : '' ?><?= $f['etat'] === 'archivee' ? ' archivée' . ($total > 1 ? 's' : '') : '' ?></p>
  <a class="btn btn-primary btn-sm" href="<?= e(url('admin_formation_create')) ?>"><svg class="ico sm"><use href="#i-plus"/></svg>Nouvelle formation</a>
</div>

<form class="card fm-filter-bar" method="GET" action="<?= e(url($action)) ?>" data-autofilter>
  <input type="hidden" name="action" value="<?= e($action) ?>">
  <div><label for="q">Recherche</label><input type="search" id="q" name="q" maxlength="100" placeholder="Titre, lieu, formateur…" value="<?= e($f['q']) ?>"></div>
  <div><label for="categorie">Domaine</label><select id="categorie" name="categorie"><option value="">Tous</option>
    <?php foreach (fm_categories() as $k => $c): ?><option value="<?= e($k) ?>" <?= $f['categorie'] === $k ? 'selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?></select></div>
  <div><label for="etat">Statut</label><select id="etat" name="etat"><option value="">Actives</option>
    <?php foreach (['publiee' => 'Publiées', 'brouillon' => 'Brouillons', 'terminee' => 'Terminées', 'archivee' => 'Archivées'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['etat'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div><label for="per">Par page</label><select id="per" name="per"><?php foreach ($perChoices as $n): ?><option value="<?= $n ?>" <?= $f['per'] === $n ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></div>
  <div class="fm-f-actions"><span></span><span><a class="btn btn-ghost btn-sm" href="<?= e(url($action)) ?>">Réinitialiser</a> <button class="btn btn-primary btn-sm" type="submit">Rechercher</button></span></div>
</form>

<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr><th>Formation</th><th>Date</th><th>Remplissage</th><th>État</th><th>Publication</th><th class="right">Actions</th></tr></thead>
      <tbody>
      <?php if (!$items): ?><tr><td colspan="6" class="empty-row">Aucune formation pour ces critères.</td></tr><?php endif; ?>
      <?php foreach ($items as $r):
          [, $el, $et] = fm_etat($r); $cap = max(1, (int) $r['capacite_max']); $pct = min(100, (int) round($r['reserved'] / $cap * 100)); ?>
        <tr>
          <td><div class="fm-titlecell"><span class="fm-thumb"><?= fm_cover($r) ?></span>
            <div><b><?= e($r['titre']) ?></b><small><?= e(fm_cat_label($r['categorie'])) ?> · <?= e(fm_level_label($r['niveau'])) ?></small></div></div></td>
          <td><?= e(fm_date($r['date_debut'])) ?><br><small class="muted"><?= e($r['lieu']) ?></small></td>
          <td style="min-width:140px"><b><?= (int) $r['reserved'] ?></b>/<?= $cap ?> <span class="muted small">(<?= (int) $r['nb_confirmees'] ?> conf., <?= (int) $r['nb_attente'] ?> att.)</span>
            <div class="fm-mini <?= $pct >= 100 ? 'full' : '' ?>"><i style="--w:<?= $pct ?>%"></i></div></td>
          <td><span class="badge badge-<?= e($et) ?>"><?= e($el) ?></span><?php if (!$r['archived_at'] && !$r['inscriptions_ouvertes'] && $r['statut_publication'] === 'publiee'): ?><br><span class="small muted">inscriptions closes</span><?php endif; ?></td>
          <td><?= $r['archived_at'] ? '<span class="badge badge-mute">Archivée</span>' : ($r['statut_publication'] === 'publiee' ? '<span class="badge badge-ok">Publiée</span>' : '<span class="badge badge-mute">Brouillon</span>') ?></td>
          <td class="right"><div class="fm-actions">
            <a class="btn btn-ghost btn-xs" href="<?= e(url('admin_inscriptions', ['formation' => $r['id']])) ?>">Participants</a>
            <?php if (!$r['archived_at']): ?>
            <a class="btn btn-outline btn-xs" href="<?= e(url('admin_formation_edit', ['id' => $r['id']])) ?>">Modifier</a>
            <form method="POST" action="<?= e(url('admin_formation_publish')) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-soft btn-xs" type="submit"><?= $r['statut_publication'] === 'publiee' ? 'Dépublier' : 'Publier' ?></button></form>
            <form method="POST" action="<?= e(url('admin_formation_open')) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-ghost btn-xs" type="submit"><?= $r['inscriptions_ouvertes'] ? 'Fermer les inscr.' : 'Rouvrir les inscr.' ?></button></form>
            <form method="POST" action="<?= e(url('admin_formation_delete')) ?>" data-confirm="Supprimer « <?= e($r['titre']) ?> » ? S'il existe des inscriptions, la formation sera archivée (historique conservé) ou la suppression refusée si des inscriptions sont actives.">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-danger btn-xs" type="submit">Supprimer</button></form>
            <?php endif; ?>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span><?php include __DIR__ . '/../../partials/pagination.php'; ?></div>
</div>
