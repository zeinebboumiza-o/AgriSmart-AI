<div class="kpis stagger" style="grid-template-columns:repeat(3,1fr)">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Interventions</span><span class="kpi-ico"><svg class="ico"><use href="#i-send"/></svg></span></div><div class="kpi-value" data-count="<?= count($rows) ?>"><?= count($rows) ?></div><div class="kpi-foot">réponses envoyées</div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Agriculteurs accompagnés</span><span class="kpi-ico"><svg class="ico"><use href="#i-users"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $farmers ?>"><?= (int) $farmers ?></div><div class="kpi-foot">distincts</div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Thème principal</span><span class="kpi-ico"><svg class="ico"><use href="#i-sparkle"/></svg></span></div><div class="kpi-value" style="font-size:20px"><?= $byCat ? e(consultation_categories()[array_search(max($byCat), $byCat, true)] ?? '—') : '—' ?></div><div class="kpi-foot">le plus traité</div></div>
</div>
<div class="card">
  <div class="card-head"><div><h2>Historique de mes interventions</h2><p>Demandes répondues et clôturées</p></div></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Demande</th><th>Agriculteur</th><th>Thème</th><th>Répondue</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty-row">Aucune intervention pour le moment.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $nm = trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? '')) ?: $r['username']; ?>
      <tr><td><b><?= e($r['sujet']) ?></b><?php if ($r['exploitation_nom']): ?><br><small class="muted"><?= e($r['exploitation_nom']) ?></small><?php endif; ?></td>
        <td><div class="cell-user"><span class="av sm"><?= e(initial($nm)) ?></span><div><b><?= e($nm) ?></b><small><?= e($r['gouvernorat'] ?: '—') ?></small></div></div></td>
        <td><?= e(consultation_categories()[$r['categorie']] ?? '') ?></td>
        <td class="muted small"><?= e($r['repondue_le'] ? date('d/m/Y', strtotime($r['repondue_le'])) : '—') ?></td>
        <td><span class="badge badge-<?= e(consultation_statut_badge($r['statut'])) ?>"><?= e(consultation_statut_label($r['statut'])) ?></span></td>
        <td class="right"><a class="btn btn-ghost btn-xs" href="<?= e(url('expert_request', ['id' => $r['id']])) ?>">Ouvrir</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
