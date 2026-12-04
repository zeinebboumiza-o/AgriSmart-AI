<div class="kpis stagger">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Conseils donnés</span><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $global['nb_conseils'] ?>"><?= (int) $global['nb_conseils'] ?></div><div class="kpi-foot"><?= (int) $global['nb_retours'] ?> retour(s) d'agriculteurs</div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Taux d'efficacité global</span><span class="kpi-ico"><svg class="ico"><use href="#i-star"/></svg></span></div><div class="kpi-value"><?= $global['taux'] === null ? 'n/d' : (int) $global['taux'] . '<small>%</small>' ?></div><div class="kpi-foot"><?= (int) $global['nb_efficaces'] ?> efficace(s) / <?= (int) $global['nb_appliques'] ?> appliqué(s)</div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Non appliqués</span><span class="kpi-ico"><svg class="ico"><use href="#i-x"/></svg></span></div><div class="kpi-value"><?= (int) $global['nb_retours'] - (int) $global['nb_appliques'] ?></div><div class="kpi-foot">exclus du calcul du taux</div></div>
  <div class="kpi tone-violet"><div class="kpi-top"><span class="kpi-label">Observations rouvertes</span><span class="kpi-ico"><svg class="ico"><use href="#i-alert"/></svg></span></div><div class="kpi-value"><?= (int) $global['nb_reouvertures'] ?></div><div class="kpi-foot">après un conseil inefficace</div></div>
</div>

<div class="dash">
  <section class="c-8 stack">
    <div class="card">
      <div class="card-head"><div><h2>Classement des experts</h2><p>Taux = conseils jugés efficaces / conseils appliqués par l'agriculteur.</p></div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Expert</th><th>Conseils</th><th>Retours</th><th>Efficaces</th><th>Inefficaces</th><th>Taux</th></tr></thead>
        <tbody>
        <?php if (!$parExpert): ?><tr><td colspan="6" class="empty-row">Aucun conseil pour l'instant.</td></tr><?php endif; ?>
        <?php foreach ($parExpert as $l): ?>
          <tr><td><b><?= e(full_name($l['prenom'], $l['nom'], $l['username'])) ?></b><br><small class="muted"><?= e($l['specialite'] ?: 'Expert agricole') ?></small></td>
            <td><?= (int) $l['nb_conseils'] ?></td><td><?= (int) $l['nb_retours'] ?></td><td><?= (int) $l['nb_efficaces'] ?></td><td><?= (int) $l['nb_inefficaces'] ?></td>
            <td><?php require __DIR__ . '/../conseils/_taux.php'; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Par type de conseil</h2></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Type</th><th>Donnés</th><th>Efficaces</th><th>Partiels</th><th>Inefficaces</th><th>Taux</th></tr></thead>
        <tbody>
        <?php foreach (Conseil::TYPES as $k => $lib): $l = $parType[$k] ?? null; ?>
          <tr><td><b><?= e($lib) ?></b></td>
            <?php if ($l): ?><td><?= (int) $l['nb_conseils'] ?></td><td><?= (int) $l['nb_efficaces'] ?></td><td><?= (int) $l['nb_partiels'] ?></td><td><?= (int) $l['nb_inefficaces'] ?></td><td><?php require __DIR__ . '/../conseils/_taux.php'; ?></td>
            <?php else: ?><td colspan="5" class="muted small">aucun conseil de ce type</td><?php endif; ?></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
  </section>
  <aside class="c-4 stack">
    <div class="card">
      <div class="card-head"><div><h2>Conseils éprouvés</h2><p>Au moins <?= (int) $seuil ?> retours efficaces pour un même type de conseil sur une même culture. Le badge apparaît sur les conseils concernés.</p></div></div>
      <?php if (!$eprouves): ?><div class="empty-state">Aucun conseil éprouvé pour l'instant.</div><?php endif; ?>
      <?php foreach ($eprouves as $p): ?>
        <div class="alert-card"><span class="ac-ico" style="background:var(--gold-100);color:#87590a"><svg class="ico"><use href="#i-star"/></svg></span>
          <div><b><?= e(conseil_type_label($p['type_conseil'])) ?> · <?= e($p['culture']) ?></b><span><?= (int) $p['nb_efficaces'] ?> retours efficaces</span></div></div>
      <?php endforeach; ?>
    </div>
  </aside>
</div>
