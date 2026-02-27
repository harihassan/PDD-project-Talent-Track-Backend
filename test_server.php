<?php
/**
 * Simple Server Test Script
 * Upload this to test if the server path is correct
 */
header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'message' => 'Server is working! PHP files can be accessed at this path.',
    'timestamp' => date('Y-m-d H:i:s'),
    'server_info' => [
        'php_version' => phpversion(),
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'
    ]
]);
?>
