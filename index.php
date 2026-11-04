<?php
// Root router - redirects directly to Administrator Portal
require_once __DIR__ . '/config/app.php';
redirect(base_url('admin/login.php'));
