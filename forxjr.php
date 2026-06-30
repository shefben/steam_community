<?php
require_once(__DIR__ . '/include/global.php');

try {
    // Prepare the SQL statement to alter the column type
    $sql = "ALTER TABLE community_profile MODIFY COLUMN `Date` TIMESTAMP";

    // Execute the query
    $pdo->exec($sql);

    echo "Column 'Date' in table 'community_profile' has been successfully altered to TIMESTAMP.";
} catch (PDOException $e) {
    echo "Fuck this failed: " . $e->getMessage();
}
?>