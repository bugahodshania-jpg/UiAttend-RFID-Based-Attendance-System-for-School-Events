<?php
// run this to chrome: http://localhost:8000/backend/api/test_db.php
require_once __DIR__ . '/../config/db.php';

try {
    $conn = getDbConnection();

    echo "✅ Connected successfully!<br>";

    // Test query
    $result = $conn->query("SELECT DATABASE() as db");

    $row = $result->fetch_assoc();
    echo "Current Database: " . $row['db'];

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}