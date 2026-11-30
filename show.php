<?php
/** Attend : $target, $nbExploitations, $history, $isLastAdmin, $me, $csrfToken */
$self = $target->getId() === $me;
?>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('users')) ?>">‹ Retour à la liste</a>
  <div class="actions">
    <a class="btn btn-primary btn-sm" href="<?= e(url('user_edit', ['id' => $target->getId()])) ?>">Modifier</a>
    <?php if (!$self): ?>
    <form class="inline" method="POST" action="<?= e(url('user_toggle')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $target->getId() ?>"><input type="hidden" name="back" value="show">
      <button class="btn btn-outline btn-sm" type="submit"><?= $target->isActive() ? 'Désactiver le compte' : 'Activer le compte' ?></button>
    </form>
    <form class="inline" method="POST" action="<?= e(url('user_delete')) ?>" data-confirm="Supprimer définitivement « <?= e($target->getUsername()) ?> » et toutes ses données ?">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $target->getId() ?>">
      <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php if ($isLastAdmin): ?><div class="alert alert-info">Dernier administrateur actif : il ne peut être ni désactivé, ni supprimé, ni rétrogradé.</div><?php endif; ?>
<div class="two-col">
  <div class="card profile-head">
    <div class="avatar"><?= e(strtoupper(substr($target->getUsername(), 0, 1))) ?></div>
    <h2><?= e($target->getFullName()) ?></h2>
    <p><span class="badge badge-<?= e($target->getRole()) ?>"><?= e(role_label($target->getRole())) ?></span>
       <span class="badge badge-<?= $target->isActive() ? 'ok' : 'warn' ?>"><?= e(statut_label($target->getStatut())) ?></span></p>
    <table class="kv">
      <tr><th>ID</th><td><?= (int) $target->getId() ?></td></tr>
      <tr><th>Utilisateur</th><td><?= e($target->getUsername()) ?></td></tr>
      <tr><th>E-mail</th><td><?= e($target->getEmail()) ?></td></tr>
      <tr><th>Téléphone</th><td><?= e($target->getTelephone() ?: '—') ?></td></tr>
      <tr><th>Gouvernorat</th><td><?= e($target->getGouvernorat() ?: '—') ?></td></tr>
      <tr><th>Langue</th><td><?= e(lang_label($target->getLangue())) ?></td></tr>
      <tr><th>Inscrit le</th><td><?= e($target->getCreatedAt()) ?></td></tr>
      <tr><th>Dernière connexion</th><td><?= e($target->getLastLoginAt() ?: 'Jamais') ?></td></tr>
      <tr><th>Exploitations</th><td><?= (int) $nbExploitations ?></td></tr>
    </table>
  </div>
  <div class="card"><h2>Dernières actions de ce compte</h2>
    <?php if ($history): ?>
    <div class="table-wrap"><table><thead><tr><th>Date</th><th>Action</th><th>Détail</th><th>IP</th></tr></thead><tbody>
      <?php foreach ($history as $h): ?><tr><td><?= e($h['created_at']) ?></td><td><?= e($h['action']) ?></td><td><?= e($h['cible'] ?? '') ?></td><td><?= e($h['ip'] ?? '') ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><p class="muted">Aucune action enregistrée.</p><?php endif; ?>
  </div>
</div>
