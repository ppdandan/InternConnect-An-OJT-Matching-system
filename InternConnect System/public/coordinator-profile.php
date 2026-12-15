<?php
require __DIR__.'/../includes/portal.php';
requireAccess($staff);
detail($_SESSION['user_name'],['Email'=>$_SESSION['user_email'],'Program'=>$_SESSION['user_program']]);
?>
</main></body></html>
