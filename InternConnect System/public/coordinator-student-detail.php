<?php
require __DIR__.'/../includes/portal.php';
requireAccess($staff);
$s = rows("SELECT name,email,program FROM users WHERE id=? AND role='student'",$id)[0] ?? null;
requireAccess($s,404);
detail($s['name'],['Email'=>$s['email'],'Program'=>$s['program']]);
foreach (rows("SELECT title,content,start_date,end_date FROM journal_entries WHERE user_id=? AND status='submitted' ORDER BY end_date DESC",$id) as $entry) {
    echo '<h3>'.h($entry['title']).'</h3><small>'.h($entry['start_date'].' to '.$entry['end_date']).'</small><p>'.nl2br(h($entry['content'])).'</p>';
}
?>
</main></body></html>
