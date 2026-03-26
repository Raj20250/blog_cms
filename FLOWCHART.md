# Application Flowchart (Text)

This file describes the main request flows in the project. You can paste it into an AI image generator or use it as a reference to draw the full flowchart.

---

## 1) General Request Flow

```
[Browser] --> (HTTP Request) --> [public/*.php]
                                |
                                v
                        [config/config.php]
                                |
                                v
                     [app/Core/Database.php]
                                |
                                v
                    [PDO connection (singleton)]
                                |
                                v
        [Repositories (User/Post/Comment) + Services]
              |                             |
              |---> [Service checks auth/permissions]
              |                             |
              |                             v
              |                   [Repository executes SQL]
              |                             |
              |                             v
              |                     [MySQL / MariaDB]
              |                             |
              |                             v
              |                       [Query result]
              |                             |
              v                             v
        [Service applies business rules]  <---
              |
              v
       [View vars set and templates rendered]
              |
              v
     [templates/header.php + page + footer.php]
              |
              v
        [HTML Response back to Browser]
```

---

## 2) Login / Authentication Flow

```
[Browser] --> GET /login.php
                     |
                     v
          [login.php renders form]
                     |
                     v
[Browser] -- POST /login.php (email+pass) --> [login.php]
                     |
                     v
           [AuthService->login()]
                     |
         (find user by email, verify password)
                     |
              [session created]
                     |
                     v
           [redirect to index.php]
```

---

## 3) Post CRUD Flow (Create/Edit/Delete)

```
[Browser] --> GET /create_post.php
                     |
              (auth: author/admin)
                     |
           [render create post form]
                     |
[Browser] -- POST /create_post.php --> [create_post.php]
                     |
           [AuthService->currentUser()] (get user id)
                     |
          [PostService->createPost(data, userId)]
                     |
         [PostRepository->create() -> INSERT into posts]
                     |
                    [DB]
                     |
             [redirect to post.php?id=XYZ]
```

For edit/delete, the steps are similar but include:
- Load existing post (PostService->getPost)
- Permission check: owner or admin (PostService->updatePost/deletePost)

---

## 4) Comment Flow (Threaded Comments)

```
[Browser] --> POST /create_comment.php (post_id, parent_id?, content)
                     |
       [AuthService->currentUser() -> user_id]
                     |
        [PostService->addComment(data, user_id)]
                     |
      [CommentRepository->create() -> INSERT into comments]
                     |
                    [DB]
                     |
          [redirect back to post.php?id=...]
```

Rendering comments on `post.php` uses `helpers/CommentTree.php` to build a nested tree and render replies.

---

## 5) Admin User Management Flow

```
[Browser] --> GET /admin_users.php (admin only)
                     |
         [AuthService->checkRole([1])] (role_id=1)
                     |
       [UserRepository->findAll()] (list users)
                     |
          [render admin user table]
                     |
[Browser] --> POST /update_role.php (admin only)
                     |
        [AuthService->checkRole([1])] (admin guard)
                     |
      [UserRepository->update(user_id, ['role_id' => ...])]
                     |
                    [DB]
                     |
           [redirect back to admin_users.php]
```
