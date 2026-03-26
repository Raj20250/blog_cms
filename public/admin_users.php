<?php
require_once __DIR__ . '/../config/config.php';
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Repositories/PostRepository.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../helpers/Pagination.php';

$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);

if (!$auth->checkRole([1])) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden';
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$totalUsers = $userRepo->countAll();
$pagination = new Pagination($page, $perPage, $totalUsers);
$users = $userRepo->findAllPaginated($perPage, $pagination->getOffset());

include __DIR__ . '/../templates/header.php';
?>
<div class="row">
  <div class="col-md-10">
    <h3>Manage Users</h3>
    
    <div class="mb-3">
      <p class="text-muted"><?= $pagination->getInfo() ?></p>
    </div>

    <div class="table-responsive">
      <table class="table table-striped">
        <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Phone</th><th>Role</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= $u['id'] ?></td>
              <td><?= htmlspecialchars($u['username']) ?></td>
              <td><?= htmlspecialchars($u['email']) ?></td>
              <td><?= htmlspecialchars($u['phone'] ?: '-') ?></td>
              <td><?= htmlspecialchars($u['role_name']) ?></td>
              <td>
                <form method="post" action="update_role.php" class="d-inline">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <select name="role_id" class="form-select form-select-sm d-inline" style="width:auto;display:inline-block;">
                    <option value="1" <?= $u['role_id']==1? 'selected':'' ?>>Admin</option>
                    <option value="2" <?= $u['role_id']==2? 'selected':'' ?>>Author</option>
                    <option value="3" <?= $u['role_id']==3? 'selected':'' ?>>Reader</option>
                  </select>
                  <button class="btn btn-sm btn-primary">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?= $pagination->render() ?>
  </div>
</div>
<?php include __DIR__ . '/../templates/footer.php';


