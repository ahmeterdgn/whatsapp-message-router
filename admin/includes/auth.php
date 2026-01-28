<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap/app.php';

use App\Services\AuthService;

$auth = new AuthService();

if (!$auth->check()) {
    header('Location: /admin/');
    exit;
}

$currentUser = $auth->getCurrentUser();
