<?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log for debugging
    error_log("Create Profile Request: " . file_get_contents('php://input') . " POST: " . json_encode($_POST));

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
    
    $fullName = $input['full_name'] ?? $input['name'] ?? '';
    $age = $input['age'] ?? '';
    $gender = $input['gender'] ?? '';
    $sportsField = $input['sports_field'] ?? $input['sport_field'] ?? '';
    $phone = $input['phone_number'] ?? '';
    $password = $input['password'] ?? '';

    // Basic Validation
    if (empty($fullName) || empty($age) || empty($gender) || empty($sportsField) || empty($phone) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }

    // No password hashing as requested
    $plainPassword = $password;

    try {
        // Check if table exists
        $tableExists = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
        if (!$tableExists) {
            echo json_encode([
                'status' => 'error', 
                'message' => "Table 'users' does not exist in database '$db'. Run schema.sql.",
                'debug' => ['host' => $host, 'db' => $db]
            ]);
            exit;
        }

        // Check if user already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
        $stmt->execute([$phone]);
        if ($stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'User with this phone number already exists.']);
            exit;
        }

        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO users (name, age, gender, sports_field, phone_number, password) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$fullName, $age, $gender, $sportsField, $phone, $plainPassword])) {
            echo json_encode([
                'status' => 'success', 
                'message' => 'Profile created successfully.',
                'user' => [
                    'full_name' => $fullName,
                    'phone_number' => $phone
                ]
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create profile.']);
        }
    } catch (PDOException $e) {
        // Log the full error for debugging
        error_log("Database Error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
