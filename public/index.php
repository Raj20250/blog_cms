<?php
require_once __DIR__ . '/../config/config.php';
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/PostRepository.php';
require_once __DIR__ . '/../app/Repositories/CommentRepository.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Services/PostService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../helpers/Pagination.php';

$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);
$postRepo = new PostRepository($db);
$commentRepo = new CommentRepository($db);
$postService = new PostService($postRepo, $commentRepo);

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;
$search = trim($_GET['q'] ?? '');
$currentUser = $auth->currentUser();
$isAdmin = $auth->checkRole([1]);
$userId = $currentUser['id'] ?? null;

$result = $postService->listPosts($page, $perPage, $search, $userId, $isAdmin);
$posts = $result['data'];
$total = $result['total'];
$pagination = new Pagination($page, $perPage, $total);

include __DIR__ . '/../templates/header.php';
?>

<div class="row">
  <div class="col-md-8">
    <div class="d-flex justify-content-between mb-3">
      <h3>Posts</h3> 
      <?php if ($auth->checkRole([1,2])): ?>
        <a class="btn btn-sm btn-primary" href="create_post.php">Add Post</a>
      <?php endif; ?>
    </div>

    <form method="get" class="mb-3">
      <div class="input-group">
        <input name="q" class="form-control" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-outline-secondary">Search</button>
      </div>
    </form>

    <div class="mb-3">
      <p class="text-muted"><?= $pagination->getInfo() ?></p>
    </div>

    <?php foreach ($posts as $p): ?>
      <div class="card mb-4">
        <div class="card-body">
          <?php if (!empty($p['image']) && file_exists(__DIR__ . '/../storage/uploads/posts/' . $p['image'])): ?>
            <div class="mb-3">
              <img src="../storage/uploads/posts/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" class="img-fluid rounded" style="max-height: 300px; width: 100%; object-fit: cover;">
            </div>
          <?php endif; ?>
          <h4><a href="post.php?id=<?= $p['id'] ?>"><?= htmlspecialchars($p['title']) ?></a></h4>
          <?php if ($p['status'] === 'draft' && $currentUser && ($isAdmin || $currentUser['id'] == $p['user_id'])): ?>
            <span class="badge bg-secondary">Draft</span>
          <?php endif; ?>
          <p class="text-muted">By <?= htmlspecialchars($p['display_name'] ?: $p['username']) ?> on <?= htmlspecialchars($p['created_at']) ?></p>
          <p><?= nl2br(htmlspecialchars(substr($p['content'],0,300))) ?>...</p>
          <a href="post.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-info">Read more</a>
          <?php if ($auth->currentUser() && ($auth->checkRole([1]) || $auth->currentUser()['id'] == $p['user_id'])): ?>
            <span class="ms-2">
              <a href="edit_post.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
              <a href="delete_post.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
            </span>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
     
    <?= $pagination->render(['q' => $search]) ?>

  </div>
</div>
<?php include __DIR__ . '/../templates/footer.php';
