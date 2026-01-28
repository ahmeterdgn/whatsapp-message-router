<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap/app.php';

use App\Services\AuthService;

$auth = new AuthService();
$auth->logout();

header('Location: /admin/');
exit;
