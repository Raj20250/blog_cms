<?php
// app/Repositories/CommentRepository.php
class CommentRepository {
    private PDO $pdo;
// Constructor
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
// Create a new comment
    public function create(array $data): int
    {// Insert comment into database
        $sql = 'INSERT INTO comments (post_id, user_id, parent_id, content) VALUES (:post_id, :user_id, :parent_id, :content)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':post_id' => $data['post_id'],
            ':user_id' => $data['user_id'],
            ':parent_id' => $data['parent_id'] ?? null,
            ':content' => $data['content'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }
//  Get comments for a post
    public function findByPostId(int $postId): array
    {// Get comments for a specific post
        $stmt = $this->pdo->prepare('SELECT c.*, u.username, u.display_name FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = :post_id ORDER BY c.created_at ASC');
        $stmt->execute([':post_id' => $postId]);
        return $stmt->fetchAll();
    }
// Get a single comment by ID
    public function findById(int $id): ?array
    {// Get a single comment by ID
        $stmt = $this->pdo->prepare('SELECT * FROM comments WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

?>