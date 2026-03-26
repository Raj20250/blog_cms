<?php

use AuthService;
use CommentRepository;
use Csrf;
use Database;
use Exception;
use PostRepository;
use PostService;
use UserRepository;
use Validator;
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/PostRepository.php';
require_once __DIR__ . '/../app/Repositories/CommentRepository.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Services/PostService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../helpers/Csrf.php';
require_once __DIR__ . '/../helpers/Validator.php';

$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);
// instantiate repositories and services correctly
$commentRepo = new CommentRepository($db);
$postRepo = new PostRepository($db);
$postService = new PostService($postRepo, $commentRepo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: posts.php');
    exit;
}

if (!$auth->currentUser()) {
    header('Location: login.php');
    exit;
}

if (!Csrf::verify($_POST['_csrf'] ?? null)) {
    die('Invalid CSRF');
}

 $postId = (int)($_POST['post_id'] ?? 0);
 $parentId = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? (int)$_POST['parent_id'] : null;
 $content = Validator::sanitize($_POST['content'] ?? '');
 if (!Validator::minLength($content, 1)) {
     header('Location: post.php?id=' . $postId);
     exit;
 }

 try {
     $user = $auth->currentUser();
     $postService->addComment(['post_id' => $postId, 'content' => $content, 'parent_id' => $parentId], (int)$user['id']);
 } catch (Exception $e) {
     // ignore for now
 }

 header('Location: post.php?id=' . $postId);
 exit;
