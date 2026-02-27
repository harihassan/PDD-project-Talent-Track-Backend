<?php
/**
 * Minimal Get Profile Script - Compatible with College Server
 * Only uses basic columns: name, phone_number, age, gender, created_at
 */
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $phone = $_GET['phone_number'] ?? '';

    if (empty($phone)) {
        echo json_encode(['status' => 'error', 'message' => 'Phone number is required.']);
        exit;
    }

    try {
        // Only select basic columns that should exist on college server
        $stmt = $pdo->prepare("SELECT name as full_name, phone_number FROM users WHERE phone_number = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if ($user) {
            // Try to get optional columns if they exist
            try {
                $optionalStmt = $pdo->prepare("SELECT age, gender, created_at FROM users WHERE phone_number = ?");
                $optionalStmt->execute([$phone]);
                $optional = $optionalStmt->fetch();
                if ($optional) {
                    $user = array_merge($user, $optional);
                }
            } catch (Exception $e) {
                // Optional columns don't exist, continue without them
                error_log("Optional columns not available: " . $e->getMessage());
            }
            
            echo json_encode(['status' => 'success', 'user' => $user]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'User not found.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
