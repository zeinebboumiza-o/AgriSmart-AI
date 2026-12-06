<?php
require_once __DIR__ . '/../../Controller/RessourceController.php';
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) { (new RessourceController())->delete($id); }
header('Location: listRessource.php?msg=supprime');
exit;
