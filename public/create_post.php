<?php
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
$postRepo = new PostRepository($db);
$commentRepo = new CommentRepository($db);
$postService = new PostService($postRepo, $commentRepo);

// Only authors (2) and admins (1) can create posts
if (!$auth->checkRole([1,2])) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden';
    exit;
}

$errors = [];
$success = false;
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf'] ?? null)) { // Basic CSRF protection
        $errors[] = 'Invalid CSRF token';
    }
    $data = [
      // Sanitize inputs to prevent XSS. We will also validate length and required fields.
      'title' => Validator::sanitize($_POST['title'] ?? ''), 
      'content' => Validator::sanitize($_POST['content'] ?? ''),
      'status' => $_POST['status'] ?? 'draft'
    ];
    // Validate required fields and length
    $errors = array_merge($errors, Validator::required($data, ['title','content']));
    if (!isset($errors['title']) && !Validator::minLength($data['title'], 3)) {
      $errors['title'] = 'Title must be at least 3 characters';
    }
    if (!isset($errors['content']) && !Validator::minLength($data['content'], 10)) {
      $errors['content'] = 'Content must be at least 10 characters';
    }
    
    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];
        $uploadDir = __DIR__ . '/uploads/posts/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
    // Validate file type and size
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array(strtolower($ext), $allowed)) {
          $errors['image'] = 'Only images are allowed (JPG, PNG, GIF)';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
          $errors['image'] = 'File must be less than 5MB';
        } else {
          $filename = time() . '_' . uniqid() . '.' . $ext;
          if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            $data['image'] = $filename;
          } else {
            $errors['image'] = 'Image upload failed';
          }
        }
    }
    
    if (empty($errors)) {
        try {
            $user = $auth->currentUser();
            $postId = $postService->createPost($data, (int)$user['id']);
            // POST-Redirect-GET to prevent form re-submission warning
            header('Location: create_post.php?success=1');
            exit;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Check for success flag from redirect
$success = isset($_GET['success']) && $_GET['success'] == 1;

include __DIR__ . '/../templates/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8">
    <h3>Create Post</h3>
    <?php if ($success): ?>
      <div class="alert alert-success">Post created. <a href="index.php">View posts</a></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger"><?php foreach ($errors as $err) echo htmlspecialchars($err).'<br>';?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
      <div class="mb-3">
        <label class="form-label">Title</label>
        <input class="form-control" name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Content</label>
        <textarea class="form-control" name="content" rows="6"><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Image</label>
        <input type="file" name="image" class="form-control" accept="image/*">
        <small class="text-muted">Optional. Max 5MB. Formats: JPG, PNG, GIF</small>
      </div>
      <div class="mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="draft">Draft</option>
          <option value="published">Published</option>
        </select>
      </div>
      <button class="btn btn-primary">Create</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../templates/footer.php';
