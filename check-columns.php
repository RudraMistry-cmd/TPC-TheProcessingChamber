<?php
require 'includes/config.php';

$result = $pdo->query("DESCRIBE email_templates");
$columns = $result->fetchAll(PDO::FETCH_ASSOC);

echo "email_templates columns:\n";
foreach ($columns as $col) {
    echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
}
