# ThirdBrew Cafe

**ThirdBrew: Web-Based Cafe Food Ordering and Management System** is a database-driven PHP 8.2+ and MySQL/MariaDB web application for a single-location café offering **order-ahead in-store pickup** with **payment at the café counter**.

## Online Hosting

- **Live Website URL:** [http://thirdbrew.free.nf/?i=1](http://thirdbrew.free.nf/?i=1)

## Demonstration Accounts

The database seed script ([`database/seed.sql`](database/seed.sql)) includes the following pre-configured accounts for testing:

| Role | Username | Password | Sign-In Page |
| --- | --- | --- | --- |
| **Customer** | `Test_1` | `Test_1234` | `/login.php` |
| **Administrator** | `demo_admin` | `CafeAdmin!247` | `/admin/login.php` |

*(Note: Usernames are case-insensitive during sign-in; `Test_1` is stored canonically as `test_1`.)*

## Requirements

- **PHP 8.2+** (64-bit) with `pdo_mysql`, `fileinfo`, `session`, `openssl`, and `mbstring` enabled.
- **MySQL 8.0.16+** or **MariaDB 10.4+** (`InnoDB`, `utf8mb4_unicode_ci`).
- Writable private `storage/uploads/` directory (`upload_max_filesize >= 2M`, `post_max_size >= 3M`).
- **XAMPP** (Apache + MariaDB + phpMyAdmin) for local setup, or standard shared/VPS PHP+MySQL hosting.

## Local Installation (XAMPP + phpMyAdmin)

1. Extract this folder to `C:\xampp\htdocs\Gr2_ThirdBrew` and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open **phpMyAdmin**, create an empty database named `thirdbrew_db` (`utf8mb4_unicode_ci`), and import [`database/schema.sql`](database/schema.sql) once, then [`database/seed.sql`](database/seed.sql) once (creates 5 tables, 7 categories, 40 menu items, and the 2 demonstration accounts above).
3. Copy [`app/config/example.php`](app/config/example.php) to `app/config/local.php` and configure your database credentials (`'base_path' => '/Gr2_ThirdBrew/public'` when visiting `http://localhost/Gr2_ThirdBrew/public/`, or `''` when using a virtual host or `php -S` document root).
4. *(Optional)* To provision additional administrator accounts via CLI from the project root:
   ```powershell
   & C:\xampp\php\php.exe -c C:\xampp\php\php.ini bin/create-admin.php extra_admin "Extra Administrator"
   ```
5. Open `http://localhost/Gr2_ThirdBrew/public/` and sign in using the seeded demonstration accounts above, or register a new customer account via `/register.php`.

## Project Structure

```text
Gr2_ThirdBrew/
├── app/          # Configuration, PDO connection, controllers, helpers, models, and services
├── bin/          # CLI administrator provisioning script (create-admin.php)
├── database/     # SQL schema and seed data (schema.sql, seed.sql)
├── public/       # Public storefront, customer/admin pages, action endpoints, and static assets
├── resources/    # Shared PHP layout and reusable UI components
└── storage/      # Private non-public directory for uploaded menu item images
```
