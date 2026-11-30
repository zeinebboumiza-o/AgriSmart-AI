<?php
/** Pagination (affichage seul). Attend : $page, $pages, $total, $action, $query (filtres actuels). */
if ($pages <= 1) { return; }
$win = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], fn($p) => $p >= 1 && $p <= $pages));
sort($win);
?>
<nav class="pagination" aria-label="Pagination">
  <?php if ($page > 1): ?><a href="<?= e(list_url($action, $query, ['page' => $page - 1])) ?>" rel="prev">‹ Précédent</a><?php endif; ?>
  <?php $prev = 0; foreach ($win as $p): ?>
    <?php if ($p - $prev > 1): ?><span class="gap">…</span><?php endif; ?>
    <?php if ($p === $page): ?><span class="current" aria-current="page"><?= (int) $p ?></span>
    <?php else: ?><a href="<?= e(list_url($action, $query, ['page' => $p])) ?>"><?= (int) $p ?></a><?php endif; ?>
  <?php $prev = $p; endforeach; ?>
  <?php if ($page < $pages): ?><a href="<?= e(list_url($action, $query, ['page' => $page + 1])) ?>" rel="next">Suivant ›</a><?php endif; ?>
</nav>
