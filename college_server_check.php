<?php
/**
 * College Server Database Diagnostic Script
 * Upload this to the college server and access via browser to see available columns
 */
header('Content-Type: application/json');
require_once 'config.php';

$result = [
    'status' => 'checking',
    'database_connection' => false,
    'tables' => [],
    'columns' => []
];

try {
    if (!$pdo) {
        $result['error'] = 'Database connection failed';
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    $result['database_connection'] = true;
    
    // Check if users table exists
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $result['tables'] = $tables;
    
    if (in_array('users', $tables)) {
        // Get all columns from users table
        $columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
        $result['columns']['users'] = $columns;
    }
    
    if (in_array('analysis_results', $tables)) {
        // Get all columns from analysis_results table
        $columns = $pdo->query("DESCRIBE analysis_results")->fetchAll(PDO::FETCH_ASSOC);
        $result['columns']['analysis_results'] = $columns;
    }
    
    $result['status'] = 'success';
    
} catch (Exception $e) {
    $result['status'] = 'error';
    $result['error'] = $e->getMessage();
}

echo json_encode($result, JSON_PRETTY_PRINT);
?>
