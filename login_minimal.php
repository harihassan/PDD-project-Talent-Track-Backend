<?php
/**
 * Minimal Login Script - Compatible with College Server
 * Only uses basic columns: id, name, phone_number, password, age, gender, created_at
 */
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log for debugging
    error_log("Login Request: " . file_get_contents('php://input') . " POST: " . json_encode($_POST));

    // Handle DB connection failure
    if (!$pdo) {
        http_response_code(500);
        die(json_encode([
            'status' => 'error', 
            'message' => 'Database connection failed: ' . ($db_error ?? 'Unknown error'),
            'debug' => ['host' => $host ?? '?', 'db' => $db ?? '?']
        ]));
    }

    // Standardize input (handle both JSON and form-data)
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    $phone = $input['phone_number'] ?? '';
    $password = $input['password'] ?? '';

    if (empty($phone) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Phone number and password are required.']);
        exit;
    }

    try {
        // Only select columns that definitely exist on college server
        $stmt = $pdo->prepare("SELECT id, name as full_name, phone_number, password FROM users WHERE phone_number = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if ($user && $password === $user['password']) {
            // Remove password from response for security
            unset($user['password']);
            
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
            
            echo json_encode(['status' => 'success', 'message' => 'Login successful.', 'user' => $user]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid phone number or password.']);
        }
    } catch (PDOException $e) {
        // Log the full error for debugging
        error_log("Database Error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
