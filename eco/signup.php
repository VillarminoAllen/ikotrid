<?php
require_once 'auth_session.php';
eco_redirect_if_logged_in();

header("Location: user-signup.php");
exit();
?>
