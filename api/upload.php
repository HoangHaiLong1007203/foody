<?php
header('Content-Type: application/json');

try {
    if (!isset($_FILES['image'])) {
        throw new Exception('No image file uploaded');
    }

    $file = $_FILES['image'];
    $fileName = uniqid() . '_' . basename($file['name']);
    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/admin/categories/';
    $uploadUrl = '/uploads/admin/categories/' . $fileName;

    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Validate image
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG, PNG and GIF are allowed.');
    }

    if ($file['size'] > 5242880) { // 5MB max
        throw new Exception('File too large. Maximum size is 5MB.');
    }

    if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
        echo json_encode([
            'status' => 'success',
            'url' => $uploadUrl,
            'message' => 'File uploaded successfully'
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