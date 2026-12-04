<div class="kpis stagger">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Experts inscrits</span><span class="kpi-ico"><svg class="ico"><use href="#i-expert"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $counts['total'] ?>"><?= (int) $counts['total'] ?></div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Actifs</span><span class="kpi-ico"><svg class="ico"><use href="#i-check-circle"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $counts['actifs'] ?>"><?= (int) $counts['actifs'] ?></div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">En attente de validation</span><span class="kpi-ico"><svg class="ico"><use href="#i-clock"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $counts['attente'] ?>"><?= (int) $counts['attente'] ?></div></div>
  <div class="kpi tone-violet"><div class="kpi-top"><span class="kpi-label">Disponibles</span><span class="kpi-ico"><svg class="ico"><use href="#i-sparkle"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $counts['dispo'] ?>"><?= (int) $counts['dispo'] ?></div></div>
</div>
<div class="card">
  <div class="toolbar">
    <div class="chip-row">
      <?php foreach (['' => 'Tous', 'attente' => 'À valider', 'actifs' => 'Actifs', 'suspendus' => 'Suspendus'] as $k => $l): ?>
        <a class="chip <?= $tab === $k ? 'active' : '' ?>" href="<?= e(url('admin_experts', array_filter(['tab' => $k]))) ?>"><?= e($l) ?><?php if ($k === 'attente' && $counts['attente']): ?> <span class="n"><?= (int) $counts['attente'] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </div>
    <form method="GET" action="<?= e(url('admin_experts')) ?>" class="chip-row"><input type="hidden" name="action" value="admin_experts"><?php if ($tab): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif; ?>
      <input type="search" name="q" class="select-sm" style="width:240px" placeholder="Nom, spécialité…" value="<?= e($q) ?>"><button class="btn btn-primary btn-sm" type="submit">Rechercher</button></form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Expert</th><th>Spécialité</th><th>Zone</th><th class="right">Consultations</th><th>Statut</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty-row">Aucun expert.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $nm = trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? '')) ?: $r['username']; $pending = $r['statut'] === 'suspendu' && $r['last_login_at'] === null; ?>
      <tr><td><div class="cell-user"><span class="av sm r-specialiste"><?= e(initial($nm)) ?></span><div><b><?= e($nm) ?></b><small><?= e($r['email']) ?></small></div></div></td>
        <td><?= e($r['specialite'] ?: 'Profil non renseigné') ?><?php if ($r['annees_experience'] !== null): ?><br><small class="muted"><?= (int) $r['annees_experience'] ?> an(s) d'expérience</small><?php endif; ?></td>
        <td><?= e($r['zone_gouvernorat'] ?: 'Toute la Tunisie') ?></td>
        <td class="right"><b><?= (int) $r['nb_repondues'] ?></b> / <?= (int) $r['nb_consult'] ?><br><small class="muted">répondues</small></td>
        <td><?php if ($pending): ?><span class="badge badge-gold">À valider</span><?php elseif ($r['statut'] === 'actif'): ?><span class="badge badge-ok">Actif</span><?php if ((int) $r['disponible'] === 1): ?> <span class="badge badge-info plain">Disponible</span><?php endif; ?><?php else: ?><span class="badge badge-warn">Suspendu</span><?php endif; ?></td>
        <td class="right actions">
          <?php if ($pending): ?>
            <form class="inline" method="POST" action="<?= e(url('admin_experts')) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="op" value="approve"><input type="hidden" name="tab" value="<?= e($tab) ?>">
              <button class="btn btn-primary btn-xs" type="submit"><svg class="ico xs"><use href="#i-check"/></svg>Valider</button></form>
          <?php endif; ?>
          <a class="btn btn-ghost btn-xs" href="<?= e(url('user_show', ['id' => $r['id']])) ?>">Fiche</a>
        </td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <p class="muted small" style="margin:14px 0 0">La suspension et la réactivation d'un compte se font depuis sa fiche (gestion des utilisateurs).</p>
</div>
