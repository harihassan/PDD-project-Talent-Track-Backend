<?php
/**
 * Minimal Update Profile Script - Compatible with College Server
 * Only updates basic columns: name, phone_number, age
 */
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Standardize input
    $input = $_POST;
    if (empty($input) && empty($_FILES)) {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
    }

    $currentPhoneNumber = $input['current_phone_number'] ?? '';
    $newPhoneNumber = $input['phone_number'] ?? '';
    $fullName = $input['full_name'] ?? $input['name'] ?? '';
    $age = $input['age'] ?? null;

    if (empty($currentPhoneNumber) || empty($newPhoneNumber)) {
        echo json_encode(['status' => 'error', 'message' => 'Phone number is required.']);
        exit;
    }

    // Get current user ID
    $idStmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
    $idStmt->execute([$currentPhoneNumber]);
    $currentUser = $idStmt->fetch();
    $currentUserId = $currentUser['id'] ?? null;

    if (!$currentUserId) {
        echo json_encode(['status' => 'error', 'message' => 'User not found.']);
        exit;
    }

    $targetPhoneNumber = $newPhoneNumber;
    $warningMessage = "";

    // Check availability of new number if different
    if ($currentPhoneNumber !== $newPhoneNumber) {
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ? AND id != ?");
        $checkStmt->execute([$newPhoneNumber, $currentUserId]);
        if ($checkStmt->fetch()) {
            // Soft Fail: Revert to current phone number but allow other updates
            $targetPhoneNumber = $currentPhoneNumber;
            $warningMessage = " (Phone number already taken. Reverted to old number.)";
        }
    }

    try {
        // Only update basic columns
        $sql = "UPDATE users SET name = ?, phone_number = ?";
        $params = [$fullName, $targetPhoneNumber];

        // Add age if provided
        if ($age !== null) {
            $sql .= ", age = ?";
            $params[] = $age;
        }

        $sql .= " WHERE id = ?";
        $params[] = $currentUserId;

        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute($params)) {
            echo json_encode([
                'status' => 'success', 
                'message' => 'Profile updated successfully.' . $warningMessage,
                'actual_phone_number' => $targetPhoneNumber
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update profile.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
