<?php
$server   = "LAPTOP-10IO4F4C\\SQLEXPRESS"; 
$database = "DLSU";

try {
    $pdo = new PDO("sqlsrv:Server=$server;Database=$database", null, null);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
