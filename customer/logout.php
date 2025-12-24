<?php
/**
 * Logout Page
 */

session_start();
session_destroy();

header('Location: /kv-foroosh/customer/login.php');
exit;
