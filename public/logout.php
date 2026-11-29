<?php

require_once __DIR__ . '/../bootstrap.php';

use App\Services\Auth;

$auth = new Auth();
$auth->logout();

header('Location: ' . $auth->loginUrl());
exit;
