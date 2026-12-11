<?php
require_once __DIR__ . '/includes/auth.php';
$_SESSION = [];
session_destroy();
// reden=tab komt van de controle in includes/header.php (tabblad of browser was gesloten)
header('Location: login.php' . (($_GET['reden'] ?? '') === 'tab' ? '?reden=tab' : ''));
exit;
