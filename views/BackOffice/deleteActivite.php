<?php
require_once __DIR__ . '/../../Controller/ActiviteController.php';
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) { (new ActiviteController())->delete($id); }
header('Location: listActivite.php?msg=supprime');
exit;
