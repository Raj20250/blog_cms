<?php

class PostRepository {
    private PDO $pdo;
// Constructor
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
// Create a new post
    public function create(array $data): int
    {// Insert post into database
        $sql = 'INSERT INTO posts (user_id, title, slug, content, image, status) VALUES (:user_id, :title, :slug, :content, :image, :status)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $data['user_id'],// post author
            ':title' => $data['title'],// post title
            ':slug' => $data['slug'], // slug for the post
            ':content' => $data['content'], // post content
            ':image' => $data['image'] ?? null, // image path if any 
            ':status' => $data['status'] ?? 'draft', // post status
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool// Update a post
    { // Update post in database  
        $sql = 'UPDATE posts SET title = :title, slug = :slug, content = :content, image = :image, status = :status WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':content' => $data['content'],
            ':image' => $data['image'] ?? null,
            ':status' => $data['status'] ?? 'draft',
            ':id' => $id,
        ]);
    }

    // Delete a post
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM posts WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
// Find a post by ID
    public function findById(int $id): ?array
    {     // Fetch post with author info
        $stmt = $this->pdo->prepare('SELECT p.*, u.username, u.display_name FROM posts p JOIN users u ON p.user_id = u.id WHERE p.id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }


// Find posts with optional search and pagination. Shows:
    // - all posts for admins
    // - published posts + own posts (drafts or published) for logged-in users
    // - only published posts for guests
    public function findAll(int $limit = 10, int $offset = 0, ?string $search = null, ?int $userId = null, bool $isAdmin = false): array
    {
        $params = [];
        $where = [];

        if ($isAdmin) {
            // Admin sees everything (no status filter).
        } elseif ($userId !== null) {
            // Authors see all their posts (draft or published), plus published posts from others.
            $where[] = '(p.status = "published" OR p.user_id = :uid)';
            $params[':uid'] = $userId;
        } else {
            // Guests see only published posts.
            $where[] = 'p.status = "published"';
        }

        if ($search) {
            $where[] = '(p.title LIKE :s1 OR p.content LIKE :s2)';
            $params[':s1'] = "%$search%";
            $params[':s2'] = "%$search%";
        }

        $sql = 'SELECT p.*, u.username, u.display_name FROM posts p JOIN users u ON p.user_id = u.id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Count posts for pagination matching the same filter rules as findAll
    public function countAll(?string $search = null, ?int $userId = null, bool $isAdmin = false): int
    {
        $params = [];
        $where = [];

        if ($isAdmin) {
            // Admin sees everything (no status filter).
        } elseif ($userId !== null) {
            $where[] = '(status = "published" OR user_id = :uid)';
            $params[':uid'] = $userId;
        } else {
            $where[] = 'status = "published"';
        }

        if ($search) {
            $where[] = '(title LIKE :s1 OR content LIKE :s2)';
            $params[':s1'] = "%$search%";
            $params[':s2'] = "%$search%";
        }

        $sql = 'SELECT COUNT(*) FROM posts';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    // Find posts by user ID with pagination
    public function findByUserId(int $userId, int $limit = 10, int $offset = 0): array
    { 
        $stmt = $this->pdo->prepare('SELECT * FROM posts WHERE user_id = :uid ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

?>