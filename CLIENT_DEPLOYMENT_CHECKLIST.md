# Client Deployment Checklist
## Zoeys Billiard Management System

Use this checklist when deploying to a client's machine.

---

## 📦 Pre-Deployment (On Your Development Machine)

### 1. Export Database
- [ ] Run database export script:
  ```powershell
  cd C:\xampp\htdocs\zoeys
  php scripts/export-database.php
  ```
- [ ] Verify `database.sql` file is created and not empty
- [ ] Check file size is reasonable (should contain all tables and data)

### 2. Verify Code
- [ ] All features tested and working
- [ ] No debug code or console.log statements
- [ ] `.env.example` is up to date
- [ ] All migrations are in `src/migrations/` folder
- [ ] Backup system tested

### 3. Prepare Deployment Package
- [ ] Create a clean copy of the project folder
- [ ] Ensure `.env` is NOT included (only `.env.example`)
- [ ] Include all documentation:
  - [ ] `XAMPP_DEPLOYMENT_GUIDE.md`
  - [ ] `INSTALLATION.md`
  - [ ] `BACKUP_SETUP_GUIDE.md`
  - [ ] This checklist
- [ ] Verify `database.sql` is included
- [ ] Remove any development-only files
- [ ] Compress to ZIP file

### 4. Prepare Client Information
- [ ] Document default admin credentials
- [ ] List any special configuration needed
- [ ] Note any client-specific customizations
- [ ] Prepare training materials if needed

---

## 🚀 On-Site Deployment (At Client Location)

### 1. System Requirements Check
- [ ] Windows OS (7, 8, 10, or 11)
- [ ] At least 2GB RAM available
- [ ] At least 500MB free disk space
- [ ] Internet connection (for XAMPP download if needed)
- [ ] Administrator access to install software

### 2. XAMPP Installation
- [ ] Download XAMPP (or bring installer on USB)
- [ ] Install XAMPP to `C:\xampp`
- [ ] Select Apache and MySQL components
- [ ] Complete installation
- [ ] Start XAMPP Control Panel
- [ ] Start Apache service (should show green)
- [ ] Start MySQL service (should show green)

### 3. Project Setup
- [ ] Extract project to `C:\xampp\htdocs\zoeys`
- [ ] Verify folder structure is correct
- [ ] Check that all files are present

### 4. Database Setup
- [ ] Open phpMyAdmin: `http://localhost/phpmyadmin`
- [ ] Create database `zoeys_billiard`
- [ ] Set collation to `utf8mb4_general_ci`
- [ ] Import `database.sql` file
- [ ] Verify all tables are created
- [ ] Check that data is imported (if applicable)

### 5. Configuration
- [ ] Copy `.env.example` to `.env`
- [ ] Open `.env` in text editor
- [ ] Verify/update settings:
  - [ ] `BASE_URL=/zoeys`
  - [ ] `DB_NAME=zoeys_billiard`
  - [ ] `DB_USER=root`
  - [ ] `DB_PASSWORD=` (update if MySQL has password)
- [ ] Save `.env` file

### 6. Run Migrations
Open Command Prompt/PowerShell:
```powershell
cd C:\xampp\htdocs\zoeys
```

- [ ] Run: `C:\xampp\php\php.exe src/migrations/super_admin_features.php`
  - Should show: "Migration completed successfully"
- [ ] Run: `C:\xampp\php\php.exe src/migrations/add_table_snapshot.php`
  - Should show: "Migration completed successfully"
- [ ] Run: `C:\xampp\php\php.exe src/migrations/add_voided_by.php`
  - Should show: "Migration completed successfully"

### 7. Initialize Backup System
- [ ] Run: `C:\xampp\php\php.exe scripts/setup-backup-system.php`
  - Should show: "Backup system setup completed"
- [ ] Verify `backups` folder exists
- [ ] Check folder is writable

### 8. Folder Permissions
- [ ] Verify `backups` folder exists and is writable
- [ ] Verify `logs` folder exists and is writable
- [ ] If needed, set folder permissions (Right-click → Properties → Security)

---

## ✅ Testing & Verification

### 1. Access Application
- [ ] Open browser
- [ ] Navigate to: `http://localhost/zoeys/public/login.php`
- [ ] Login page loads correctly
- [ ] No errors displayed

### 2. Test Login
- [ ] Log in with admin credentials
- [ ] Login successful
- [ ] Redirected to appropriate dashboard

### 3. Test Core Features
- [ ] **Staff Dashboard**:
  - [ ] Can view table status
  - [ ] Can start walk-in session
  - [ ] Can view reservations
  - [ ] Can bill a session
- [ ] **Admin Dashboard** (if super admin):
  - [ ] Can access admin panel
  - [ ] Can view reports
  - [ ] Can manage users
  - [ ] Can access backup settings

### 4. Test Backup System
- [ ] Navigate to Backup Settings (Admin → Backup Settings)
- [ ] Click "Create Manual Backup"
- [ ] Verify backup is created in `backups` folder
- [ ] Check backup file is not empty
- [ ] Verify backup appears in backup history

### 5. Test from Other Devices (Optional)
If client wants network access:
- [ ] Find computer's IP address (`ipconfig`)
- [ ] On another device, access: `http://[IP]/zoeys/public/login.php`
- [ ] Verify can access and log in
- [ ] Configure Windows Firewall if needed

---

## 🔐 Security Setup

### 1. Change Default Credentials
- [ ] Log in as admin
- [ ] Navigate to user settings/profile
- [ ] Change default password
- [ ] Use strong password (8+ chars, mixed case, numbers, symbols)
- [ ] Document new password securely

### 2. Create User Accounts
- [ ] Create accounts for all staff members
- [ ] Assign appropriate roles (staff/admin/super admin)
- [ ] Set strong passwords
- [ ] Provide credentials to respective users

### 3. Configure Backup Settings
- [ ] Enable automatic backups
- [ ] Set backup frequency (recommend: daily)
- [ ] Set retention period (recommend: 30 days)
- [ ] Test automatic backup (wait for scheduled time or trigger manually)

---

## 📚 Client Training

### 1. Basic Training
- [ ] Show how to start XAMPP services
- [ ] Demonstrate login process
- [ ] Explain staff dashboard
- [ ] Show how to manage tables
- [ ] Demonstrate walk-in process
- [ ] Show reservation system
- [ ] Explain billing process

### 2. Admin Training (if applicable)
- [ ] Show admin dashboard
- [ ] Explain reports
- [ ] Demonstrate user management
- [ ] Show backup system
- [ ] Explain backup restoration

### 3. Provide Documentation
- [ ] Give client printed/digital copy of user manual
- [ ] Provide XAMPP_DEPLOYMENT_GUIDE.md
- [ ] Share troubleshooting guide
- [ ] Provide your contact information for support

---

## 🛠️ Troubleshooting

### Common Issues Checklist
- [ ] If 404 error: Check folder name and BASE_URL
- [ ] If database error: Verify credentials in .env
- [ ] If blank page: Check logs folder for errors
- [ ] If permission error: Check folder permissions
- [ ] If backup fails: Verify backups folder is writable

---

## 📝 Post-Deployment

### 1. Documentation
- [ ] Note deployment date
- [ ] Record client name and location
- [ ] Document any custom configurations
- [ ] Save client's admin credentials (securely)
- [ ] Note any issues encountered and solutions

### 2. Follow-up
- [ ] Schedule follow-up call/visit (1 week)
- [ ] Provide support contact information
- [ ] Set up remote access if needed (TeamViewer, AnyDesk)
- [ ] Establish maintenance schedule

### 3. Handover
- [ ] Provide all documentation
- [ ] Hand over admin credentials
- [ ] Explain support process
- [ ] Get client sign-off

---

## 📞 Support Information

**Developer Contact:**
- Name: _______________________________
- Email: _______________________________
- Phone: _______________________________
- Available Hours: _______________________________

**Emergency Contact:**
- _______________________________

---

## ✍️ Deployment Sign-off

**Deployment Details:**
- Date: _______________________________
- Time: _______________________________
- Deployed by: _______________________________
- Client name: _______________________________
- Location: _______________________________

**Client Confirmation:**
- [ ] System is working as expected
- [ ] Training completed
- [ ] Documentation received
- [ ] Support information provided

**Client Signature:** _______________________________

**Date:** _______________________________

---

**Notes:**
_____________________________________________________________
_____________________________________________________________
_____________________________________________________________
_____________________________________________________________
_____________________________________________________________
