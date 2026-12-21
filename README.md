# 3allemny: University Learning Platform

CNC111 Network and Web Programming project (E-JUST).
XHTML 1.0 Strict, external CSS, JavaScript, JSON AJAX, PHP 8 and MySQL.

## How to run (XAMPP)

1. Start **Apache** and **MySQL** in XAMPP.
2. Copy the `3allemny` folder into XAMPP's `htdocs` folder.
3. Open <http://localhost/phpmyadmin>, click **Import**, choose `database.sql`, click **Go**.
   (Or: `mysql -u root < database.sql`.)
4. Open <http://localhost/3allemny/>.

Database settings are in `includes/config.example.php` (XAMPP defaults: user `root`, no password,
database `allemny_db`). If yours differ, copy it to `includes/config.php` and edit the copy.

## Accounts

| Email | Password | Role |
|---|---|---|
| admin@example.com | Admin@123 | Admin (Dashboard: courses, lessons, users, student progress) |
| student@example.com | Student@123 | Student |
| student2@example.com | Student@123 | Student |

New student accounts can be created with **Join for Free**.

## Documentation

`docs/3allemny_Documentation.pdf`: stakeholders, functional and non-functional requirements,
UML diagrams and ERD. Diagram images and their PlantUML sources are in `docs/diagrams/`.
