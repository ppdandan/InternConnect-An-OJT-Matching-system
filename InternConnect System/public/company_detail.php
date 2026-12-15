<?php
require __DIR__.'/../includes/portal.php';
$c = rows('SELECT * FROM companies WHERE id=?',$id)[0] ?? null;
requireAccess($c,404);
detail($c['name'],['Industry'=>$c['industry'],'About'=>$c['description'],'Contact'=>$c['contact_email'],'Slots'=>(string)$c['slots_available'].' available','Status'=>$c['status']]);
if (!$staff && $c['status']==='active' && $c['slots_available']>0 && (!$c['deadline'] || $c['deadline']>=date('Y-m-d'))) {
    echo '<h3><a href="applications.php?company_id='.$id.'">Apply for this internship</a></h3>';
}
?>
</main></body></html>
