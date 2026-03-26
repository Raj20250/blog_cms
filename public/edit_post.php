<?php
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/PostRepository.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Services/PostService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../helpers/Csrf.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../app/Repositories/CommentRepository.php';

$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);
// instantiate comment repo properly
$postRepo = new PostRepository($db);
$commentRepo = new CommentRepository($db);
$postService = new PostService($postRepo, $commentRepo);

if (!$auth->currentUser()) { header('Location: login.php'); exit; }
$user = $auth->currentUser();
$isAdmin = $auth->checkRole([1]);

$id = (int)($_GET['id'] ?? 0);
$post = $postService->getPost($id, $user['id'], $isAdmin);
if (!$post) { header('HTTP/1.1 404 Not Found'); echo 'Post not found'; exit; }

// permission
if (!$isAdmin && $post['user_id'] != $user['id']) { header('HTTP/1.1 403 Forbidden'); echo 'Forbidden'; exit; }

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_csrf'] ?? null)) { $errors[] = 'Invalid CSRF token'; }
    $data = [
      'title' => Validator::sanitize($_POST['title'] ?? ''),
      'content' => Validator::sanitize($_POST['content'] ?? ''),
      'status' => $_POST['status'] ?? 'draft',
      'slug' => $postService->slugify(Validator::sanitize($_POST['title'] ?? ''))
    ];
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

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array(strtolower($ext), $allowed)) {
          $errors['image'] = 'Only images are allowed (JPG, PNG, GIF)';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
          $errors['image'] = 'File must be less than 5MB';
        } else {
          $filename = time() . '_' . uniqid() . '.' . $ext;
          if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            // Delete old image if exists
            if ($post['image'] && file_exists($uploadDir . $post['image'])) {
              unlink($uploadDir . $post['image']);
            }
            $data['image'] = $filename;
          } else {
            $errors['image'] = 'Image upload failed';
          }
        }
    }
    
    if (empty($errors)) {
        try {
            $postService->updatePost($id, $data, (int)$user['id'], $isAdmin);
            // POST-Redirect-GET to prevent form re-submission warning
            header('Location: edit_post.php?id=' . $id . '&success=1');
            exit;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Check for success flag from redirect
$success = isset($_GET['success']) && $_GET['success'] == 1;
if ($success) {
    $post = $postService->getPost($id, $user['id'], $isAdmin);
}

include __DIR__ . '/../templates/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8">
    <h3>Edit Post</h3>
    <?php if ($success): ?>
      <div class="alert alert-success">Post updated.</div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><?php foreach ($errors as $err) echo htmlspecialchars($err).'<br>';?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
      <div class="mb-3">
        <label class="form-label">Title</label>
        <input class="form-control" name="title" value="<?= htmlspecialchars($post['title']) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Content</label>
        <textarea class="form-control" name="content" rows="6"><?= htmlspecialchars($post['content']) ?></textarea>
      </div>
      
      <?php if (!empty($post['image']) && file_exists(__DIR__ . '/../storage/uploads/posts/' . $post['image'])): ?>
        <div class="mb-3">
          <label class="form-label">Current Image</label>
          <div>
            <img src="../storage/uploads/posts/<?= htmlspecialchars($post['image']) ?>" alt="Post image" class="img-fluid rounded" style="max-height: 200px;">
          </div>
        </div>
      <?php endif; ?>
      
      <div class="mb-3">
        <label class="form-label">New Image</label>
        <input type="file" name="image" class="form-control" accept="image/*">
        <small class="text-muted">Optional. Max 5MB. Formats: JPG, PNG, GIF</small>
      </div>
      
      <div class="mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="draft" <?= $post['status']==='draft' ? 'selected' : '' ?>>Draft</option>
          <option value="published" <?= $post['status']==='published' ? 'selected' : '' ?>>Published</option>
        </select>
      </div>
      <button class="btn btn-primary">Update</button>
      <a class="btn btn-danger" href="delete_post.php?id=<?= $post['id'] ?>" onclick="return confirm('Are you sure?')">Delete</a>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../templates/footer.php';
