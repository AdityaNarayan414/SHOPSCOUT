<?php
require_once 'includes/db.php';
$stmt = $pdo->query("SHOW CREATE TABLE shops");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo $row['Create Table'];
