<?php
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/CommentRepository.php';
require_once __DIR__ . '/../app/Repositories/PostRepository.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/PostService.php';

$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);
$commentRepo = new CommentRepository($db);
$postService = new PostService(new PostRepository($db), $commentRepo);

// Only authors (2) and admins (1) can delete comments
if (!$auth->currentUser()) { header('Location: login.php'); exit; }
$user = $auth->currentUser();
$isAdmin = $auth->checkRole([1]);

// Get comment ID from query parameter and delete if user is author or admin
$id = (int)($_GET['id'] ?? 0);
$comment = $commentRepo->findById($id);
if ($comment) {
    if ($isAdmin || $comment['user_id'] == $user['id']) {
        $stmt = $db->prepare('DELETE FROM comments WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
    header('Location: post.php?id=' . (int)$comment['post_id']);
    exit;
}
header('Location: posts.php');
exit;
?>