<?php
require_once dirname(__DIR__) . '/controllers/AuthController.php';

$auth = new AuthController();
$auth->callbackGoogleOAuth();

