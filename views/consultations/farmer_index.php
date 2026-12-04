<div class="toolbar">
  <div class="chip-row">
    <a class="chip <?= $statut === '' ? 'active' : '' ?>" href="<?= e(url('consultations')) ?>">Toutes <span class="n"><?= (int) array_sum($counts) ?></span></a>
    <?php foreach (['en_attente', 'en_cours', 'repondue', 'cloturee'] as $s): ?>
      <a class="chip <?= $statut === $s ? 'active' : '' ?>" href="<?= e(url('consultations', ['statut' => $s])) ?>"><?= e(consultation_statut_label($s)) ?> <span class="n"><?= (int) $counts[$s] ?></span></a>
    <?php endforeach; ?>
  </div>
  <a class="btn btn-primary btn-sm" href="<?= e(url('consultation_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvelle demande</a>
</div>
<div class="card">
  <?php if (!$rows): ?>
    <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-chat"/></svg></span><b>Aucune demande<?= $statut !== '' ? ' dans cette catégorie' : '' ?></b>Posez votre question à un expert : irrigation, maladie, sol, conduite de culture…
      <a class="btn btn-primary btn-sm" style="margin-top:10px" href="<?= e(url('consultation_create')) ?>">Demander un avis</a></div>
  <?php else: foreach ($rows as $c): ?>
    <a class="req <?= $c['priorite'] === 'urgente' ? 'urgent' : '' ?>" href="<?= e(url('consultation_show', ['id' => $c['id']])) ?>">
      <span class="kpi-ico" style="width:42px;height:42px"><svg class="ico"><use href="#i-chat"/></svg></span>
      <div class="r-main"><b><?= e($c['sujet']) ?></b>
        <div class="r-meta">
          <span><svg class="ico"><use href="#i-sparkle"/></svg><?= e(consultation_categories()[$c['categorie']] ?? $c['categorie']) ?></span>
          <?php if ($c['exploitation_nom']): ?><span><svg class="ico"><use href="#i-farm"/></svg><?= e($c['exploitation_nom']) ?></span><?php endif; ?>
          <span><svg class="ico"><use href="#i-expert"/></svg><?= e(trim(($c['sp_prenom'] ?? '') . ' ' . ($c['sp_nom'] ?? '')) ?: ($c['sp_username'] ?? 'Ouverte à tous les experts')) ?></span>
          <span><svg class="ico"><use href="#i-clock"/></svg><?= e(time_ago($c['created_at'])) ?></span>
        </div></div>
      <span class="badge badge-<?= e(consultation_statut_badge($c['statut'])) ?>"><?= e(consultation_statut_label($c['statut'])) ?></span>
    </a>
  <?php endforeach; endif; ?>
</div>
