<?php
require 'c:/xampp/htdocs/s_website/config/app.php';
require 'c:/xampp/htdocs/s_website/config/database.php';

$db = Database::getInstance();
$db->query("DELETE FROM order_items");
$db->query("DELETE FROM orders");
echo "SQLite orders table cleared!\n";

