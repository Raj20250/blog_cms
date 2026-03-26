<?php

class UserRepository {
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
// Create a new user
    public function create(array $data): int
    {  
        $sql = 'INSERT INTO users (username, email, password, role_id, display_name) VALUES (:username, :email, :password, :role_id, :display_name)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':username' => $data['username'],
            ':email' => $data['email'],
            ':password' => $data['password'],
            ':role_id' => $data['role_id'] ?? 3,
            ':display_name' => $data['display_name'] ?? null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    // Find a user by email
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Find a user by ID
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }


    // Update user role
    public function updateRole(int $id, int $roleId): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET role_id = :role WHERE id = :id');
        return $stmt->execute([':role' => $roleId, ':id' => $id]);
    }


    // Update user profile
    public function update(int $id, array $data): bool
    {
        $allowed = ['display_name', 'email', 'phone', 'profile_image'];
        $fields = [];
        $params = [':id' => $id];

        // Build dynamic SQL based on provided data
        foreach ($data as $key => $value) {
            if (in_array($key, $allowed)) {
                $fields[] = "$key = :$key";
                $params[":$key"] = $value;
            }
        }

        if (empty($fields)) {
            return false;
        }
//  Update user in database
        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    
    public function countAll(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM users');
        return (int)$stmt->fetchColumn();
    }


    // Find all users with pagination
    public function findAllPaginated(int $limit = 10, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare('SELECT u.id, u.username, u.email, u.phone, u.profile_image, u.role_id, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

?>