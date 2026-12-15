<?php
require_once __DIR__ . '/../config/config.php';
secureSessionStart();

if (!isset($_GET['file']) || !isset($_SESSION['user_id'])) {
    header("Location: documents.php");
    exit;
}

$owner = getDBConnection()->prepare("SELECT id FROM documents WHERE student_id=? AND file_path=?");
$owner->execute([$_SESSION["user_id"],basename($_GET["file"])]);
if (!$owner->fetchColumn()) { http_response_code(404); exit; }
$file_path = __DIR__ . '/../uploads/documents/' . basename($_GET['file']);

if (file_exists($file_path)) {
    $mime_type = mime_content_type($file_path);
    header('Content-Type: ' . $mime_type);
    header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
    readfile($file_path);
    exit;
} else {
    $_SESSION['error'] = "File not found";
    header("Location: documents.php");
}
?>
