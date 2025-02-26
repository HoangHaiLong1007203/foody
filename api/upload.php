<?php
header('Content-Type: application/json');

try {
    // Check if any file was uploaded
    if (empty($_FILES)) {
        throw new Exception('No file uploaded');
    }

    // Get the first file from $_FILES array
    $fileKey = array_key_first($_FILES);
    $file = $_FILES[$fileKey];

    // Get upload type from query parameter (default to 'general')
    $type = isset($_GET['type']) ? strtolower($_GET['type']) : 'general';

    // Validate upload type
    $allowedTypes = ['categories', 'brands', 'products', 'users', 'general'];
    if (!in_array($type, $allowedTypes)) {
        throw new Exception('Invalid upload type');
    }

    // Generate unique filename
    $fileName = uniqid() . '_' . basename($file['name']);
    
    // Set upload directory based on type
    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/uploads/admin/{$type}/";
    $uploadUrl = "/uploads/admin/{$type}/" . $fileName;

    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Validate file type
    $allowedMimeTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp'
    ];
    
    if (!in_array($file['type'], $allowedMimeTypes)) {
        throw new Exception('Invalid file type. Only JPG, PNG, GIF and WEBP are allowed.');
    }

    // Validate file size (5MB max)
    $maxFileSize = 5 * 1024 * 1024; // 5MB in bytes
    if ($file['size'] > $maxFileSize) {
        throw new Exception('File too large. Maximum size is 5MB.');
    }

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
        echo json_encode([
            'status' => 'success',
            'url' => $uploadUrl,
            'message' => 'File uploaded successfully',
            'type' => $type
        ]);
    } else {
        throw new Exception('Failed to move uploaded file');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}