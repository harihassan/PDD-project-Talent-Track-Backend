<?php
// Simplified self-contained history fetch script
header('Content-Type: application/json');

require_once 'config.php';

$phone = trim($_GET['phone_number'] ?? '');
if (!$phone) {
    http_response_code(400);
    die(json_encode(['status' => 'error', 'message' => 'Phone missing']));
}

if (!$pdo) {
    http_response_code(500);
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . ($db_error ?? 'Unknown error')]));
}

try {
    // 1. Get User ID
    $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
    $stmt->execute([$phone]);
    $userEntry = $stmt->fetch();

    if (!$userEntry) {
        http_response_code(404);
        die(json_encode(['status' => 'error', 'message' => 'User account not found.']));
    }

    $userId = $userEntry['id'];

    // 2. Fetch Results
    $sql = "SELECT id, pushup_count, squat_count, jump_count, situp_count, duration_seconds, accuracy_percentage, created_at 
            FROM analysis_results 
            WHERE user_id = ? 
            ORDER BY created_at DESC
            LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'userId' => $userId,
        'count' => count($results),
        'data' => $results
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server Logic Error: ' . $e->getMessage()]);
}
