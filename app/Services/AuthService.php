<?php

class AuthService {
    
    private UserRepository $users;
    private PDO $pdo;
// Constructor
    public function __construct(UserRepository $users, PDO $pdo)
    {
        $this->users = $users;
        $this->pdo = $pdo;
        if (session_status() === PHP_SESSION_NONE) session_start();// Start session if not already started
    }
// User registration
    public function register(array $data): int
    {
        // basic validation should be done outside or via Validator
        if ($this->users->findByEmail($data['email'])) {
            throw new InvalidArgumentException('Email already registered');
        }
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);// Hash password
        $userId = $this->users->create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $hash,
            'role_id' => $data['role_id'] ?? 3,
            'display_name' => $data['display_name'] ?? null,
        ]);
        return $userId;
    }

    public function login(string $email, string $password): bool
    {
        $user = $this->users->findByEmail($email);
        if (!$user) return false;
        if (password_verify($password, $user['password'])) {
            // regenerate session id
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role_id'] = $user['role_id'];

            // Make username/display name available to templates
            $_SESSION['username'] = $user['username'];
            $_SESSION['display_name'] = $user['display_name'] ?? null;

            return true;
        }
        return false;
    }

    public function logout(): void
    {   // Clear session data
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();// Delete session cookie
            setcookie(session_name(), '', time() - 42000,// 
                $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    // Get current logged in user
    public function currentUser(): ?array
    {
        if (isset($_SESSION['user_id'])) {
            return $this->users->findById((int)$_SESSION['user_id']);
        }
        return null;
    }
// Check if user is logged in
    public function checkRole(array $allowedRoles): bool
    {
        if (!isset($_SESSION['role_id'])) return false;
        return in_array((int)$_SESSION['role_id'], $allowedRoles, true);
    }
}

?>