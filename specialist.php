<?php /** Attend : $stats, $profil */ ?>
<div class="stats-grid">
  <div class="stat accent-gold"><div class="label">Avis demandés</div><div class="value"><?= (int) $stats['attente'] ?></div></div>
  <div class="stat accent-green"><div class="label">Diagnostics traités par moi</div><div class="value"><?= (int) $stats['valides'] ?></div></div>
  <div class="stat accent-blue"><div class="label">Diagnostics (total)</div><div class="value"><?= (int) $stats['total'] ?></div></div>
  <div class="stat"><div class="label">Agriculteurs actifs</div><div class="value"><?= (int) $stats['agriculteurs'] ?></div></div>
  <div class="stat"><div class="label">Exploitations</div><div class="value"><?= (int) $stats['exploitations'] ?></div></div>
</div>
<?php if (!$profil): ?>
<div class="alert alert-info">Votre profil professionnel n'est pas encore renseigné : <a href="<?= e(url('specialist_profile')) ?>">complétez-le</a> pour apparaître dans l'annuaire des agriculteurs.</div>
<?php else: ?>
<p class="muted">Profil : <b><?= e($profil['specialite']) ?></b> · <?= e($profil['zone_gouvernorat'] ?: 'Toute la Tunisie') ?> · <?= (int) $profil['disponible'] === 1 ? 'disponible' : 'indisponible' ?> — <a href="<?= e(url('specialist_profile')) ?>">modifier</a> · <a href="<?= e(url('agri_data')) ?>">consulter les données agricoles</a></p>
<?php endif; ?>
<div class="card empty"><h3>Espace spécialiste</h3>
<p class="muted">Vous pouvez consulter les diagnostics, les valider ou les corriger et ajouter des conseils. Vous n'avez <b>aucun droit d'administration</b>.</p></div>
