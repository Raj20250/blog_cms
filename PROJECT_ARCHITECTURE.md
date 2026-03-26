# Project Architecture & Design Patterns

This project is a simple PHP blog/CMS that uses a small layered architecture and keeps dependencies minimal. It prioritizes clarity over framework complexity.

---

## 1) Folder Structure (Actual)

```
.
├── app/
│   ├── Core/
│   │   └── Database.php          # Singleton PDO connection
│   ├── Repositories/            # Data access layer (DB queries)
│   │   ├── CommentRepository.php
│   │   ├── PostRepository.php
│   │   └── UserRepository.php
│   └── Services/                # Business logic utils
│       ├── AuthService.php
│       └── PostService.php
├── config/
│   └── config.php               # .env loader + config array
├── helpers/
│   ├── CommentTree.php          # Nested comment renderer
│   ├── Csrf.php                 # CSRF token helper
│   ├── Pagination.php           # Pagination helper
│   └── Validator.php            # Basic form validation helpers
├── public/                      # Webroot (entry points)
│   ├── admin_users.php
│   ├── create_comment.php
│   ├── create_post.php
│   ├── delete_comment.php
│   ├── delete_post.php
│   ├── edit_post.php
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── post.php
│   ├── profile.php
│   ├── register.php
│   └── update_role.php
├── storage/
│   └── uploads/                 # Uploaded images (posts + profiles)
├── templates/
│   ├── footer.php
│   └── header.php
├── tests/
│   └── README.md
├── README.md
├── PROJECT_ARCHITECTURE.md
├── require.php
└── require.php
```

> Note: There is no dedicated MVC controller layer; the public entry points act as thin controllers that orchestrate services and render templates.

---

## 2) Core Concepts & Design Patterns

### A) Singleton (Database Connection)

**File:** `app/Core/Database.php`

This class ensures only one PDO connection is created and reused throughout the request.

### B) Repository Pattern

**Files:** `app/Repositories/*.php`

Repositories contain all SQL queries for a given entity (Users, Posts, Comments). This keeps database logic separated from business rules.

### C) Service Layer

**Files:** `app/Services/*.php`

Services encapsulate business logic (authentication, authorization, post creation/updating) and call repositories as needed.

### D) Helpers

Utilities such as CSRF tokens, pagination rendering, validation, and nested comment rendering are kept in `helpers/`.

---

## 3) Data Flow (High Level)

1. Browser makes a request to `public/*.php`
2. Entry point loads `config/config.php` and creates a PDO connection via `Database::getInstance()`
3. Entry point instantiates repositories and services (AuthService, PostService)
4. Services perform business logic + permission checks and call repositories to query/modify the database
5. Templates (`templates/header.php`, `templates/footer.php`) render the HTML response

---

## 4) Key Files (What Does What)

- `public/index.php`: List posts with search + pagination
- `public/post.php`: Show a single post + comment thread
- `public/create_post.php`: Create new post (authors/admin)
- `public/edit_post.php`: Edit post (owners/admin)
- `public/register.php`, `public/login.php`: Authentication
- `helpers/CommentTree.php`: Builds a nested comment structure for rendering

---

## 5) Extension Points

- Add a router to replace multiple entry files with clean URI routing
- Add a dedicated `Controllers/` folder for clean separation if the code grows
- Add a migration tool (e.g., Phinx) to manage schema changes
- Add a templating engine (Twig, Plates) for better view separation

---

## 6) Notes

- This project is intentionally simple and is meant to be a learning/reference project.
- Use `role_id` values to determine access:
  - `1` = admin
  - `2` = author
  - `3` = reader
- `slugify()` - Converts title to URL-friendly format

---

### **D. MVC-like Pattern** (Used in Public folder)
**Files:** `public/*.php`

Each file acts as:
1. **Controller** - Receives request, calls Service/Repository
2. **View** - Returns HTML to browser

```php
// public/create_post.php acts like Controller
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Business Logic (calls Service)
    $postId = $postService->createPost($data, $user['id']);
    header('Location: ...');
    exit;
}

// And also acts like View
include __DIR__ . '/../templates/header.php';
// ... HTML form ...
include __DIR__ . '/../templates/footer.php';
```

---

## 3. CONFIGURATION & DATABASE SETUP

### **.env & .env.example** (Laravel Style)
**What are they?**
- `.env` - Contains ACTUAL database credentials (KEEP PRIVATE)
- `.env.example` - Template showing what variables are needed

**Status in This Project:** NOT USED YET (Using config.php instead)

**If You Want to Add .env Support:**
```php
// config/config.php would read from .env like:
$host = $_ENV['DB_HOST'] ?? 'localhost';
```

---

### **config/config.php** (Current Method)
**Purpose:** Single source of truth for all configuration

```php
$config = [
    'db' => [
        'host' => 'localhost',      // MySQL server
        'name' => 'crud_class',     // Database name
        'user' => 'root',           // MySQL username
        'pass' => '',               // MySQL password
        'charset' => 'utf8mb4'      // Character encoding
    ]
];
```

**Why require it twice in index.php?**
```php
require_once __DIR__ . '/../config/config.php';  // Load file
$config = require __DIR__ . '/../config/config.php';  // Get returned array
```

First line: Ensures file is loaded only once (prevent errors)  
Second line: Gets the `$config` array to use in code

---

### **Database Connection Flow**

```
1. config/config.php ← Contains DB credentials
   ↓
2. app/Core/Database.php ← Uses config to create connection
   ↓
3. Repositories (UserRepository, etc.) ← Use Database::getInstance()
   ↓
4. Services (AuthService, PostService) ← Use Repositories
   ↓
5. public/*.php ← Uses Services to get/save data
```

---

## 4. COMPLETE DATA FLOW (Request to Response)

### **Example: User Creates a Post**

```
1. USER ENTERS DATA
   ↓
2. public/create_post.php (Frontend)
   - Displays form in HTML
   - Receives POST request
   - Validates input with Validator helper
   - Calls: $postService->createPost($data, $userId)
   ↓
3. app/Services/PostService.php (Business Logic)
   - Generates slug: "My Post Title" → "my-post-title"
   - Adds userId to data
   - Calls: $this->posts->create($data)
   ↓
4. app/Repositories/PostRepository.php (Database Access)
   - Prepares SQL: INSERT INTO posts (...)
   - Binds parameters (prevent SQL injection)
   - Executes query
   - Returns post ID
   ↓
5. POST-Redirect-GET Pattern
   - Redirects to: edit_post.php?id=15&success=1
   - Prevents form re-submission
   ↓
6. BROWSER SHOWS RESULT
   - Page reloads with success message
   - User can edit post safely
```

---

## 5. SPECIAL METHODS & CONCEPTS YOU NEED TO LEARN

### **Already Know ✓**
- Classes, Objects, Inheritance
- Static methods, `__DIR__`
- Polymorphism, Encapsulation
- Abstract classes, Interfaces
- Access modifiers (public, private, protected)
- Singleton Design Pattern
- Repository Design Pattern (learning)

### **NEW - You Must Learn**

#### **1. Service Layer Pattern** (Facade Pattern)
- Abstraction between Controller and Repository
- Contains business logic
- Example: `AuthService->checkRole()`, `PostService->slugify()`

#### **2. POST-Redirect-GET Pattern**
```php
// Wrong: Shows form re-submission warning
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postService->createPost($data);
    $success = true;
}

// Correct: Prevents re-submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postService->createPost($data);
    header('Location: create_post.php?success=1');
    exit;
}

$success = isset($_GET['success']) && $_GET['success'] == 1;
```

#### **3. PDO (PHP Data Objects)**
```php
$stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();
```

**Why PDO?**
- Prevents SQL injection (parameterized queries)
- Works with multiple databases (MySQL, PostgreSQL, etc.)
- Better error handling

#### **4. slugify() Method**
```php
private function slugify(string $text): string {
    $text = preg_replace('~[^\pL0-9]+~u', '-', $text);
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    if (empty($text)) return 'n-a-'.time();
    return $text;
}
```
**Purpose:** Converts "My First Post" → "my-first-post" (URL-friendly)

#### **5. Password Hashing (In Register)**
```php
password_hash($password, PASSWORD_BCRYPT)  // Create hash
password_verify($input, $hash)              // Verify password
```

#### **6. Session Handling**
```php
session_start();
$_SESSION['user_id'] = $id;    // Store in session
$_SESSION['user_id'] ?? null;  // Retrieve from session
```

#### **7. CSRF Token Protection**
```php
// helpers/Csrf.php
Csrf::token()   // Generate token
Csrf::verify()  // Verify token from form
```

#### **8. File Upload Handling**
```php
if (!empty($_FILES['image']['name'])) {
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array(strtolower($ext), $allowed)) {
        $errors['image'] = 'Only images allowed';
    }
    move_uploaded_file($file['tmp_name'], $uploadDir . $filename);
}
```

#### **9. Pagination Logic**
```php
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;
$offset = ($page - 1) * $perPage;
$total = $postRepo->countAll();
$totalPages = ceil($total / $perPage);
```

---

## 6. REQUIRED KNOWLEDGE TO BUILD THIS PROJECT BY HEART

### **Essential PHP Concepts**
- ✓ OOP: Classes, Objects, Inheritance
- ✓ Static methods & properties
- ✓ Access modifiers (public, private, protected)
- ✓ Abstract classes & Interfaces
- ✓ Trait (for code reuse)

### **Design Patterns**
- ✓ Singleton Pattern (Database)
- ✓ Repository Pattern
- **NEW** Service Layer Pattern
- **NEW** POST-Redirect-GET Pattern
- **NEW** Facade Pattern (Services)

### **Database & SQL**
- ✓ SQL basics (SELECT, INSERT, UPDATE, DELETE)
- **NEW** PDO Prepared Statements
- **NEW** Join statements (INNER JOIN)

### **Web Development Concepts**
- ✓ HTTP methods (GET, POST)
- ✓ Form submission & validation
- **NEW** POST-Redirect-GET
- **NEW** CSRF tokens
- **NEW** Session management
- **NEW** Password hashing

### **PHP Built-in Functions You'll Use**
```php
// String functions
strlen(), substr(), trim(), strtolower(), htmlspecialchars()
str_replace(), preg_replace(), iconv(), pathinfo()

// Array functions
array_merge(), isset(), empty(), in_array(), count()

// File functions
file_exists(), move_uploaded_file(), unlink()

// Date/Time
time(), date()

// Regex
preg_replace(), preg_match()

// Password
password_hash(), password_verify()

// Session
session_start(), $_SESSION

// Headers
header(), http_response_code()
```

---

## 7. STEP-BY-STEP LEARNING PATH

### **Phase 1: Foundation** (1-2 weeks)
1. Learn PDO and prepared statements
2. Learn POST-Redirect-GET pattern
3. Learn Service Layer Pattern
4. Practice CSRF tokens and password hashing

### **Phase 2: Build Core** (1 week)
1. Create Database.php (Singleton)
2. Create BaseRepository with common methods
3. Create UserRepository
4. Create AuthService

### **Phase 3: Build Features** (1-2 weeks)
1. Create PostRepository & PostService
2. Create CommentRepository
3. Build public/index.php (list posts)
4. Build create_post.php, edit_post.php, delete_post.php

### **Phase 4: Polish** (1 week)
1. Add helpers (Validator, Csrf, Pagination)
2. Add error handling
3. Add image upload
4. Test everything

### **Phase 5: Advanced** (Optional)
1. Add .env support
2. Add logging
3. Add email notifications
4. Add caching

---

## 8. YOUR UNDERSTANDING IS CORRECT ✓

> ".env, config, database have relationship → build first → then helpers → then repositories → then services → then public files"

**Exactly Right!**

```
Setup Phase:
├─ 1. .env / config.php (database credentials)
├─ 2. Database.php (connection)
├─ 3. Create database & tables (migrations)

Core Layers:
├─ 4. Helpers (Validator, Csrf, Pagination)
├─ 5. Repositories (data access)
├─ 6. Services (business logic)

User Interface:
└─ 7. Public files (forms, displays)
```

---

## 9. SUMMARY TABLE

| Component | Pattern | Purpose | Example |
|-----------|---------|---------|---------|
| Database.php | Singleton | Ensure one connection | `Database::getInstance()` |
| Repositories | Repository | Abstract DB queries | `UserRepository->findById()` |
| Services | Service Layer | Business logic | `PostService->createPost()` |
| Public files | MVC | Controller + View | `create_post.php` |
| Helpers | Utility | Reusable functions | `Validator::email()` |
| Config | Configuration | App settings | Database credentials |

---

## 10. FILE DEPENDENCY GRAPH

```
config/config.php
    ↓
app/Core/Database.php
    ↓
app/Repositories/*.php
    ↓
app/Services/*.php
    ↓
public/*.php ← uses helpers/*.php
    ↓
templates/{header,footer}.php
```

---

**Now you understand:**
- ✓ Why each folder exists
- ✓ What design patterns are used
- ✓ How data flows through layers
- ✓ What you need to learn
- ✓ The correct order to build projects
- ✓ Why code is organized this way

You're ready to build this project from scratch!
