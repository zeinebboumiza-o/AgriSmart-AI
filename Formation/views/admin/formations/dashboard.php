<?php
$periodAction = 'admin_formations';
$kp = [
  ['Formations', $k['formations'], 'cap', '', 'au programme sur la période', null],
  ['Formations publiées', $k['publiees'], 'check-circle', '', 'visibles dans le catalogue', $k['formations'] ? $k['publiees'] / $k['formations'] * 100 : 0],
  ['Formations terminées', $k['terminees'], 'history', 't-violet', 'sessions déjà dispensées', null],
  ['Inscriptions', $k['inscriptions'], 'users', 't-water', 'dont ' . $k['annulees'] . ' annulée' . ($k['annulees'] > 1 ? 's' : ''), null],
  ['En attente', $k['attente'], 'clock', 't-gold', 'à traiter', $k['inscriptions'] ? $k['attente'] / $k['inscriptions'] * 100 : 0],
  ['Confirmées', $k['confirmees'], 'check', '', 'places réservées', $k['inscriptions'] ? $k['confirmees'] / $k['inscriptions'] * 100 : 0],
  ['Refusées', $k['refusees'], 'x', 't-red', 'demandes non retenues', $k['inscriptions'] ? $k['refusees'] / $k['inscriptions'] * 100 : 0],
  ['Participants', $k['participants'], 'user', 't-violet', 'agriculteurs confirmés (distincts)', null],
  ['Taux moyen de remplissage', $k['remplissage'], 'target', 't-gold', 'places occupées / capacité', $k['remplissage']],
];
?>
<div class="toolbar">
  <p class="muted">Pilotez vos formations : demande, remplissage et performance. Toutes les valeurs proviennent de la base de données.</p>
  <div class="fm-actions">
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin_formations_export', ['type' => 'formations'] + $exportQuery)) ?>"><svg class="ico sm"><use href="#i-download"/></svg>Rapport par formation (CSV)</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin_formations_export', ['type' => 'periode'] + $exportQuery)) ?>"><svg class="ico sm"><use href="#i-download"/></svg>Rapport par période (CSV)</a>
    <a class="btn btn-primary btn-sm" href="<?= e(url('admin_formation_create')) ?>"><svg class="ico sm"><use href="#i-plus"/></svg>Nouvelle formation</a>
  </div>
</div>

<?php require __DIR__ . '/_period.php'; ?>
<p class="fm-scope">Période : <b><?= e($per['label']) ?></b>. Les inscriptions sont comptées selon leur date de dépôt, les formations selon leur date de début. Places occupées = demandes en attente + confirmées.</p>

<div class="fm-kpis">
  <?php foreach ($kp as [$lbl, $val, $ico, $tone, $sub, $bar]): ?>
    <div class="fm-kpi <?= e($tone) ?>">
      <div class="top"><span class="lbl"><?= e($lbl) ?></span><span class="ic"><svg class="ico"><use href="#i-<?= e($ico) ?>"/></svg></span></div>
      <?php if ($val === null): ?><div class="val">—</div><div class="sub">Pas de formation publiée sur la période</div>
      <?php else: ?><div class="val"><span data-count="<?= e($val) ?>" data-dec="<?= $lbl === 'Taux moyen de remplissage' ? 1 : 0 ?>"><?= e($val) ?></span><?= $lbl === 'Taux moyen de remplissage' ? '<small>%</small>' : '' ?></div>
        <div class="sub"><?= e($sub) ?></div>
        <?php if ($bar !== null): ?><div class="bar"><i style="--w:<?= (int) round(min(100, $bar)) ?>%"></i></div><?php endif; ?><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php
$cc = function (string $id, string $cls, string $title, string $sub, string $type, array $data, bool $empty, string $h = '') use ($per) { ?>
  <section class="fm-cc <?= $cls ?> <?= $empty ? 'is-empty' : '' ?>" aria-label="<?= e($title) ?>">
    <h3><?= e($title) ?></h3><p><?= e($sub) ?></p>
    <div class="cv <?= $h ?>"><canvas id="<?= e($id) ?>" data-chart="<?= e($type) ?>" data-json="<?= e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS)) ?>" role="img" aria-label="<?= e($title) ?>"></canvas>
      <div class="cv-empty">Aucune donnée sur cette période.</div></div>
  </section>
<?php };
?>
<div class="fm-charts">
  <?php
  $cc('ch-evol', 'c-8', 'Évolution des inscriptions', 'Nombre de demandes déposées par ' . ($charts['evolution']['granularite'] === 'jour' ? 'jour' : 'mois') . ' (total et confirmées).', 'line', $charts['evolution'], !array_sum($charts['evolution']['total']));
  $cc('ch-stat', 'c-4', 'Statuts des inscriptions', 'Répartition des demandes reçues.', 'doughnut', $charts['statuts'], !array_sum($charts['statuts']['values']));
  $cc('ch-pop', 'c-6', 'Popularité des formations', 'Demandes par formation (hors annulations).', 'bar', $charts['popularite'], !$charts['popularite']['values']);
  $cc('ch-geo', 'c-6', 'Répartition géographique', 'Inscriptions par gouvernorat de l\'agriculteur.', 'hbar', $charts['geo'], !$charts['geo']['values']);
  $cc('ch-fill', 'c-7', 'Taux de remplissage', 'Places confirmées, en attente et libres par rapport à la capacité maximale.', 'stack', $charts['remplissage'], !$charts['remplissage']['labels'], 'tall');
  $cc('ch-dom', 'c-5', 'Domaines agricoles', 'Catégories de formations les plus demandées (hors annulations).', 'polar', $charts['domaines'], !$charts['domaines']['values'], 'tall');
  ?>
</div>

<section class="fm-insights" aria-labelledby="fm-ins-h">
  <h2 id="fm-ins-h">Analyse &amp; Performance des formations</h2>
  <p>Constats et recommandations générés à partir des chiffres réels de la période « <?= e(mb_strtolower($per['label'])) ?> ».</p>
  <div class="fm-ins-grid">
    <?php foreach ($insights as $i): ?>
      <div class="fm-ins <?= e($i['tone']) ?>">
        <div class="h"><svg class="ico"><use href="#i-<?= e($i['icon']) ?>"/></svg><?= e($i['titre']) ?></div>
        <p><?= e($i['texte']) ?></p>
        <?php if (!empty($i['lien'])): ?><a href="<?= e(url($i['lien'][0], $i['lien'][1])) ?>"><?= e($i['lien'][2]) ?> →</a><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<script src="<?= e(asset('js/vendor/chart.umd.js')) ?>"></script>
<script src="<?= e(asset('js/formations-charts.js')) ?>"></script>
