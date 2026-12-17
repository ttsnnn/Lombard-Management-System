# Lombard Management System

A web-based pawnshop management system developed as part of university laboratory assignments. The application provides tools for managing clients, employees, pawn transactions, payments, sales, and related records.

## Technologies

- **Backend:** PHP
- **Database:** MySQL
- **Frontend:** HTML, CSS
- **Libraries:** PHPMailer, TCPDF
- **Local development:** XAMPP

## Features

### Laboratory Work 5 — Core Functionality

- User authentication and session management.
- Role-based access restrictions.
- CRUD operations for database records.
- Management of clients, employees, categories, pawn transactions, payments, and sales.
- Comments management.

### Laboratory Work 6 — Extended Functionality

- Email notifications using PHPMailer.
- PDF document generation using TCPDF.
- CSV file generation.
- Attaching generated PDF and CSV files to emails.
- Searching database tables.
- Advanced SQL queries and sending query results by email.

## Project Structure

```text
lombarddb/
├── add-forms/       # Forms for adding records
├── delete-forms/    # Record deletion
├── edit-forms/      # Record editing
├── PHPMailer/       # Email library
├── styles/          # CSS stylesheets
├── tcpdf/           # PDF generation library
├── db-connection.php
├── index.php        # Login page
├── logout.php       # Logout functionality
├── main.php         # Main application page
└── table-*.php      # Database table pages
```

## Requirements

- PHP
- MySQL
- Apache web server
- XAMPP or another local PHP development environment

## Setup

1. Clone the repository into the web server's document root (for example, `htdocs` in XAMPP).
2. Create a MySQL database named `LombardDB`.
3. Import the database structure and prepare the required tables.
4. Create a local `db-connection.php` file with your database connection settings.
5. Configure SMTP credentials in the email-related code before using email functionality.
6. Start Apache and MySQL.
7. Open the application in your browser.

## Notes

This project was developed for educational purposes. It demonstrates PHP-based web development, MySQL database operations, session management, email integration, and PDF/CSV generation.

Some security improvements, including prepared SQL statements, CSRF protection, and password hashing, have not been implemented in the current version.
