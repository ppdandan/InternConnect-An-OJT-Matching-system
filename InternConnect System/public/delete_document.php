<?php
require __DIR__.'/../includes/portal.php';
requireAccess($_SERVER['REQUEST_METHOD']==='POST');
requireAccess(hash_equals($_SESSION['document_token'] ?? 'missing',$_POST['token'] ?? ''));
$doc = rows('SELECT file_path FROM documents WHERE student_id=? AND id=?',$uid,(int)$_POST['id'])[0] ?? null;
requireAccess($doc,404);
$pdo->prepare('DELETE FROM documents WHERE id=? AND student_id=?')->execute([$_POST['id'],$uid]);
$path = __DIR__.'/../uploads/documents/'.basename($doc['file_path']);
if (is_file($path)) unlink($path);
header('Location: documents.php', true, 303);
