<?php
// Root router - default landing page opens Client Side Website
require_once __DIR__ . '/config/app.php';
redirect(base_url('client/index.php'));
