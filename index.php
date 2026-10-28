<?php
// Root router - redirects to client website
require_once __DIR__ . '/config/app.php';
redirect(base_url('client/index.php'));
