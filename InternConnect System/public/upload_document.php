<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['csrf_token']) || 
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die("Invalid request");
}

$user_id = $_SESSION['user_id'];
$type = filter_input(INPUT_POST, 'document_type', FILTER_SANITIZE_STRING);
$allowed_types = ['resume', 'transcript'];

if (!in_array($type, $allowed_types)) {
    $_SESSION['error'] = "Invalid document type";
    header("Location: profile.php");
    exit;
}

// File upload handling
$upload_dir = __DIR__ . '/../uploads/documents/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$max_size = 5 * 1024 * 1024; // 5MB
$allowed_mime = 'application/pdf';

if ($_FILES['document']['error'] !== UPLOAD_ERR_OK || 
    $_FILES['document']['type'] !== $allowed_mime || 
    $_FILES['document']['size'] > $max_size) {
    $_SESSION['error'] = "Invalid file. Only PDFs under 5MB are allowed.";
    header("Location: profile.php");
    exit;
}

// Generate unique filename
$ext = pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION);
$filename = "{$type}_{$user_id}_" . time() . ".{$ext}";
$target_path = $upload_dir . $filename;

if (move_uploaded_file($_FILES['document']['tmp_name'], $target_path)) {
    // Save to database
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO documents 
                          (student_id, document_type, file_path) 
                          VALUES (?, ?, ?)
                          ON DUPLICATE KEY UPDATE
                          file_path = VALUES(file_path),
                          upload_date = NOW()");
    $stmt->execute([$user_id, $type, $filename]);
    
    $_SESSION['success'] = "Document uploaded successfully";
} else {
    $_SESSION['error'] = "Error uploading file";
}

header("Location: profile.php");