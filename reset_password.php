<?php
header('Content-Type: application/json');
require_once 'config.php';

// Enable error logging for debug
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 🗄️ Standardize input handling (same as update_profile.php)
    $input = $_POST;
    if (empty($input)) {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true) ?? [];
    }
    
    $phone = trim($input['phone_number'] ?? '');
    $new_password = trim($input['password'] ?? '');

    error_log("DEBUG: Reset PWD for phone: [$phone]");

    if (empty($phone) || empty($new_password)) {
        echo json_encode(['status' => 'error', 'message' => 'Phone and password are required.']);
        exit;
    }

    if (!$pdo) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
        exit;
    }

    try {
        // 1️⃣ Find user first
        $findStmt = $pdo->prepare("SELECT `id` FROM `users` WHERE `phone_number` = ?");
        $findStmt->execute([$phone]);
        $user = $findStmt->fetch();

        if (!$user) {
            echo json_encode(['status' => 'error', 'message' => 'No account found with phone: ' . $phone]);
            exit;
        }

        $userId = $user['id'];

        // 2️⃣ Update by ID (More reliable than string match for some DB configs)
        $updateStmt = $pdo->prepare("UPDATE `users` SET `password` = ? WHERE `id` = ?");
        $success = $updateStmt->execute([$new_password, $userId]);
        
        if ($success) {
            // Check rows affected (Note: 0 if password is same)
            $rows = $updateStmt->rowCount();
            error_log("DEBUG: Update Success. Rows affected: $rows for ID: $userId");

            echo json_encode([
                'status' => 'success', 
                'message' => 'Password reset successfully.',
                'debug' => [
                    'id' => $userId,
                    'phone' => $phone,
                    'affected' => $rows
                ]
            ]);
        } else {
            error_log("DEBUG: Update Failed for ID: $userId");
            echo json_encode(['status' => 'error', 'message' => 'Failed to save new password.']);
        }

    } catch (Exception $e) {
        error_log("CRITICAL: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed. Use POST.']);
}
?>
