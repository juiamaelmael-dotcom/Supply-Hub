<?php
require_once __DIR__ . '/includes/auth.php';
$_SESSION = [];
session_destroy();
session_start();
setFlash('success', 'You have been logged out.');
redirectTo(basePath() . '/login.php');
