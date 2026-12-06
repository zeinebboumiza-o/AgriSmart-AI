<?php $stkAlertAction = (($space ?? 'farmer') === 'admin') ? 'admin_stocks' : 'stocks'; ?>
<?php if ($nbRuptures > 0 || $nbFaibles > 0): ?>
<div class="stk-banner" role="status">
  <?php if ($nbRuptures > 0): ?>
    <div class="alert alert-error"><svg class="ico"><use href="#i-alert"/></svg><span><b>Rupture de stock :</b> <?= (int) $nbRuptures ?> intrant<?= $nbRuptures > 1 ? 's sont épuisés' : ' est épuisé' ?>.</span>
      <a href="<?= e(url($stkAlertAction, ['statut' => 'rupture'])) ?>">Voir</a></div>
  <?php endif; ?>
  <?php if ($nbFaibles > 0): ?>
    <div class="alert alert-warn"><svg class="ico"><use href="#i-alert"/></svg><span><b>Stock faible :</b> <?= (int) $nbFaibles ?> stock<?= $nbFaibles > 1 ? 's ont atteint' : ' a atteint' ?> leur seuil d'alerte.</span>
      <a href="<?= e(url($stkAlertAction, ['statut' => 'faible'])) ?>">Voir</a></div>
  <?php endif; ?>
</div>
<?php endif; ?>
