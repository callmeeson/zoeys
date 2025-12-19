# XAMPP Local Deployment Guide
## Zoeys Billiard Management System

This guide is for deploying the Zoeys Billiard Management System on a client's local machine using XAMPP.

---

## 📋 Prerequisites

Before starting, ensure the following are installed on the client's machine:

- **XAMPP** (Download from: https://www.apachefriends.org/)
  - PHP 8.0 or higher
  - MySQL/MariaDB
  - Apache Web Server
- **Web Browser** (Chrome, Firefox, Edge, etc.)

---

## 🚀 Step-by-Step Installation

### Step 1: Install XAMPP

1. Download XAMPP from https://www.apachefriends.org/
2. Run the installer and follow the installation wizard
3. Install to the default location: `C:\xampp`
4. During installation, ensure **Apache** and **MySQL** are selected

### Step 2: Start XAMPP Services

1. Open **XAMPP Control Panel** (search for it in Windows Start Menu)
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**
4. Both should show green "Running" status

### Step 3: Copy Project Files

1. Navigate to `C:\xampp\htdocs`
2. Copy the entire `zoeys` project folder here
3. Final path should be: `C:\xampp\htdocs\zoeys`

### Step 4: Create Database

1. Open your web browser
2. Go to: `http://localhost/phpmyadmin`
3. Click **"New"** in the left sidebar
4. Create a new database:
   - **Database name**: `zoeys_billiard`
   - **Collation**: `utf8mb4_general_ci`
5. Click **"Create"**

### Step 5: Import Database Schema

1. In phpMyAdmin, click on the `zoeys_billiard` database (left sidebar)
2. Click the **"Import"** tab at the top
3. Click **"Choose File"**
4. Navigate to `C:\xampp\htdocs\zoeys\database.sql`
5. Click **"Go"** at the bottom
6. Wait for the success message

### Step 6: Configure Environment Settings

The `.env` file should already be configured, but verify it:

1. Open `C:\xampp\htdocs\zoeys\.env` in a text editor (Notepad++)
2. Verify the following settings:
   ```ini
   APP_ENV=local
   BASE_URL=/zoeys
   APP_DEBUG=true

   DB_HOST=localhost
   DB_PORT=3306
   DB_NAME=zoeys_billiard
   DB_USER=root
   DB_PASSWORD=
   DB_CHARSET=utf8mb4
   ```
3. **Important**: If the client's MySQL has a password for `root`, update `DB_PASSWORD=your_password`
4. Save the file

### Step 7: Run Database Migrations

1. Open **Command Prompt** or **PowerShell**
2. Navigate to the project directory:
   ```powershell
   cd C:\xampp\htdocs\zoeys
   ```
3. Run the following migration scripts:
   ```powershell
   C:\xampp\php\php.exe src/migrations/super_admin_features.php
   C:\xampp\php\php.exe src/migrations/add_table_snapshot.php
   C:\xampp\php\php.exe src/migrations/add_voided_by.php
   ```
4. Each should display "Migration completed successfully"

### Step 8: Set Up Backup System (Optional but Recommended)

1. In the same Command Prompt/PowerShell window:
   ```powershell
   C:\xampp\php\php.exe scripts/setup-backup-system.php
   ```
2. This creates the backup tables and initial configuration

### Step 9: Verify Folder Permissions

1. Navigate to `C:\xampp\htdocs\zoeys`
2. Ensure the following folders exist and are writable:
   - `backups` - for database backups
   - `logs` - for application logs
3. If they don't exist, create them

### Step 10: Access the Application

1. Open your web browser
2. Navigate to: **http://localhost/zoeys/public/login.php**
3. You should see the login page

---

## 🔐 Default Login Credentials

After installation, you'll need to create an admin account. If test data was imported:

- **Username**: (Check with developer)
- **Password**: (Check with developer)

**⚠️ IMPORTANT**: Change default passwords immediately after first login!

---

## 🛠️ Troubleshooting

### Problem: "404 Not Found" Error
**Solution**:
- Verify the folder is at `C:\xampp\htdocs\zoeys`
- Check that `BASE_URL=/zoeys` in the `.env` file
- Restart Apache in XAMPP Control Panel

### Problem: "Database Connection Failed"
**Solution**:
- Verify MySQL is running in XAMPP Control Panel
- Check database credentials in `.env` file
- Ensure database `zoeys_billiard` exists in phpMyAdmin

### Problem: "Access Denied" for MySQL
**Solution**:
- If MySQL has a password, update `DB_PASSWORD` in `.env`
- Default XAMPP has no password (leave blank)

### Problem: Blank White Page
**Solution**:
- Check `C:\xampp\htdocs\zoeys\logs` for error logs
- Ensure PHP version is 8.0 or higher
- Verify all migration scripts ran successfully

### Problem: "Permission Denied" Errors
**Solution**:
- Right-click `C:\xampp\htdocs\zoeys` folder
- Properties → Security → Edit
- Give "Users" full control
- Apply to all subfolders

### Problem: Backup System Not Working
**Solution**:
- Ensure `backups` folder exists and is writable
- Run `scripts/setup-backup-system.php` again
- Check `logs` folder for backup errors

---

## 📱 Accessing from Other Devices on Same Network

If the client wants to access the system from other devices (tablets, phones) on the same network:

1. Find the computer's IP address:
   - Open Command Prompt
   - Type: `ipconfig`
   - Look for "IPv4 Address" (e.g., 192.168.1.100)

2. On the other device, open browser and go to:
   - `http://192.168.1.100/zoeys/public/login.php`
   - (Replace with actual IP address)

3. **Important**: Ensure Windows Firewall allows Apache:
   - Search "Windows Defender Firewall"
   - Click "Allow an app through firewall"
   - Ensure "Apache HTTP Server" is checked for Private networks

---

## 🔄 Automatic Backups Setup

The system includes an automatic backup feature:

1. Log in as **Super Admin**
2. Navigate to **Admin Dashboard** → **Backup Settings**
3. Configure automatic backup schedule:
   - Enable automatic backups
   - Set frequency (daily, weekly, etc.)
   - Set retention period

For Windows Task Scheduler setup (for automated backups when logged out):

1. Open **Task Scheduler** (search in Start Menu)
2. Create Basic Task:
   - Name: "Zoeys Backup"
   - Trigger: Daily at preferred time
   - Action: Start a program
   - Program: `C:\xampp\php\php.exe`
   - Arguments: `C:\xampp\htdocs\zoeys\scripts\run-backup.php`
3. Save and test

---

## 📊 System Features

Once deployed, the system provides:

- **Staff Dashboard**: Manage tables, walk-ins, reservations
- **Admin Dashboard**: View reports, manage users, system settings
- **Reservation System**: Book tables in advance
- **Billing System**: Track sessions and generate bills
- **Backup System**: Manual and automatic database backups
- **Reports**: Sales, void transactions, and analytics

---

## 🆘 Support

For technical issues or questions:
- Check the `logs` folder for error details
- Review `BACKUP_SETUP_GUIDE.md` for backup-specific issues
- Contact the developer with log files if problems persist

---

## 🔒 Security Recommendations

1. **Change Default Passwords**: Immediately after setup
2. **Regular Backups**: Enable automatic backups
3. **Update Regularly**: Keep XAMPP and PHP updated
4. **Firewall**: Keep Windows Firewall enabled
5. **Access Control**: Limit who can access the admin panel
6. **HTTPS** (Advanced): For production, consider setting up SSL certificates

---

## 📝 Maintenance

### Daily Tasks
- Monitor system performance
- Check backup logs

### Weekly Tasks
- Review void transaction reports
- Verify backup integrity
- Clear old logs if needed

### Monthly Tasks
- Update user passwords
- Review user access levels
- Archive old backups

---

## ✅ Post-Installation Checklist

- [ ] XAMPP installed and running
- [ ] Project files in `C:\xampp\htdocs\zoeys`
- [ ] Database `zoeys_billiard` created
- [ ] Database schema imported
- [ ] `.env` file configured
- [ ] All migrations run successfully
- [ ] Backup system initialized
- [ ] Can access login page
- [ ] Can log in successfully
- [ ] All features working (tables, reservations, billing)
- [ ] Backup system tested
- [ ] Default passwords changed

---

**Deployment Date**: _________________

**Deployed By**: _________________

**Client Name**: _________________

**Notes**: 
_____________________________________________________________
_____________________________________________________________
_____________________________________________________________
