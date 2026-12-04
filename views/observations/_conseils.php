<?php
$me = (int) ($_SESSION['user_id'] ?? 0);
?>
<div class="card">
  <div class="card-head"><div><h2>Conseils (<?= count($conseils) ?>)</h2>
    <p><?= $mode === 'farmer' ? 'Réponses des experts à votre observation.' : 'Conseils donnés par les experts sur cette observation.' ?></p></div></div>
  <?php if (!$conseils): ?>
    <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-chat"/></svg></span><b>Aucun conseil pour l'instant</b>
      <?= $mode === 'farmer' ? 'Les experts ont été informés : vous serez notifié dès qu\'un conseil arrive.' : 'Cette observation attend son premier conseil.' ?></div>
  <?php endif; ?>
  <?php foreach ($conseils as $c):
      $expert = full_name($c['expert_prenom'], $c['expert_nom'], $c['expert_username']);
      $eprouve = isset($eprouves[$c['type_conseil'] . '|' . $c['culture_id']]);
      $aRetour = $c['date_retour'] !== null;
      $retourDes = strtotime($c['date_conseil']) + ($delaiRetour ?? 3) * 86400; ?>
    <article class="conseil">
      <div class="conseil-head">
        <div><b><?= e($expert) ?><?= (int) $c['user_id'] === $me ? ' (vous)' : '' ?></b>
          <small><?= e(($c['auteur_role'] ?? '') === 'admin' ? 'Administration' : ($c['specialite'] ?: 'Expert agricole')) ?> · <?= e(date('d/m/Y H:i', strtotime($c['date_conseil']))) ?></small></div>
        <div class="chip-row">
          <span class="badge badge-info plain"><?= e(conseil_type_label($c['type_conseil'])) ?></span>
          <?php if ($eprouve): ?><span class="badge badge-gold" title="Ce type de conseil a été efficace au moins 3 fois sur cette culture"><svg class="ico xs"><use href="#i-star"/></svg>Conseil éprouvé</span><?php endif; ?>
          <?php if ($mode === 'farmer' && isset($taux[(int) $c['user_id']])): $t = $taux[(int) $c['user_id']]; ?>
            <span class="badge badge-mute plain" title="Conseils jugés efficaces / conseils appliqués"><?= $t['taux'] === null ? 'Expert sans retour encore' : 'Efficacité de l\'expert : ' . (int) $t['taux'] . ' % (' . (int) $t['nb'] . ' retour' . ($t['nb'] > 1 ? 's' : '') . ')' ?></span>
          <?php endif; ?>
        </div>
      </div>
      <div class="conseil-body"><?= e($c['contenu']) ?></div>

      <?php if ($aRetour): ?>
        <div class="conseil-retour">
          <b>Retour de l'agriculteur</b> (<?= e(date('d/m/Y', strtotime($c['date_retour']))) ?>) :
          <?php if ((int) $c['applique'] === 1): ?>
            <span class="badge badge-<?= e(efficacite_badge($c['efficacite'])) ?>"><?= e(Conseil::EFFICACITES[$c['efficacite']] ?? $c['efficacite']) ?></span>
          <?php else: ?><span class="badge badge-mute">Non appliqué</span><?php endif; ?>
          <?php if ($c['commentaire_retour']): ?><div style="margin-top:6px">« <?= e($c['commentaire_retour']) ?> »</div><?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($mode === 'farmer' && !$aRetour): ?>
        <?php if (time() < $retourDes): ?>
          <p class="hint">Vous pourrez indiquer si ce conseil a fonctionné à partir du <?= e(date('d/m/Y à H:i', $retourDes)) ?> (le temps de l'appliquer).</p>
        <?php else: ?>
          <form class="retour-form" method="POST" action="<?= e(url('conseil_retour')) ?>" data-retour novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <div class="field"><b>Ce conseil a-t-il fonctionné ?</b>
            <div class="radio-row">
              <label class="check"><input type="radio" name="applique" value="1"> Je l'ai appliqué</label>
              <label class="check"><input type="radio" name="applique" value="0"> Je ne l'ai pas appliqué</label>
            </div></div>
            <div class="if-applique">
              <label for="eff-<?= (int) $c['id'] ?>">Résultat *</label>
              <select id="eff-<?= (int) $c['id'] ?>" name="efficacite"><option value="">-- Choisir --</option>
                <?php foreach (Conseil::EFFICACITES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
            </div>
            <div class="field"><label for="com-<?= (int) $c['id'] ?>">Commentaire <span class="muted small">(obligatoire si inefficace)</span></label>
            <textarea id="com-<?= (int) $c['id'] ?>" name="commentaire_retour" rows="2" maxlength="500" data-counter placeholder="Ce que vous avez observé après l'application…"></textarea></div>
            <div class="form-actions" style="margin-top:12px"><button class="btn btn-primary btn-sm" type="submit">Envoyer mon retour</button></div>
          </form>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($mode === 'expert' && (int) $c['user_id'] === $me && !$aRetour): ?>
        <div class="conseil-actions">
          <a class="btn btn-outline btn-xs" href="<?= e(url('conseil_edit', ['id' => $c['id']])) ?>">Modifier</a>
          <form class="inline" method="POST" action="<?= e(url('conseil_delete')) ?>" data-confirm="Supprimer ce conseil ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn btn-danger btn-xs" type="submit">Supprimer</button></form>
        </div>
      <?php endif; ?>

      <?php if ($mode === 'admin'): ?>
        <div class="conseil-actions">
          <?php if (!$aRetour): ?><a class="btn btn-outline btn-xs" href="<?= e(url('admin_conseil_edit', ['id' => $c['id']])) ?>">Modifier</a><?php endif; ?>
          <form class="inline" method="POST" action="<?= e(url('admin_conseil_delete')) ?>" data-confirm="Supprimer définitivement ce conseil ? L'expert sera notifié.">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn btn-danger btn-xs" type="submit">Supprimer (modération)</button></form>
        </div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
