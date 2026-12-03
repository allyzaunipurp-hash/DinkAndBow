<?php
require 'db.php';
echo "Connected!<br>";
$rows = $pdo->query("SELECT COUNT(*) AS total FROM users")->fetch();
echo "Users in table: " . $rows['total'];
