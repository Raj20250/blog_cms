<?php
require_once __DIR__ . '/../config/config.php';
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Services/AuthService.php';

$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);
$currentUser = $auth->currentUser();

if (!$currentUser) {
    header('Location: login.php');
    exit;
}

$user = $userRepo->findById($currentUser['id']);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'display_name' => trim($_POST['display_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
    ];

    // Handle image upload
    if (!empty($_FILES['profile_image']['name'])) {
        $file = $_FILES['profile_image'];
        $uploadDir = __DIR__ . '/uploads/profiles/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

          $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
          $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
          if (!in_array(strtolower($ext), $allowed)) {
            $error = 'Only images are allowed (JPG, PNG, GIF)';
          } elseif ($file['size'] > 2 * 1024 * 1024) {
            $error = 'File must be less than 2MB';
          } else {
            $filename = time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
              // Delete old image if exists
              if ($user['profile_image'] && file_exists($uploadDir . $user['profile_image'])) {
                unlink($uploadDir . $user['profile_image']);
              }
              $data['profile_image'] = $filename;
            } else {
              $error = 'Image upload failed';
            }
          }
    }

    if (!$error) {
        if ($userRepo->update($user['id'], $data)) {
          $message = 'Profile updated successfully';
          $user = $userRepo->findById($user['id']);
        } else {
          $error = 'Update failed';
        }
    }
}

   $profileImagePath = 'uploads/profiles/' . htmlspecialchars($user['profile_image'] ?? '');

include __DIR__ . '/../templates/header.php';
?>
<div class="row">
  <div class="col-md-8">
    <h2>My Profile</h2>

    <?php if ($message): ?>
      <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
      <div class="card-body">
        <div class="row">
          <div class="col-md-3 text-center">
            <?php if ($user['profile_image'] && file_exists(__DIR__ . '/uploads/profiles/' . $user['profile_image'])): ?>
            
          
              <img src="<?= $profileImagePath ?>" alt="Profile" class="img-fluid rounded-circle" style="max-width: 150px; max-height: 150px; object-fit: cover;">
            <?php else: ?>
              <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 150px; height: 150px; margin: 0 auto;">
                <span><?= strtoupper(substr($user['username'], 0, 1)) ?></span>
              </div>
            <?php endif; ?>
          </div>
          <div class="col-md-9">
            <h4><?= htmlspecialchars($user['display_name'] ?: $user['username']) ?></h4>
            <p><strong>Username:</strong> <?= htmlspecialchars($user['username']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($user['phone'] ?: 'Not provided') ?></p>
            <p><strong>Role:</strong> 
              <?php
                $roles = [1 => 'Admin', 2 => 'Author', 3 => 'Reader'];
                echo htmlspecialchars($roles[$user['role_id']] ?? 'Unknown');
              ?>
            </p>
            <p><strong>Member since:</strong> <?= htmlspecialchars(date('Y-m-d H:i', strtotime($user['created_at']))) ?></p>
            <p><strong>Last updated:</strong> <?= $user['updated_at'] ? htmlspecialchars(date('Y-m-d H:i', strtotime($user['updated_at']))) : 'Never' ?></p>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h5>Edit Information</h5>
      </div>
      <div class="card-body">
        <form method="post" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label">Full name</label>
            <input type="text" name="display_name" class="form-control" value="<?= htmlspecialchars($user['display_name'] ?? '') ?>">
          </div>

          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="03001234567">
          </div>

          <div class="mb-3">
            <label class="form-label">Profile image</label>
            <input type="file" name="profile_image" class="form-control" accept="image/*">
            <small class="text-muted">Max 2MB. Formats: JPG, PNG, GIF</small>
          </div>

          <button type="submit" class="btn btn-primary">Save</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../templates/footer.php';
