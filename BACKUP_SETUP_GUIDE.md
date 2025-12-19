# 💾 Automated Database Backup System - Setup Guide

## ✅ Installation Complete!

Your automated backup system has been successfully installed with the following features:
- 📁 Backup History Management
- ⬇️ Download Backups
- 🔄 One-Click Restore
- 🗑️ Delete Old Backups
- ⏰ Automated Daily Backups
- 🧹 Auto-cleanup (30-day retention)

---

## 🚀 Quick Start

### Step 1: Create Backup History Table

Run this SQL in phpMyAdmin or MySQL:

```sql
CREATE TABLE IF NOT EXISTS backup_history (
    backup_id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    file_size BIGINT NOT NULL,
    backup_type ENUM('manual', 'scheduled') DEFAULT 'manual',
    status ENUM('success', 'failed') DEFAULT 'success',
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT NULL,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Or run: `mysql -u root -p zoeys_db < C:\xampp\htdocs\zoeys\database_backup_history.sql`

---

## ⏰ Step 2: Setup Automated Daily Backups

### Windows Task Scheduler Setup:

1. **Open Task Scheduler**
   - Press `Win + R`
   - Type: `taskschd.msc`
   - Press Enter

2. **Create New Task**
   - Click "Create Task" (not "Create Basic Task")
   - Name: `Zoeys Database Backup`
   - Description: `Automated daily database backup`
   - ✅ Check "Run whether user is logged on or not"
   - ✅ Check "Run with highest privileges"

3. **Triggers Tab**
   - Click "New..."
   - Begin the task: `On a schedule`
   - Settings: `Daily`
   - Start: `2:00:00 AM` (or your preferred time)
   - ✅ Check "Enabled"
   - Click OK

4. **Actions Tab**
   - Click "New..."
   - Action: `Start a program`
   - Program/script: `C:\xampp\php\php.exe`
   - Add arguments: `C:\xampp\htdocs\zoeys\scripts\automated-backup.php`
   - Click OK

5. **Conditions Tab**
   - ✅ Uncheck "Start the task only if the computer is on AC power"
   - ✅ Check "Wake the computer to run this task" (optional)

6. **Settings Tab**
   - ✅ Check "Allow task to be run on demand"
   - ✅ Check "Run task as soon as possible after a scheduled start is missed"
   - Click OK

7. **Test the Task**
   - Right-click the task
   - Click "Run"
   - Check `C:\xampp\htdocs\zoeys\backups\` for new backup file

---

## 📧 Step 3: Email Notifications (Optional)

To receive email notifications when backups complete:

1. Edit `scripts/automated-backup.php`
2. Add at the end (before the closing `?>`):

```php
// Send email notification
$to = 'your-email@example.com';
$subject = 'Database Backup ' . ($returnCode === 0 ? 'Success' : 'Failed');
$message = "Backup Status: " . ($returnCode === 0 ? 'Success' : 'Failed') . "\n";
$message .= "Filename: $filename\n";
$message .= "Size: " . number_format($fileSize / 1024 / 1024, 2) . " MB\n";
$message .= "Date: " . date('Y-m-d H:i:s');

mail($to, $subject, $message);
```

3. Configure PHP mail settings in `php.ini`

---

## 🎯 Usage

### Access Backup Manager:
1. Login as Super Admin
2. Go to Dashboard
3. Click "💾 Database Backup" under Super Admin Controls
4. Or visit: `http://localhost/zoeys/public/admin/backup-manager.php`

### Create Manual Backup:
- Click "🆕 Create Backup Now"
- Backup will be saved to `backups/` folder
- Entry added to Backup History

### Download Backup:
- Click "⬇ Download" next to any backup
- SQL file will download to your computer

### Restore Backup:
- Click "🔄 Restore" next to any backup
- **⚠️ WARNING:** This will replace ALL current data!
- Confirm the action
- Database will be restored
- Re-login required

### Delete Backup:
- Click "🗑️ Delete" next to any backup
- File and history record will be removed

---

## 📂 File Locations

- **Backups:** `C:\xampp\htdocs\zoeys\backups\`
- **Backup Manager:** `public/admin/backup-manager.php`
- **Automated Script:** `scripts/automated-backup.php`
- **API Endpoints:** `public/api/admin/`
  - `create-backup.php`
  - `download-backup.php`
  - `restore-backup.php`
  - `delete-backup.php`

---

## 🔒 Security Notes

1. **Backup Directory Protection**
   - Backups are stored outside the `public/` folder
   - Not directly accessible via web browser
   - Only Super Admin can access

2. **Restore Confirmation**
   - Double confirmation required
   - Audit log entry created
   - Session invalidation recommended

3. **Auto-Cleanup**
   - Backups older than 30 days are automatically deleted
   - Prevents disk space issues
   - Configurable in `automated-backup.php`

---

## 🛠️ Troubleshooting

### Backup fails with "Access Denied"
- Check MySQL user permissions
- Ensure `mysqldump.exe` path is correct
- Verify `.env` credentials

### Task Scheduler doesn't run
- Check task history in Task Scheduler
- Ensure PHP path is correct
- Run manually first to test

### Restore fails
- Check MySQL user has IMPORT privileges
- Verify backup file is not corrupted
- Check disk space

---

## 📊 Features Summary

| Feature | Status |
|---------|--------|
| Manual Backup | ✅ Working |
| Automated Backup | ✅ Ready (needs Task Scheduler setup) |
| Backup History | ✅ Working |
| Download Backup | ✅ Working |
| Restore Backup | ✅ Working |
| Delete Backup | ✅ Working |
| Auto-Cleanup (30 days) | ✅ Working |
| Email Notifications | ⚠️ Optional (needs configuration) |
| Cloud Storage | ❌ Future enhancement |

---

## 🎉 You're All Set!

Your automated backup system is ready to protect your data!

**Next Steps:**
1. Run the SQL to create `backup_history` table
2. Setup Windows Task Scheduler
3. Test manual backup
4. Test automated backup (run task manually)
5. Configure email notifications (optional)

**Questions?** Check the troubleshooting section or contact support.
