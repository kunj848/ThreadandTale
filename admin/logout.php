<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/AuthService.php';

AuthService::logout();
set_flash('info', 'You have been successfully signed out.');
redirect(base_url('admin/login.php'));
