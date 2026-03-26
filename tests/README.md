Manual tests

1. Import `migrations/create_tables.sql` into your MySQL database `newtest`.
2. Start local server (XAMPP) and visit `/public/register.php` to create user.
3. Update role in DB to `2` (author) or `1` (admin) to test post creation or admin UI.
4. Create posts, add comments, test reply and delete flows.
5. Visit `/public/admin_users.php` to change user roles.

These are quick manual checks; for automated tests consider adding PHPUnit later.
