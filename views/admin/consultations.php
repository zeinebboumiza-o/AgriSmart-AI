<div class="kpis stagger">
  <a class="kpi tone-gold" href="<?= e(url('admin_consultations', ['statut' => 'en_attente'])) ?>"><div class="kpi-top"><span class="kpi-label">En attente</span><span class="kpi-ico"><svg class="ico"><use href="#i-clock"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $counts['en_attente'] ?>"><?= (int) $counts['en_attente'] ?></div></a>
  <a class="kpi tone-water" href="<?= e(url('admin_consultations', ['statut' => 'en_cours'])) ?>"><div class="kpi-top"><span class="kpi-label">En cours</span><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $counts['en_cours'] ?>"><?= (int) $counts['en_cours'] ?></div></a>
  <a class="kpi" href="<?= e(url('admin_consultations', ['statut' => 'repondue'])) ?>"><div class="kpi-top"><span class="kpi-label">Répondues</span><span class="kpi-ico"><svg class="ico"><use href="#i-send"/></svg></span></div><div class="kpi-value" data-count="<?= (int) ($counts['repondue'] + $counts['cloturee']) ?>"><?= (int) ($counts['repondue'] + $counts['cloturee']) ?></div><div class="kpi-foot"><?= (int) $counts['cloturee'] ?> clôturée(s)</div></a>
  <div class="kpi tone-violet"><div class="kpi-top"><span class="kpi-label">Délai moyen de réponse</span><span class="kpi-ico"><svg class="ico"><use href="#i-history"/></svg></span></div><div class="kpi-value"><?= $avgDelay === null ? 'n/d' : e(num_fr($avgDelay, 1)) . '<small>h</small>' ?></div></div>
</div>
<div class="card">
  <form class="filter-row" method="GET" action="<?= e(url('admin_consultations')) ?>" style="margin-bottom:18px">
    <input type="hidden" name="action" value="admin_consultations">
    <div class="grow"><label for="q">Sujet</label><input type="search" id="q" name="q" maxlength="100" value="<?= e($q) ?>" placeholder="Rechercher…"></div>
    <div><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option><?php foreach (['en_attente', 'en_cours', 'repondue', 'cloturee'] as $s): ?><option value="<?= e($s) ?>" <?= $statut === $s ? 'selected' : '' ?>><?= e(consultation_statut_label($s)) ?></option><?php endforeach; ?></select></div>
    <div><label for="categorie">Thème</label><select id="categorie" name="categorie"><option value="">Tous</option><?php foreach (consultation_categories() as $k => $l): ?><option value="<?= e($k) ?>" <?= $categorie === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary btn-sm" type="submit">Filtrer</button><a class="btn btn-ghost btn-sm" href="<?= e(url('admin_consultations')) ?>">Réinitialiser</a>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Demande</th><th>Agriculteur</th><th>Expert</th><th>Statut</th><th>Créée</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty-row">Aucune consultation.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $a = trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? '')) ?: $r['username']; $s = trim(($r['sp_prenom'] ?? '') . ' ' . ($r['sp_nom'] ?? '')) ?: ($r['sp_username'] ?? ''); ?>
      <tr><td class="muted">#<?= (int) $r['id'] ?></td><td><b><?= e($r['sujet']) ?></b><br><small class="muted"><?= e(consultation_categories()[$r['categorie']] ?? '') ?></small><?= $r['priorite'] === 'urgente' ? ' <span class="badge badge-danger">Urgent</span>' : '' ?></td>
        <td><?= e($a) ?></td><td><?= $s !== '' ? e($s) : '<span class="muted">Non attribuée</span>' ?></td>
        <td><span class="badge badge-<?= e(consultation_statut_badge($r['statut'])) ?>"><?= e(consultation_statut_label($r['statut'])) ?></span></td>
        <td class="muted small"><?= e(time_ago($r['created_at'])) ?></td>
        <td class="right"><a class="btn btn-ghost btn-xs" href="<?= e(url('admin_consultation', ['id' => $r['id']])) ?>">Superviser</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <div class="table-foot"><span class="muted small"><?= (int) $total ?> demande(s) · page <?= (int) $page ?> / <?= (int) $pages ?></span><?php $action = 'admin_consultations'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
