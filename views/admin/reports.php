<?php
$roleData = []; foreach ($roles as $r => $n) { $roleData[role_label($r)] = (int) $n; }
$catData = []; foreach ($consCat as $c => $n) { $catData[consultation_categories()[$c] ?? $c] = (int) $n; }
$actData = []; foreach ($actions as $a => $n) { $actData[ucfirst(audit_label($a)[0])] = (int) $n; } ?>
<div class="kpis stagger">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Comptes</span><span class="kpi-ico"><svg class="ico"><use href="#i-users"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $kpi['users'] ?>"><?= (int) $kpi['users'] ?></div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Hectares enregistrés</span><span class="kpi-ico"><svg class="ico"><use href="#i-field"/></svg></span></div><div class="kpi-value"><span data-count="<?= e((string) round($kpi['surface'], 1)) ?>" data-dec="1"><?= e(num_fr($kpi['surface'], 1)) ?></span><small>ha</small></div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Connexions (30 j)</span><span class="kpi-ico"><svg class="ico"><use href="#i-user"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $kpi['logins30'] ?>"><?= (int) $kpi['logins30'] ?></div></div>
  <div class="kpi tone-violet"><div class="kpi-top"><span class="kpi-label">Consultations</span><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $kpi['consult'] ?>"><?= (int) $kpi['consult'] ?></div></div>
</div>
<div class="dash">
  <section class="card c-8"><div class="card-head"><div><h2>Inscriptions par mois</h2><p>12 derniers mois</p></div><?php $s1 = [['name' => 'Agriculteurs', 'color' => '#245a33', 'values' => $regAgri], ['name' => 'Experts', 'color' => '#3a9bd1', 'values' => $regSpec]]; ?><?= chart_legend($s1) ?></div><?= chart_line($months, $s1, 250) ?></section>
  <section class="card c-4"><div class="card-head"><div><h2>Répartition des comptes</h2><p>Par rôle</p></div></div><?= chart_donut($roleData, ['#245a33', '#3a9bd1', '#7c6fd6'], 'comptes') ?></section>
  <section class="card c-6"><div class="card-head"><div><h2>Connexions & demandes</h2><p>12 derniers mois</p></div><?php $s2 = [['name' => 'Connexions', 'color' => '#e6a91f', 'values' => $logins], ['name' => 'Demandes d\'avis', 'color' => '#7cb342', 'values' => $cons]]; ?><?= chart_legend($s2) ?></div><?= chart_line($months, $s2, 230) ?></section>
  <section class="card c-6"><div class="card-head"><div><h2>Surface par gouvernorat</h2><p>Hectares déclarés</p></div></div><?= $surfGov ? chart_hbars(array_map('floatval', $surfGov), 'ha', 'water') : '<div class="empty-state">Aucune exploitation.</div>' ?></section>
  <section class="card c-4"><div class="card-head"><div><h2>Consultations par thème</h2></div></div><?= $catData ? chart_donut($catData, null, 'demandes') : '<div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-pie"/></svg></span><b>Pas encore de consultation</b></div>' ?></section>
  <section class="card c-8"><div class="card-head"><div><h2>Actions les plus fréquentes</h2><p>Journal d'audit</p></div></div><?= $actData ? chart_hbars($actData, '', 'gold') : '<div class="empty-state">Journal vide.</div>' ?></section>
  <section class="card c-12"><div class="card-head"><div><h2>Journal des dernières actions</h2><p>15 entrées les plus récentes</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Cible</th><th>Adresse IP</th></tr></thead><tbody>
    <?php if (!$audit): ?><tr><td colspan="5" class="empty-row">Journal vide.</td></tr><?php endif; ?>
    <?php foreach ($audit as $a): [$lbl, $ic] = audit_label($a['action']); ?><tr><td class="muted small"><?= e(date('d/m/Y H:i', strtotime($a['created_at']))) ?></td><td><?= e($a['username'] ?: 'Visiteur') ?></td><td><span class="cell-user"><svg class="ico sm" style="color:var(--forest-600)"><use href="#i-<?= e($ic) ?>"/></svg><?= e(ucfirst($lbl)) ?></span></td><td><?= e($a['cible'] ?? '') ?></td><td class="muted small"><?= e($a['ip'] ?? '') ?></td></tr><?php endforeach; ?>
    </tbody></table></div></section>
</div>
