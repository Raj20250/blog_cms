<?php
/**
 * Essential file inclusions for configuration and classes
 */
require_once __DIR__ . '/../config/config.php';
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Repositories/UserRepository.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../helpers/Csrf.php';

/**
 * Initializing Database, Repository and Authentication Service
 */
$db = Database::getInstance($config)->getConnection();
$userRepo = new UserRepository($db);
$auth = new AuthService($userRepo, $db);

$errors = [];
$success = false;

/**
 * Handle POST request when user submits the form
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /**
     * Collect and trim input data from the form
     */
    $data = [
        'username'     => trim($_POST['username'] ?? ''),
        'email'        => trim($_POST['email'] ?? ''),
        'password'     => $_POST['password'] ?? '',
        'display_name' => trim($_POST['display_name'] ?? ''),
    ];

    /**
     * Basic validation: Checking required fields
     */
    $errors = Validator::required($data, ['username', 'email', 'password']);
    
    /**
     * Sanitize username to prevent script injections
     */
    $data['username'] = Validator::sanitize($data['username']);

    /**
     * Email format validation
     */
    if (!isset($errors['email']) && !Validator::email($data['email'])) {
        $errors['email'] = 'Invalid email address format';
    }

    /**
     * Password length validation (Minimum 6 characters)
     */
    if (!isset($errors['password']) && !Validator::minLength($data['password'], 6)) {
        $errors['password'] = 'Password must be at least 6 characters';
    }

    /**
     * Verify CSRF token for security
     */
    if (!Csrf::verify($_POST['_csrf'] ?? null)) {
        $errors['_csrf'] = 'Invalid security token';
    }

    /**
     * If no validation errors, proceed with registration
     */
    if (empty($errors)) {
        try {
            /**
             * Final check: Is email already taken?
             */
            if ($userRepo->findByEmail($data['email'])) {
                $errors['email'] = 'This email is already registered';
            } else {
                /**
                 * Call register method from AuthService
                 * Note: AuthService should handle password hashing
                 */
                $auth->register($data);
                $success = true;
            }
        } catch (Exception $e) {
            /**
             * Catch any unexpected database or system errors
             */
            $errors['general'] = 'An error occurred: ' . $e->getMessage();
        }
    }
}

/**
 * Loading the page header
 */
include __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center mt-5">
  <div class="col-md-6">
    <div class="card shadow-sm p-4">
        <h3 class="mb-4">Register</h3>

        <?php if ($success): ?>
          <div class="alert alert-success">
              Registration successful! <a href="login.php" class="alert-link">Click here to Login</a>
          </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <?php foreach ($errors as $err): ?>
              <div><?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
          
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input class="form-control" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" class="form-control" name="password" required>
            <div class="form-text">Minimum 6 characters required</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Display Name</label>
            <input class="form-control" name="display_name" value="<?= htmlspecialchars($_POST['display_name'] ?? '') ?>">
          </div>

          <div class="d-grid">
            <button class="btn btn-primary">Register Now</button>
          </div>
        </form>
    </div>
  </div>
</div>

<?php 
/**
 * Loading the page footer
 */
include __DIR__ . '/../templates/footer.php'; 
?>