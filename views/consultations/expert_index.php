<div class="toolbar">
  <div class="chip-row">
    <a class="chip <?= $tab === 'toutes' ? 'active' : '' ?>" href="<?= e(url('expert_requests')) ?>">À traiter</a>
    <a class="chip <?= $tab === 'ouvertes' ? 'active' : '' ?>" href="<?= e(url('expert_requests', ['tab' => 'ouvertes'])) ?>">Nouvelles <span class="n"><?= (int) $counts['ouvertes'] ?></span></a>
    <a class="chip <?= $tab === 'miennes' ? 'active' : '' ?>" href="<?= e(url('expert_requests', ['tab' => 'miennes'])) ?>">Mes demandes <span class="n"><?= (int) $counts['miennes'] ?></span></a>
    <a class="chip" href="<?= e(url('expert_history')) ?>"><svg class="ico xs"><use href="#i-history"/></svg>Historique</a>
  </div>
  <form method="GET" action="<?= e(url('expert_requests')) ?>" class="chip-row">
    <input type="hidden" name="action" value="expert_requests"><?php if ($tab !== 'toutes'): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif; ?>
    <select name="categorie" class="select-sm" aria-label="Thème"><option value="">Tous les thèmes</option><?php foreach (consultation_categories() as $k => $l): ?><option value="<?= e($k) ?>" <?= $categorie === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <input type="search" name="q" class="select-sm" style="width:220px" maxlength="100" placeholder="Rechercher…" value="<?= e($q) ?>">
    <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
  </form>
</div>
<div class="card">
  <p class="muted small" style="margin-top:0"><b><?= (int) $total ?></b> demande<?= $total > 1 ? 's' : '' ?></p>
  <?php if (!$rows): ?>
    <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-check-circle"/></svg></span><b>Aucune demande</b>Rien à traiter pour le moment.</div>
  <?php else: foreach ($rows as $r): $nm = trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? '')) ?: $r['username']; ?>
    <a class="req <?= $r['priorite'] === 'urgente' ? 'urgent' : '' ?>" href="<?= e(url('expert_request', ['id' => $r['id']])) ?>">
      <span class="av"><?= e(initial($nm)) ?></span>
      <div class="r-main"><b><?= e($r['sujet']) ?></b>
        <div class="r-meta"><span><svg class="ico"><use href="#i-user"/></svg><?= e($nm) ?></span><span><svg class="ico"><use href="#i-sparkle"/></svg><?= e(consultation_categories()[$r['categorie']] ?? '') ?></span>
          <?php if ($r['exploitation_nom']): ?><span><svg class="ico"><use href="#i-farm"/></svg><?= e($r['exploitation_nom']) ?> · <?= e(num_fr($r['superficie_ha'], 1)) ?> ha</span><?php endif; ?>
          <span><svg class="ico"><use href="#i-pin"/></svg><?= e($r['gouvernorat'] ?: '—') ?></span><span><svg class="ico"><use href="#i-clock"/></svg><?= e(time_ago($r['created_at'])) ?></span></div></div>
      <div style="display:grid;gap:6px;justify-items:end"><span class="badge badge-<?= e(consultation_statut_badge($r['statut'])) ?>"><?= e(consultation_statut_label($r['statut'])) ?></span>
        <?php if ($r['priorite'] === 'urgente'): ?><span class="badge badge-danger">Urgent</span><?php endif; ?><?php if (!$r['specialiste_id']): ?><span class="badge badge-mute plain">Ouverte</span><?php endif; ?></div>
    </a>
  <?php endforeach; endif; ?>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span><?php $action = 'expert_requests'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
