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
$doc_type = $_GET['type'] ?? 'document';

if (file_exists($file_path)) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $doc_type . '_' . $_SESSION['user_id'] . '.' . pathinfo($file_path, PATHINFO_EXTENSION) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file_path));
    readfile($file_path);
    exit;
} else {
    $_SESSION['error'] = "File not found";
    header("Location: documents.php");
}
?>
