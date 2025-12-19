# Installation Guide - Zoeys Billiard Management System

## Prerequisites
- **XAMPP** (or any Apache + MySQL + PHP environment)
- **PHP Version**: 8.0 or higher
- **MySQL/MariaDB**

## Step 1: Project Setup
1.  Navigate to your web server's root directory (e.g., `C:\xampp\htdocs`).
2.  Clone or extract the project folder here. Rename the folder to `zoeys`.
    - Path should be: `C:\xampp\htdocs\zoeys`

## Step 2: Database Setup
1.  Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
2.  Create a new database named `zoeys_billiard` (utf8mb4_general_ci).
3.  **Import Schema**:
    - Click "Import" tab.
    - Choose the `database.sql` file from the project root.
    - Click "Go".
    *(Note: If `database.sql` is empty, please contact the developer to provide the initial database dump.)*

## Step 3: Configuration
1.  Copy `.env.example` to a new file named `.env`.
    ```powershell
    copy .env.example .env
    ```
2.  Open `.env` and verify the settings:
    ```ini
    BASE_URL=/zoeys
    DB_NAME=zoeys_billiard
    DB_USER=root
    DB_PASSWORD=
    ```
    *If you use a password for root, update `DB_PASSWORD`.*

## Step 4: Run Migrations
This project uses PHP scripts to handle database updates. Run these scripts to ensure your database has the latest features.

Open your specific terminal (CMD/Powershell) in the project folder and run:

```powershell
cd c:\xampp\htdocs\zoeys
php src/migrations/super_admin_features.php
php src/migrations/add_table_snapshot.php
php src/migrations/add_voided_by.php
```

## Step 5: Access the Application
1.  Start Apache and MySQL in XAMPP Control Panel.
2.  Open your browser and visit:
    [http://localhost/zoeys/public/login.php](http://localhost/zoeys/public/login.php)

## Troubleshooting
- **404 Not Found**: Check if the folder name matches `BASE_URL` in `.env` (default `/zoeys`).
- **Database Connection Failed**: Check your credentials in `.env`.
- **Permission Errors**: Ensure the `logs` folder is writable.
