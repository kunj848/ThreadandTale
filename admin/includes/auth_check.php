<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/AuthService.php';

AuthService::requireAdmin();
$currentAdmin = AuthService::currentAdmin();
