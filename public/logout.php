<?php
require_once __DIR__ . '/../src/CognitoAuth.php';

$auth = new CognitoAuth();
$auth->logout();

header('Location: login.php');
exit;
