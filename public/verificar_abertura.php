<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/controllers/AulaAoVivoController.php';

$controller = new AulaAoVivoController();
$controller->verificarAberturaAjax();

