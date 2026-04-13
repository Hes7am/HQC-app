<?php
require_once 'includes/config.php';
$lang = $_GET['lang'] ?? 'en';
if (in_array($lang, ['en', 'ar', 'nl'])) {
    $_SESSION['lang'] = $lang;
}
$redirect = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/index.php');
header('Location: ' . $redirect);
exit;
