<?php
// Administrator Portal router - redirects directly to Login UI
require_once dirname(__DIR__) . '/config/app.php';
redirect(base_url('admin/login.php'));

