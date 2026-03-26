<?php
// app/Services/PostService.php
class PostService {
    private PostRepository $posts;
    private CommentRepository $comments;
// Constructor
    public function __construct(PostRepository $posts, CommentRepository $comments)
    {
        $this->posts = $posts;
        $this->comments = $comments;
    }
// Create a new post
    public function createPost(array $data, int $userId): int
    {
        // generate a simple slug
        $slug = $this->slugify($data['title']); // Generate slug from title
        $data = array_merge($data, ['user_id' => $userId, 'slug' => $slug]);// add user_id and slug
        return $this->posts->create($data);// create post
    }
//  Update a post
    public function updatePost(int $id, array $data, int $userId, bool $isAdmin = false): bool
    {   // Check if post exists and permission
        $post = $this->posts->findById($id);
        if (!$post) throw new InvalidArgumentException('Post not found'); // check existence
        if (!$isAdmin && $post['user_id'] != $userId) throw new RuntimeException('Permission denied'); // check permission
        return $this->posts->update($id, $data);// update post
    }
// Delete a post
    public function deletePost(int $id, int $userId, bool $isAdmin = false): bool// Delete a post
    {
        $post = $this->posts->findById($id);
        if (!$post) throw new InvalidArgumentException('Post not found');
        // Check permission: only admin or post owner can delete
        if (!$isAdmin && $post['user_id'] != $userId) throw new RuntimeException('Permission denied');
        return $this->posts->delete($id);
    }
//  Get a single post by ID
    public function getPost(int $id, ?int $userId = null, bool $isAdmin = false): ?array
    {
        $post = $this->posts->findById($id);
        if (!$post) {
            return null;
        }

        // Only admins or the post author can view drafts.
        if ($post['status'] === 'draft' && !$isAdmin && $post['user_id'] !== $userId) {
            return null;
        }

        return $post;
    }
// List posts with pagination and optional search
    public function listPosts(int $page = 1, int $perPage = 10, ?string $search = null, ?int $userId = null, bool $isAdmin = false): array
    { // Calculate offset for pagination
        $offset = ($page - 1) * $perPage;
        $data = $this->posts->findAll($perPage, $offset, $search, $userId, $isAdmin); // Get paginated posts with optional search
        $total = $this->posts->countAll($search, $userId, $isAdmin); // Get total count for pagination
        return ['data' => $data, 'total' => $total, 'perPage' => $perPage, 'page' => $page]; // Return paginated result
    }
// Add comment to a post
    public function addComment(array $data, int $userId): int
    {
        $data['user_id'] = $userId;
        return $this->comments->create($data);
    }
// Get comments for a post
    public function getComments(int $postId): array
    {
        return $this->comments->findByPostId($postId);
    }
// Simple slug generator
    public function slugify(string $text): string
    {     // replace non letter or digits by -
        $text = preg_replace('~[^\pL0-9]+~u', '-', $text); // transliterate
        $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text); // remove unwanted characters
        $text = preg_replace('~[^-\w]+~', '', $text); // trim
        $text = trim($text, '-'); // remove duplicate -
        $text = preg_replace('~-+~', '-', $text); // lowercase
        $text = strtolower($text); // return n-a if empty
        if (empty($text)) return 'n-a-'.time(); // add timestamp to ensure uniqueness
        return $text; // return slug
    }
}

?>