<?php
// Load project configuration using absolute path via __DIR__
require_once __DIR__ . '/../config/config.php';

// Store configuration array in a variable for database initialization
$config = require __DIR__ . '/../config/config.php';

// Include the core Database class
require_once __DIR__ . '/../app/Core/Database.php';

// Include all required Repository classes for data persistence
require_once __DIR__ . '/../app/Repositories/PostRepository.php';
require_once __DIR__ . '/../app/Repositories/CommentRepository.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';

// Include business logic Service classes
require_once __DIR__ . '/../app/Services/PostService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';

// Include security helper for CSRF protection
require_once __DIR__ . '/../helpers/Csrf.php';

// Get a single instance of the database connection
$db = Database::getInstance($config)->getConnection();

// Instantiate repositories with the database connection
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);
$postRepo = new PostRepository($db);
$commentRepo = new CommentRepository($db);

// Instantiate post service to handle post-related operations
$postService = new PostService($postRepo, $commentRepo);

// Retrieve post ID from the URL query string, default to 0
$id = (int)($_GET['id'] ?? 0);

// Fetch the post data from the service
$currentUser = $auth->currentUser();
$isAdmin = $auth->checkRole([1]);
$post = $postService->getPost($id, $currentUser['id'] ?? null, $isAdmin);

// Handle cases where the post does not exist
if (!$post) {
    header('HTTP/1.1 404 Not Found');
    echo 'Post not found';
    exit;
}

// Fetch all comments linked to this specific post
$comments = $postService->getComments($id);

// Load helper class to organize comments into a threaded/tree structure
require_once __DIR__ . '/../helpers/CommentTree.php';

// Include the standard header template
include __DIR__ . '/../templates/header.php';
?>

<div class="row">
  <div class="col-md-8">
    <h2><?= htmlspecialchars($post['title']) ?></h2>
    <?php if ($post['status'] === 'draft' && $currentUser && ($isAdmin || $currentUser['id'] == $post['user_id'])): ?>
      <span class="badge bg-secondary">Draft</span>
    <?php endif; ?>
    
    <p class="text-muted">
      By <?= htmlspecialchars($post['display_name'] ?: $post['username']) ?> on <?= htmlspecialchars($post['created_at']) ?>
      <?php if (!empty($post['updated_at']) && $post['updated_at'] !== $post['created_at']): ?>
        &middot; Updated <?= htmlspecialchars($post['updated_at']) ?>
      <?php endif; ?>
    </p>
    
    <?php 
    // Check if an image is assigned to the post and exists in the storage directory
    if (!empty($post['image']) && file_exists(__DIR__ . '/uploads/posts/' . $post['image'])): 
    ?>
      <div class="mb-4">
        <img src="uploads/posts/<?= htmlspecialchars($post['image']) ?>" alt="<?= htmlspecialchars($post['title']) ?>" class="img-fluid rounded" style="max-height: 400px; width: 100%; object-fit: cover;">
      </div>
    <?php endif; ?>
    
    <div><?= nl2br(htmlspecialchars($post['content'])) ?></div>

    <hr>
    <h4>Comments</h4>
    <?php if (empty($comments)): ?>
      <p>No comments yet.</p>
    <?php else: ?>
      <?= CommentTree::render(CommentTree::build($comments)) ?>
    <?php endif; ?>

    <?php 
    // Display the comment submission form only if the user is authenticated
    if ($auth->currentUser()): 
    ?>
      <hr>
      <h5>Add a Comment</h5>
      <form method="post" action="create_comment.php">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
        <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
        <input type="hidden" name="parent_id" id="parent_id_field" value="">
        <div class="mb-3">
          <textarea name="content" class="form-control" rows="4" placeholder="Type your comment here..."></textarea>
        </div>
        <button class="btn btn-primary">Submit Comment</button>
      </form>

      <script>
        // JavaScript logic to handle showing/hiding reply forms inline
        document.addEventListener('click', function(e){
          if (e.target && e.target.matches('.reply-link')){
            e.preventDefault();
            var id = e.target.getAttribute('data-comment-id');
            var form = document.getElementById('reply-form-' + id);
            if (!form) return;
            if (form.classList.contains('d-none')) {
              form.classList.remove('d-none');
              form.scrollIntoView({behavior:'smooth', block:'center'});
            } else {
              form.classList.add('d-none');
            }
          }
        });
      </script>
    <?php else: ?>
      <p><a href="login.php">Login</a> to add a comment.</p>
    <?php endif; ?>
  </div>
</div>

<?php 
// Include the standard footer template
include __DIR__ . '/../templates/footer.php'; 
?>