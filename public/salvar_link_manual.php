<?php
require_once dirname(__DIR__) . '/controllers/TurmaController.php';

$controller = new TurmaController();
$controller->salvarLinkManual();

