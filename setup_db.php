<?php
header('Content-Type: text/plain');
require_once 'config.php';

echo "Database Setup Script Starting...\n\n";

if (!$pdo) {
    die("ERROR: Could not connect to database. Check config.php.\n");
}

echo "Connected to database successfully.\n";

// --- USERS TABLE ---
echo "Checking 'users' table...\n";
$sqlUsers = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    age INT NOT NULL,
    gender VARCHAR(20) NOT NULL,
    sports_field VARCHAR(100) NOT NULL,
    phone_number VARCHAR(15) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    team VARCHAR(100),
    height INT,
    weight INT,
    profile_picture VARCHAR(255),
    bio TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

try {
    $pdo->exec($sqlUsers);
    echo "Table 'users' created or already exists.\n";
    
    // Check for missing columns and add them if needed
    $columns = [
        'team' => 'VARCHAR(100)',
        'height' => 'INT',
        'weight' => 'INT',
        'profile_picture' => 'VARCHAR(255)',
        'bio' => 'TEXT'
    ];
    
    foreach ($columns as $col => $def) {
        try {
            $pdo->query("SELECT $col FROM users LIMIT 1");
        } catch (Exception $e) {
            echo "Column '$col' missing. Adding it...\n";
            $pdo->exec("ALTER TABLE users ADD COLUMN $col $def");
            echo "Column '$col' added.\n";
        }
    }

} catch (PDOException $e) {
    echo "ERROR creating/modifying users table: " . $e->getMessage() . "\n";
}

// --- ANALYSIS_RESULTS TABLE ---
echo "\nChecking 'analysis_results' table...\n";
$sqlAnalysis = "CREATE TABLE IF NOT EXISTS analysis_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pushup_count INT DEFAULT 0,
    squat_count INT DEFAULT 0,
    jump_count INT DEFAULT 0,
    situp_count INT DEFAULT 0,
    duration_seconds INT DEFAULT 0,
    accuracy_percentage INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

try {
    $pdo->exec($sqlAnalysis);
    echo "Table 'analysis_results' created or already exists.\n";
} catch (PDOException $e) {
    echo "ERROR creating analysis_results table: " . $e->getMessage() . "\n";
}

echo "\nDatabase Setup Complete.";
?>
