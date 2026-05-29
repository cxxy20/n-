<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}
$current_admin = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : '';
$current_admin_realname = isset($_SESSION['admin_realname']) ? $_SESSION['admin_realname'] : '';
?>