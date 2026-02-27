<?php
header('Content-Type: application/json');

$response = [
    "status" => "success",
    "php_check" => "OK",
    "message" => "Server is running."
];

require_once 'config.php';
try {
    $response["db_check"] = "OK";
    
    // Check tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $response["tables"] = $tables;
    
    if (in_array('users', $tables)) {
        $count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $response["users_count"] = $count;
        
        // If user provides a phone, check if it exists
        if (isset($_GET['phone'])) {
            $phone = $_GET['phone'];
            $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
            $stmt->execute([$phone]);
            $exists = $stmt->fetch();
            $response["user_search"] = [
                "phone" => $phone,
                "found" => $exists ? true : false
            ];
        }
    }

    if (in_array('analysis_results', $tables)) {
        $cols = $pdo->query("SHOW COLUMNS FROM analysis_results")->fetchAll(PDO::FETCH_COLUMN);
        $response["analysis_results_schema"] = [
            "has_situp_count" => in_array('situp_count', $cols),
            "columns" => $cols
        ];
    }
    
} catch (Exception $e) {
    $response["status"] = "error";
    $response["db_error"] = $e->getMessage();
}

echo json_encode($response);
