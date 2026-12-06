<?php
$stkIsAdmin = ($space ?? 'farmer') === 'admin';
$stkTabs = $stkIsAdmin
    ? [
        ['dashboard', 'admin_stocks_dashboard', 'Vue d\'ensemble', 'grid'],
        ['stocks', 'admin_stocks', 'Stocks', 'box'],
        ['intrants', 'admin_intrants', 'Intrants', 'flask'],
    ]
    : [
        ['dashboard', 'stocks_dashboard', 'Vue d\'ensemble', 'grid'],
        ['stocks', 'stocks', 'Stocks', 'box'],
        ['intrants', 'intrants', 'Intrants', 'flask'],
    ];
?>
<nav class="stk-tabs" aria-label="Navigation Gestion des stocks">
  <?php foreach ($stkTabs as [$key, $act, $label, $icon]): ?>
    <a class="stk-tab <?= ($stkTab ?? '') === $key ? 'active' : '' ?>" href="<?= e(url($act)) ?>"<?= ($stkTab ?? '') === $key ? ' aria-current="page"' : '' ?>><svg class="ico"><use href="#i-<?= e($icon) ?>"/></svg><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
