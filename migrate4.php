<?php
require_once 'includes/db.php';

try {
    $pdo->exec("ALTER TABLE shops ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL");
    $pdo->exec("ALTER TABLE shops ADD COLUMN IF NOT EXISTS category VARCHAR(100) DEFAULT NULL");
    echo "Added description and category to shops.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
