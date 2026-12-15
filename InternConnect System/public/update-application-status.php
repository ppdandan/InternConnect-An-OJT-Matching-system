<?php
require __DIR__.'/../includes/portal.php';
requireAccess($staff && $_SERVER['REQUEST_METHOD']==='POST');
requireAccess(hash_equals($_SESSION['review_token'] ?? 'missing', $_POST['review_token'] ?? ''));
$status = $_POST['status'] ?? '';
requireAccess(in_array($status,['Application Sent','Under Review','Interview Scheduled','Accepted','Rejected','Withdrawn'],true),422);
$application = (int)($_POST['application_id'] ?? 0);
$start = ($_POST['start_date'] ?? '') ?: null;
$end = ($_POST['end_date'] ?? '') ?: null;
$interview = ($_POST['interview_date'] ?? '') ?: null;
if (($start || $end) && (!$start || !$end || $start>$end)) {
    http_response_code(422);
    exit('Enter both placement dates in chronological order.');
}
$pdo->beginTransaction();
$record = rows('SELECT company_id,status FROM applications WHERE id=? FOR UPDATE',$application)[0] ?? null;
requireAccess($record && $record['status']!=='Withdrawn',409);
if ($status==='Accepted' && $record['status']!=='Accepted') {
    $take = $pdo->prepare('UPDATE companies SET slots_available=slots_available-1 WHERE id=? AND slots_available>0');
    $take->execute([$record['company_id']]);
    if (!$take->rowCount()) {
        $pdo->rollBack();
        http_response_code(409);
        exit('No slots remain. Update the company before accepting this application.');
    }
} elseif ($record['status']==='Accepted' && $status!=='Accepted') {
    $pdo->prepare('UPDATE companies SET slots_available=slots_available+1 WHERE id=?')->execute([$record['company_id']]);
}
$pdo->prepare('UPDATE applications SET status=?,review_notes=?,start_date=COALESCE(?,start_date),
 end_date=COALESCE(?,end_date),interview_date=COALESCE(?,interview_date) WHERE id=?')
 ->execute([$status,trim($_POST['notes'] ?? ''),$start,$end,$interview,$application]);
$pdo->commit();
header('Location: coordinator-applications.php',true,303);
