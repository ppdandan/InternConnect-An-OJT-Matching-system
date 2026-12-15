<?php
require __DIR__.'/../includes/portal.php';
$issue = basename($_SERVER['SCRIPT_NAME']) === 'get_issue_details.php';
$sql = $issue ? 'SELECT i.*,i.created_at AS date,c.name AS company FROM issues i LEFT JOIN companies c ON c.id=i.company_id WHERE i.id=? AND i.user_id=?'
 : 'SELECT f.*,f.created_at AS date,c.name AS company FROM feedback f JOIN companies c ON c.id=f.company_id WHERE f.id=? AND f.student_id=?';
$data = rows($sql,$id,$uid)[0] ?? null;
requireAccess($data,404);
header('Content-Type: application/json');
echo json_encode(array_map(fn($v)=>is_string($v)?h($v):$v,$data));
