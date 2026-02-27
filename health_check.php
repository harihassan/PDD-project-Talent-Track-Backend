<?php
echo "--- TALENT TRACK SERVER HEALTH CHECK ---\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

echo "[1] PHP Check: OK\n";

require_once 'config.php';

if (!$pdo) {
    echo "[2] Database Connection: FAILED\n";
    echo "    Error: " . ($db_error ?? 'Unknown error') . "\n";
    echo "    Host: $host\n";
    echo "    Database: $db\n";
} else {
    echo "[2] Database Connection: OK\n";
    
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        echo "[3] Tables found: " . implode(", ", $tables) . "\n";
        
        if (in_array('users', $tables)) {
            $count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            echo "[4] User count: $count\n";
        } else {
            echo "[4] CRITICAL: 'users' table MISSING!\n";
        }
        
        if (in_array('analysis_results', $tables)) {
            $cols = $pdo->query("SHOW COLUMNS FROM analysis_results")->fetchAll(PDO::FETCH_COLUMN);
            echo "[5] 'analysis_results' columns: " . implode(", ", $cols) . "\n";
        } else {
            
            echo "[5] CRITICAL: 'analysis_results' table MISSING!\n";
        }
    } catch (Exception $e) {
        echo "[E] Query Error: " . $e->getMessage() . "\n";
    }
}

echo "\n--- END OF REPORT ---\n";
?>
