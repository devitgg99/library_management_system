<?php
/**
 * Helper function to handle local image uploads.
 * 
 * @param array $file The $_FILES['input_name'] array
 * @return array [success => bool, url => string, error => string]
 */
function handle_image_upload($file) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'No file uploaded or upload error occurred.'];
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP images are allowed.'];
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFilename = 'book_' . uniqid() . '.' . $extension;

    // Local Upload Directory inside the project root
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $destination = $uploadDir . $newFilename;
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Return local relative path (from root directory)
        return [
            'success' => true,
            'url' => 'uploads/' . $newFilename
        ];
    }

    return ['success' => false, 'error' => 'Failed to save file to local directory.'];
}
?>
