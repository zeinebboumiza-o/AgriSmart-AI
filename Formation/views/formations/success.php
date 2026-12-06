<?php
$n = $notifs;
$state = fn($c) => ($n[$c] ?? '') === 'envoye' ? ['ok', 'envoyé'] : ['warn', 'non envoyé pour le moment'];
[$eo, $et] = $state('email'); [$so, $st] = $state('sms');
?>
<div class="fm-success">
  <div class="fm-tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12.500 4.500 4.500L19 7.500"/></svg></div>
  <h1>Votre demande est bien enregistrée</h1>
  <p class="lead muted" style="font-size:17px">Merci ! Votre demande d'inscription à <b>« <?= e($f['titre']) ?> »</b> est en attente de validation par l'équipe AgriSmart AI.</p>
  <div class="fm-sent">
    <span class="badge badge-<?= $eo ?>"><svg class="ico xs"><use href="#i-mail"/></svg>E-mail : <?= $et ?></span>
    <span class="badge badge-<?= $so ?>"><svg class="ico xs"><use href="#i-phone"/></svg>SMS : <?= $st ?></span>
  </div>
  <?php if ($eo !== 'ok' || $so !== 'ok'): ?><p class="small muted">Si un message n'a pas pu partir, ce n'est pas grave : votre demande est bien enregistrée et son statut reste visible dans « Mes formations ».</p><?php endif; ?>
  <div class="fm-steps3">
    <div class="done"><svg class="ico"><use href="#i-check-circle"/></svg><b>Demande reçue</b><span>Enregistrée le <?= e(fm_date($f['insc_date'])) ?>.</span></div>
    <div><svg class="ico"><use href="#i-clock"/></svg><b>Étude de votre demande</b><span>Vous recevrez la décision par SMS et par e-mail.</span></div>
    <div><svg class="ico"><use href="#i-calendar"/></svg><b>Le jour J</b><span><?= e(fm_range($f['date_debut'], $f['date_fin'])) ?> · <?= e($f['lieu']) ?></span></div>
  </div>
  <a class="btn btn-primary btn-lg" href="<?= e(url('mes_formations')) ?>">Voir mes formations</a>
  <a class="btn btn-ghost btn-lg" href="<?= e(url('formations')) ?>">Continuer à explorer</a>
</div>
