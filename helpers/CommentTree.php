<?php

class CommentTree {
    // Build a tree from flat comments array
    public static function build(array $comments): array
    {
        $children = []; // temporary array to hold comments indexed by id
       $tree = []; // final tree structure
        foreach ($comments as $c) {   // add children array to each comment
            $c['children'] = []; // index by id for easy lookup
            $children[$c['id']] = $c; // index by id for easy lookup
        }
        foreach ($children as $id => $node) { // link children to parents
            $parent = $node['parent_id']; // if has parent, add to its children, otherwise add to root of tree
            if ($parent && isset($children[$parent])) { // if has parent, add to its children
                $children[$parent]['children'][] = &$children[$id]; // use reference to keep tree structure
            } else {
                $tree[] = &$children[$id]; // add to root of tree
            }
        }
        return $tree;
    }

    // Render tree recursively (returns HTML string)
    public static function render(array $tree): string
    {
        $html = '';
        foreach ($tree as $node) {
            // access session to determine if current user can delete or reply
            if (session_status() === PHP_SESSION_NONE) session_start();
            $currentUserId = $_SESSION['user_id'] ?? null;
            $currentRoleId = $_SESSION['role_id'] ?? null;
            $author = htmlspecialchars($node['display_name'] ?: $node['username']);
            $content = nl2br(htmlspecialchars($node['content']));
            $created = htmlspecialchars($node['created_at']);
            $updated = htmlspecialchars($node['updated_at'] ?? '');
            $html .= "<div class=\"card mb-2\"><div class=\"card-body\">";
            $html .= "<strong>{$author}</strong> <small class=\"text-muted\">{$created}";
            if (!empty($updated) && $updated !== $created) {
                $html .= " (edited {$updated})";
            }
            $html .= "</small>";
            $html .= "<div class=\"mt-2\">{$content}</div>";
            // add reply link/form and delete link if allowed
            $html .= '<div class="mt-2">';
            if ($currentUserId) {
                // inline reply form (hidden by default)
                $html .= '<a href="#" class="me-2 reply-link" data-comment-id="' . $node['id'] . '">Reply</a>';
            }
            if ($currentUserId && ($currentRoleId == 1 || $currentUserId == $node['user_id'])) {
                $html .= ' <a href="delete_comment.php?id=' . $node['id'] . '" onclick="return confirm(\'Delete comment?\')" class="text-danger ms-2">Delete</a>';
            }
            // reply form
            if ($currentUserId) { // only show if logged in
                $html .= '<form method="post" action="create_comment.php" class="mt-2 d-none reply-form" id="reply-form-' . $node['id'] . '">';
                $html .= '<input type="hidden" name="_csrf" value="' . htmlspecialchars(\Csrf::token()) . '">';
                $html .= '<input type="hidden" name="post_id" value="' . intval($node['post_id']) . '">';
                $html .= '<input type="hidden" name="parent_id" value="' . intval($node['id']) . '">';
                $html .= '<div class="mb-2"><textarea name="content" class="form-control" rows="3"></textarea></div>';
                $html .= '<button class="btn btn-sm btn-primary">Reply</button>';
                $html .= '</form>';
            }
            $html .= '</div>';
            if (!empty($node['children'])) {// render children recursively
                $html .= "<div class=\"ms-3 mt-3\">" . self::render($node['children']) . "</div>";
            }
            $html .= "</div></div>";
        }
        return $html;
    }
}

?>