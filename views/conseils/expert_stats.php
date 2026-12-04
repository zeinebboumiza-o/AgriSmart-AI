<div class="kpis stagger">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Conseils donnés</span><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $global['nb_conseils'] ?>"><?= (int) $global['nb_conseils'] ?></div><div class="kpi-foot"><?= (int) $global['nb_retours'] ?> retour(s) reçu(s)</div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Taux d'efficacité</span><span class="kpi-ico"><svg class="ico"><use href="#i-star"/></svg></span></div><div class="kpi-value"><?= $global['taux'] === null ? 'n/d' : (int) $global['taux'] . '<small>%</small>' ?></div><div class="kpi-foot">efficaces / conseils appliqués</div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Partiellement efficaces</span><span class="kpi-ico"><svg class="ico"><use href="#i-drop"/></svg></span></div><div class="kpi-value"><?= (int) $global['nb_partiels'] ?></div></div>
  <div class="kpi tone-violet"><div class="kpi-top"><span class="kpi-label">Observations rouvertes</span><span class="kpi-ico"><svg class="ico"><use href="#i-alert"/></svg></span></div><div class="kpi-value"><?= (int) $global['nb_reouvertures'] ?></div><div class="kpi-foot">après un conseil inefficace</div></div>
</div>

<div class="dash">
  <section class="c-8 stack">
    <div class="card">
      <div class="card-head"><div><h2>Par type de conseil</h2><p>Le taux ne compte que les conseils effectivement appliqués.</p></div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Type</th><th>Donnés</th><th>Efficaces</th><th>Partiels</th><th>Inefficaces</th><th>Taux</th></tr></thead>
        <tbody>
        <?php foreach (Conseil::TYPES as $k => $lib): $l = $parType[$k] ?? null; ?>
          <tr><td><b><?= e($lib) ?></b></td>
            <?php if ($l): ?><td><?= (int) $l['nb_conseils'] ?></td><td><?= (int) $l['nb_efficaces'] ?></td><td><?= (int) $l['nb_partiels'] ?></td><td><?= (int) $l['nb_inefficaces'] ?></td><td><?php require __DIR__ . '/_taux.php'; ?></td>
            <?php else: ?><td colspan="5" class="muted small">aucun conseil de ce type</td><?php endif; ?></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
  </section>
  <aside class="c-4 stack">
    <div class="card">
      <div class="card-head"><div><h2>Mes conseils éprouvés</h2><p>Au moins <?= (int) $seuil ?> retours efficaces pour un même type sur une même culture.</p></div></div>
      <?php if (!$eprouves): ?><div class="empty-state">Pas encore de conseil éprouvé.</div><?php endif; ?>
      <?php foreach ($eprouves as $p): ?>
        <div class="alert-card"><span class="ac-ico" style="background:var(--gold-100);color:#87590a"><svg class="ico"><use href="#i-star"/></svg></span>
          <div><b><?= e(conseil_type_label($p['type_conseil'])) ?> · <?= e($p['culture']) ?></b><span><?= (int) $p['nb_efficaces'] ?> retours efficaces</span></div></div>
      <?php endforeach; ?>
    </div>
    <div class="card">
      <div class="card-head"><h2>Derniers retours</h2></div>
      <?php if (!$derniersRetours): ?><div class="empty-state">Aucun retour pour l'instant.</div><?php endif; ?>
      <?php foreach ($derniersRetours as $r): ?>
        <div class="alert-card"><div style="flex:1;min-width:0"><b><?= e(conseil_type_label($r['type_conseil'])) ?> · <?= e($r['culture']) ?></b>
          <span><?= e(time_ago($r['date_retour'])) ?><?= $r['commentaire_retour'] ? ' · « ' . e($r['commentaire_retour']) . ' »' : '' ?></span>
          <div class="chip-row" style="margin-top:8px;align-items:center">
            <?php if ((int) $r['applique'] === 1): ?><span class="badge badge-<?= e(efficacite_badge($r['efficacite'])) ?>"><?= e(Conseil::EFFICACITES[$r['efficacite']]) ?></span>
            <?php else: ?><span class="badge badge-mute">Non appliqué</span><?php endif; ?>
            <a class="small" href="<?= e(url('expert_observation', ['id' => $r['observation_id']])) ?>">Voir l'observation ›</a></div></div></div>
      <?php endforeach; ?>
    </div>
  </aside>
</div>
