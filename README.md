# Blog CMS (Plain PHP + PDO)

A lightweight blog/CMS application built with plain PHP (no frameworks), PDO, and a simple layered architecture.

## Key Features

- **User authentication** (register/login/logout) with password hashing
- **Role-based access control**
  - Admin (manage users, all posts)
  - Author (create/edit/delete own posts)
  - Reader (view only)
- **Posts**: create, edit, delete, publish/unpublish
- **Comments**: nested/threaded comments (reply to comments)
- **Search + Pagination** for posts
- **CSRF protection**, input validation, and basic security best practices
- **File uploads** (post images and profile images)

##  Requirements

- PHP 7.4+ (PHP 8.0+ recommended)
- MySQL / MariaDB
- PHP extensions: `pdo`, `pdo_mysql`, `mbstring`, `openssl`
- A web server configured to serve the `public/` folder as document root

##  Setup (Quick Start)

1. **Clone the repo**
   ```bash
   git clone <repo> blog-cms
   cd blog-cms
   ```

2. **Create an `.env` file** in the project root (same level as `require.php`):

   ```env
   DB_HOST=127.0.0.1
   DB_NAME=blog_cms
   DB_USER=root
   DB_PASS=
   DB_CHARSET=utf8mb4

   APP_ENV=development
   APP_DEBUG=true
   ```

3. **Create the database** (use the SQL schema below or create your own):

   - Create a database named `blog_cms` (or update `.env` accordingly).
   - Run the schema SQL (see **Database Schema** section below).

4. **Serve the app**

   - Point your web server (Apache/Nginx) to the `public/` folder.
   - OR use the built-in PHP server:
     ```bash
     php -S localhost:8000 -t public
     ```

5. **Register a user**

   - Open `http://localhost:8000/register.php` and create your first user.
   - To make the user an admin, update the user's `role_id` to `1` in the database.

---

## Folder Structure

```
public/                # Entry points (routes)
app/
  Core/               # Database connection (singleton)
  Repositories/       # Data access layer (Post/User/Comment)
  Services/           # Business logic (Auth/Post)
config/               # Configuration loader (.env parser)
helpers/              # Utility helpers (CSRF, Validation, Pagination)
storage/uploads/      # Uploaded images (posts & profiles)
templates/            # Shared layout (header/footer)
```

---

##  Database Schema (MySQL)

Run this SQL to create the required tables:

```sql
CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  description VARCHAR(255) DEFAULT NULL
);

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role_id INT NOT NULL DEFAULT 3,
  display_name VARCHAR(150) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  content TEXT NOT NULL,
  status ENUM('draft','published') DEFAULT 'draft',
  image VARCHAR(255) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  parent_id INT DEFAULT NULL,
  content TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
);
```

💡 Tip: Insert the initial roles manually:

```sql
INSERT INTO roles (name, description) VALUES
  ('admin', 'Full access'),
  ('author', 'Create/edit own posts'),
  ('reader', 'View only');
```

---

##  How It Works (High Level)

1. Public entry points live in `public/` (e.g. `index.php`, `login.php`, `post.php`).
2. Each page loads `config/config.php`, which reads `.env` and returns a configuration array.
3. `app/Core/Database.php` builds a PDO connection (singleton) used by repositories.
4. Repositories handle all database queries; services apply business logic.
5. Templates (`templates/header.php`, `templates/footer.php`) are used for consistent layout.

---

##  Notes

- Uploaded files are stored under `storage/uploads/` and are referenced from `public/`.
- CSRF tokens are managed via `helpers/Csrf.php`.
- Validation helpers are in `helpers/Validator.php`.

---

##  Next Improvements (Ideas)

- Add unit tests and integration tests under `tests/`
- Add stronger validation and error display for forms
- Add user profile editing (avatar upload, bio)
- Add post categories/tags
- Implement a simple router to avoid multiple entry files

Enjoy working with the project! 
