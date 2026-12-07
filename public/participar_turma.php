<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/controllers/TurmaController.php';

$controller = new TurmaController();
$controller->participar();

