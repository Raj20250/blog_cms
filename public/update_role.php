<?php
require_once __DIR__ . '/../config/config.php';
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Services/AuthService.php';

$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);

if (!$auth->checkRole([1])) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_users.php');
    exit;
}

$userId = (int)($_POST['user_id'] ?? 0);
$roleId = (int)($_POST['role_id'] ?? 3);

if ($userId > 0 && in_array($roleId, [1,2,3], true)) {
    $userRepo->updateRole($userId, $roleId);
}

header('Location: admin_users.php');
exit;
?>