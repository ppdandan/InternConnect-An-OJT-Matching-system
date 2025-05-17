<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

if (!isset($_GET['type']) || !in_array($_GET['type'], ['resume', 'transcript'])) {
    die("Invalid request");
}

$user_id = $_SESSION['user_id'];
$type = $_GET['type'];

$pdo = getDBConnection();

// Get current file path
$stmt = $pdo->prepare("SELECT file_path FROM documents WHERE student_id = ? AND document_type = ?");
$stmt->execute([$user_id, $type]);
$document = $stmt->fetch();

if ($document) {
    // Delete file
    $file_path = __DIR__ . '/../uploads/documents/' . $document['file_path'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }
    
    // Delete database record
    $stmt = $pdo->prepare("DELETE FROM documents WHERE student_id = ? AND document_type = ?");
    $stmt->execute([$user_id, $type]);
    
    $_SESSION['success'] = "Document deleted successfully";
} else {
    $_SESSION['error'] = "Document not found";
}

header("Location: profile.php");