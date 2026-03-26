<?php
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/PostRepository.php';
require_once __DIR__ . '/../app/Repositories/CommentRepository.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Services/PostService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';

$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);
$postRepo = new PostRepository($db);
$commentRepo = new CommentRepository($db);
$postService = new PostService($postRepo, $commentRepo);

// Only authors (2) and admins (1) can delete posts
if (!$auth->currentUser()) { header('Location: login.php'); exit; }
$user = $auth->currentUser();
$isAdmin = $auth->checkRole([1]);

$id = (int)($_GET['id'] ?? 0);
try {
    $postService->deletePost($id, (int)$user['id'], $isAdmin);
} catch (Exception $e) {
    // ignore or show error
}
header('Location: posts.php');
exit;

?>
