<?php
require_once __DIR__ . '/../../Controller/RecolteController.php';
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) { (new RecolteController())->delete($id); }
header('Location: listRecolte.php?msg=supprime');
exit;
