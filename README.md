# Blog CMS (PHP OOPS + PDO)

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



Enjoy working with the project! 
