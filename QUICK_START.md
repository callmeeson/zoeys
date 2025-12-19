# Quick Start Guide for Client Deployment
## Zoeys Billiard Management System - XAMPP Edition

---

## 🎯 For Quick Deployment (TL;DR)

If you're deploying to a client's XAMPP setup, here's what you need to do:

### Before You Go to Client Site:

1. **Export your database:**
   ```powershell
   cd C:\xampp\htdocs\zoeys
   php scripts\export-database.php
   ```

2. **Package the project:**
   - Zip the entire `zoeys` folder
   - Ensure `database.sql` is included and not empty
   - Remove your `.env` file (keep only `.env.example`)

3. **Bring with you:**
   - The zipped project folder
   - XAMPP installer (or download link)
   - This guide printed or on USB

### At Client Site:

1. **Install XAMPP** (if not already installed)
   - Download from: https://www.apachefriends.org/
   - Install to `C:\xampp`
   - Start Apache and MySQL services

2. **Copy project files:**
   - Extract to `C:\xampp\htdocs\zoeys`

3. **Setup database:**
   - Go to `http://localhost/phpmyadmin`
   - Create database: `zoeys_billiard`
   - Import `database.sql`

4. **Configure environment:**
   - Copy `.env.example` to `.env`
   - Verify settings (usually default is fine)

5. **Run setup script:**
   ```powershell
   cd C:\xampp\htdocs\zoeys
   C:\xampp\php\php.exe scripts\verify-deployment.php
   ```

6. **Access the system:**
   - Open browser: `http://localhost/zoeys/public/login.php`

---

## 📚 Detailed Documentation

For complete step-by-step instructions, see:

1. **XAMPP_DEPLOYMENT_GUIDE.md** - Full deployment guide with troubleshooting
2. **CLIENT_DEPLOYMENT_CHECKLIST.md** - Printable checklist for on-site deployment
3. **INSTALLATION.md** - Original installation guide

---

## 🛠️ Helpful Scripts

All scripts are in the `scripts/` folder:

### `verify-deployment.php`
Checks if everything is set up correctly.
```powershell
php scripts\verify-deployment.php
```

### `export-database.php`
Exports current database to `database.sql` for deployment.
```powershell
php scripts\export-database.php
```

### `setup-backup-system.php`
Initializes the backup system (run after database import).
```powershell
php scripts\setup-backup-system.php
```

---

## 🔧 Common Issues & Quick Fixes

### Issue: "404 Not Found"
**Fix:** Check folder is at `C:\xampp\htdocs\zoeys` and `BASE_URL=/zoeys` in `.env`

### Issue: "Database connection failed"
**Fix:** 
1. Ensure MySQL is running in XAMPP
2. Check credentials in `.env` file
3. Verify database `zoeys_billiard` exists

### Issue: "Table doesn't exist"
**Fix:** Import `database.sql` in phpMyAdmin

### Issue: Blank page
**Fix:** Check `logs` folder for errors, ensure PHP 8.0+

---

## 🌐 Network Access (Optional)

To access from other devices on the same network:

1. Find computer's IP:
   ```powershell
   ipconfig
   ```
   Look for "IPv4 Address" (e.g., 192.168.1.100)

2. On other device, go to:
   ```
   http://192.168.1.100/zoeys/public/login.php
   ```

3. Allow through Windows Firewall if needed

---

## ✅ Deployment Verification Checklist

After deployment, verify:

- [ ] Can access login page
- [ ] Can log in with admin credentials
- [ ] Staff dashboard loads
- [ ] Can view tables
- [ ] Can create walk-in session
- [ ] Can create reservation
- [ ] Can bill a session
- [ ] Admin dashboard accessible (for admins)
- [ ] Backup system working
- [ ] No errors in logs folder

---

## 📞 Support

If you encounter issues:

1. Run `php scripts\verify-deployment.php` to diagnose
2. Check the `logs` folder for error details
3. Review the detailed guides mentioned above
4. Contact developer with:
   - Error messages
   - Screenshots
   - Contents of log files

---

## 🔐 Security Reminders

After deployment:

1. **Change all default passwords immediately**
2. **Enable automatic backups** in Admin Dashboard
3. **Test backup restoration** to ensure it works
4. **Keep XAMPP updated**
5. **Don't expose to public internet** without proper security

---

## 📋 What Each File Does

- **XAMPP_DEPLOYMENT_GUIDE.md** - Complete deployment instructions
- **CLIENT_DEPLOYMENT_CHECKLIST.md** - Step-by-step checklist
- **INSTALLATION.md** - Basic installation guide
- **BACKUP_SETUP_GUIDE.md** - Backup system documentation
- **THIS FILE** - Quick reference guide

---

## 🚀 Typical Deployment Timeline

- **XAMPP Installation**: 10-15 minutes
- **Project Setup**: 5 minutes
- **Database Import**: 2-5 minutes
- **Configuration**: 2 minutes
- **Testing**: 10-15 minutes
- **Training**: 30-60 minutes

**Total**: ~1-2 hours for complete deployment and training

---

## 💡 Pro Tips

1. **Always run verify-deployment.php** before declaring deployment complete
2. **Test backup/restore** before leaving client site
3. **Create a test user** to demonstrate the system
4. **Take screenshots** of working system for documentation
5. **Leave printed guides** with the client
6. **Schedule a follow-up** call/visit for 1 week later

---

## 📱 Mobile Access

The system is responsive and works on:
- Desktop computers
- Tablets
- Smartphones

Just access the same URL from any device on the network.

---

## 🎓 Training Topics

Cover these with the client:

1. **Starting XAMPP** (Apache + MySQL)
2. **Logging in**
3. **Managing tables** (status, pricing)
4. **Walk-in sessions** (start, extend, bill)
5. **Reservations** (create, view, manage)
6. **Billing process**
7. **Viewing reports** (admin only)
8. **Backup system** (admin only)
9. **User management** (super admin only)

---

**Last Updated**: 2025-12-18

**Version**: 1.0

**Compatible with**: XAMPP 8.0+, PHP 8.0+, MySQL 5.7+/MariaDB 10.3+
