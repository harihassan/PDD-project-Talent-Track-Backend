<?php
// Simplified self-contained save script
header('Content-Type: application/json');

require_once 'config.php';

// Get Input (Handle both JSON and POST)
$raw = file_get_contents('php://input');
$input = json_decode($raw, true) ?: $_POST;

error_log("Save results request: " . print_r($input, true));

$phone = trim($input['phone_number'] ?? '');
if (!$phone) {
    http_response_code(400);
    die(json_encode(['status' => 'error', 'message' => 'Phone number missing in request']));
}

$pushups = (int)($input['pushups'] ?? 0);
$squats = (int)($input['squats'] ?? 0);
$jumps = (int)($input['jumps'] ?? 0);
$situps = (int)($input['situps'] ?? 0);
$duration = (int)($input['duration'] ?? 0);
$accuracy = (int)($input['accuracy'] ?? 0);

if (!$pdo) {
    http_response_code(500);
    die(json_encode([
        'status' => 'error', 
        'message' => 'Database connection failed: ' . ($db_error ?? 'Unknown error'),
        'debug' => ['host' => $host, 'db' => $db]
    ]));
}

try {
    // 1. Get User
    $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
    $stmt->execute([$phone]);
    $userEntry = $stmt->fetch();
    
    if (!$userEntry) {
        http_response_code(404);
        die(json_encode(['status' => 'error', 'message' => "No user account found for: $phone"]));
    }
    
    $userId = $userEntry['id'];
    
    // 2. Insert Results
    $sql = "INSERT INTO analysis_results (user_id, pushup_count, squat_count, jump_count, situp_count, duration_seconds, accuracy_percentage) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute([$userId, $pushups, $squats, $jumps, $situps, $duration, $accuracy]);
    
    if ($success) {
        echo json_encode(['status' => 'success', 'message' => 'Results stored successfully!']);
    } else {
        http_response_code(500);
        $err = $stmt->errorInfo();
        echo json_encode([
            'status' => 'error', 
            'message' => 'Failed to write to database.',
            'sql_error' => $err[2] ?? 'Unknown SQL error'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server Logic Error: ' . $e->getMessage()]);
}
