<?php
require __DIR__.'/../includes/portal.php';
$a = rows('SELECT a.*,u.name,c.name AS company,p.title FROM applications a
 JOIN users u ON u.id=a.student_id JOIN companies c ON c.id=a.company_id
 LEFT JOIN positions p ON p.id=a.position_id WHERE a.id=?',$id)[0] ?? null;
requireAccess($a && ($staff || (int)$a['student_id']===$uid),404);
detail($a['company'],['Applicant'=>$a['name'],'Position'=>$a['title'],'Status'=>$a['status'],'Applied'=>$a['applied_date'],'Notes'=>$a['notes'],'Coordinator feedback'=>$a['review_notes'],'Interview'=>$a['interview_date'],'Start'=>$a['start_date'],'End'=>$a['end_date']]);
foreach (rows('SELECT id,document_type FROM application_documents WHERE application_id=?',$id) as $doc) {
    echo '<h3><a href="attachment.php?kind=application&id='.(int)$doc['id'].'">Download '.h($doc['document_type']).'</a></h3>';
}
?>
</main></body></html>
