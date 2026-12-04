<?php
if ($l['taux'] === null): ?>
  <span class="muted small">pas encore de retour</span>
<?php else: ?>
  <div class="rate" title="<?= (int) $l['nb_efficaces'] ?> efficace(s) sur <?= (int) $l['nb_appliques'] ?> conseil(s) appliqué(s)">
    <div class="rate-bar"><span style="width:<?= (int) $l['taux'] ?>%"></span></div><b><?= (int) $l['taux'] ?> %</b>
  </div>
<?php endif; ?>
