<?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Standardize input (handle both JSON and form-data)
    // Note: json_decode won't work for Multipart form-data, so we rely on $_POST
    $input = $_POST;
    // Fallback for JSON only if POST is empty (which happens if it's a raw JSON request without files)
    if (empty($input) && empty($_FILES)) {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
    }

    $currentPhoneNumber = $input['current_phone_number'] ?? '';
    $newPhoneNumber = $input['phone_number'] ?? '';
    $fullName = $input['full_name'] ?? $input['name'] ?? '';
    $sport = $input['sports_field'] ?? $input['sport_field'] ?? '';
    $age = $input['age'] ?? null;
    $height = $input['height'] ?? null;
    $weight = $input['weight'] ?? null;

    if (empty($currentPhoneNumber) || empty($newPhoneNumber)) {
        echo json_encode(['status' => 'error', 'message' => 'Phone number is required.']);
        exit;
    }

    // Get current user ID to avoid false positives (e.g. if formatting changes but it's the same user)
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

    $profilePicturePath = null;
    
    // Handle File Upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileTmpPath = $_FILES['profile_picture']['tmp_name'];
        $fileName = $_FILES['profile_picture']['name'];
        $fileSize = $_FILES['profile_picture']['size'];
        $fileType = $_FILES['profile_picture']['type'];
        
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $newFileName = uniqid('profile_') . '.' . $fileExtension;
        
        $dest_path = $uploadDir . $newFileName;

        if(move_uploaded_file($fileTmpPath, $dest_path)) {
            $profilePicturePath = "uploads/" . $newFileName;
        } else {
             // Optimization: Fail silently or log error, but continue updating text fields? 
             // For now let's just not update the picture path.
        }
    }

    try {
        // Construct SQL dynamically based on availability of profile picture
        $sql = "UPDATE users SET name = ?, sports_field = ?, age = ?, height = ?, weight = ?, phone_number = ?";
        $params = [$fullName, $sport, $age, $height, $weight, $targetPhoneNumber];

        if ($profilePicturePath) {
            // $sql .= ", profile_picture = ?";
            // $params[] = $profilePicturePath;
        }

        $sql .= " WHERE id = ?";
        $params[] = $currentUserId;

        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute($params)) {
            echo json_encode([
                'status' => 'success', 
                'message' => 'Profile updated successfully.' . $warningMessage,
                'image_url' => $profilePicturePath, // Return the new image path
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
