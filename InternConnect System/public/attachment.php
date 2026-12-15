<?php
require __DIR__.'/../includes/portal.php';
$path = match ($_GET['kind'] ?? '') {
    "report" => rows("SELECT d.file_path FROM report_attachments d JOIN coordinator_reports r ON d.report_id=r.report_id WHERE d.id=? AND r.coordinator_id=? AND ?=1",$id,$uid,(int)$staff),
    'application' => rows('SELECT d.file_path FROM application_documents d JOIN applications a ON d.application_id=a.id WHERE d.id=? AND (a.student_id=? OR ?=1)', $id,$uid,(int)$staff),
    'journal' => rows('SELECT d.file_path FROM journal_attachments d JOIN journal_entries e ON d.entry_id=e.id WHERE d.id=? AND e.user_id=?',$id,$uid),
    'resource' => rows("SELECT file_path FROM resources WHERE id=? AND access_level IN ('all',?)",$id,$_SESSION['role']),
    default => []
};
requireAccess($path,404);
$root = realpath(__DIR__.'/../uploads');
$file = realpath(__DIR__.'/../'.$path[0]['file_path']);
requireAccess($root && $file && str_starts_with($file,$root.'/') && is_file($file),404);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="'.rawurlencode(basename($file)).'"');
readfile($file);
