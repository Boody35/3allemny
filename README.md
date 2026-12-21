# 3allemny: University Learning Platform

CNC111 Network and Web Programming project (E-JUST).
XHTML 1.0 Strict, external CSS, JavaScript, JSON AJAX, PHP 8 and MySQL.

## How to run (XAMPP – Windows or macOS)

1. Install XAMPP from https://www.apachefriends.org
2. Start **Apache** and **MySQL**:
   - Windows: open *XAMPP Control Panel* and click **Start** on both.
   - macOS: open *XAMPP* > *Manage Servers* and start both.
3. Copy the `3allemny` folder into `htdocs`:
   - Windows: `C:\xampp\htdocs\3allemny`
   - macOS: `/Applications/XAMPP/htdocs/3allemny`
4. Open http://localhost/phpmyadmin, click **Import**, choose `database.sql`, click **Go**.
5. Open http://localhost/3allemny/

Database settings are in `includes/config.example.php` (XAMPP defaults: user `root`, no password, database `allemny_db`).

## Accounts

| Email | Password | Role |
|---|---|---|
| admin@example.com | Admin@123 | Admin |
| student@example.com | Student@123 | Student |
| student2@example.com | Student@123 | Student |

New student accounts can be created with **Join for Free**.

## Documentation

`Doc/Documentation.pdf`: stakeholders, functional and non-functional requirements, UML diagrams and ERD.
