# 🌌 Galaxy Registration Page

A stunning, immersive registration form with **4D space-themed UI**, cyberpunk aesthetics, and interactive cosmic effects. Users experience the feeling of exploring a digital galaxy while creating their account.

---

## 📋 **Project Overview**

This project includes:
- **register.php** - Registration form with AJAX submission & 4D space theme
- **db.php** - Database connection & auto-table creation
- **MySQL Database** - Stores user registration data

Features:
- ✨ 4D parallax space effects
- 🌠 Interactive starfield
- 💫 Neon glow animations
- 🎨 Cosmic color scheme (cyan, magenta, purple)
- 🔐 BCrypt password hashing
- ✅ Real-time form validation
- 📱 Responsive design

---

## 🛠️ **Requirements**

- **Apache** (XAMPP, WAMP, or Laragon)
- **PHP 8.0+**
- **MySQL 5.7+**
- Modern browser (Chrome, Firefox, Safari, Edge)

---

## ⚙️ **Installation Steps**

### Step 1: Install Local Server
Download and install one of these:
- **XAMPP**: https://www.apachefriends.org/
- **WAMP**: http://www.wampserver.com/
- **Laragon**: https://laragon.org/

### Step 2: Copy Project Files
Copy the entire project folder to your web root:

**For XAMPP:**
```
Copy: g:\registration page
Paste to: C:\xampp\htdocs\registration_page
```

**For WAMP:**
```
Copy: g:\registration page
Paste to: C:\wamp64\www\registration_page
```

**For Laragon:**
```
Copy: g:\registration page
Paste to: C:\laragon\www\registration_page
```

Or use PowerShell:
```powershell
Copy-Item "g:\registration page" "C:\xampp\htdocs\registration_page" -Recurse
```

### Step 3: Start Services
1. Open your server control panel (XAMPP Control Panel, etc.)
2. Start **Apache** ✓
3. Start **MySQL** ✓
4. Both should show **Running** status

### Step 4: Create Database
The database is **automatically created** when you first load the form, but you can manually create it:

**Option A: Using phpMyAdmin (Easiest)**
1. Go to: `http://localhost/phpmyadmin/`
2. Click **New** in left sidebar
3. Database name: `portal_db`
4. Click **Create**
5. Done! Table will auto-create on first form submission

**Option B: Using MySQL Command Line**
```bash
mysql -u root -p
```
Then paste:
```sql
CREATE DATABASE portal_db;
USE portal_db;
```

---

## 📁 **File Structure**

```
registration_page/
├── register.php          (Main registration form + API)
├── db.php               (Database connection & setup)
└── README.md            (This file)
```

---

## 🌐 **Accessing the Application**

### View Registration Form
Open your browser and go to:

**Default port (80):**
```
http://localhost/registration_page/register.php
```

**Custom port (if using port 8080):**
```
http://localhost:8080/registration_page/register.php
```

**Using IP address:**
```
http://127.0.0.1/registration_page/register.php
```

---

## 🗄️ **Accessing the Database**

### Option 1: phpMyAdmin (GUI - Recommended)

1. Go to: `http://localhost/phpmyadmin/`
2. In left sidebar, click **portal_db**
3. Click **users** table
4. Switch to **Browse** tab to see all registered users
5. View all user data: first name, last name, email, username, password (hashed), phone, role, IP, created date

**To search for a specific user:**
1. Click the **users** table
2. Click **Search** tab
3. Enter email or username to find

**To delete a user:**
1. Click **users** table → **Browse**
2. Click the trash icon next to the user entry

### Option 2: MySQL Command Line

```bash
# Connect to MySQL
mysql -u root

# Select database
USE portal_db;

# View all users
SELECT * FROM users;

# View specific user
SELECT * FROM users WHERE email = 'user@example.com';

# Count total registrations
SELECT COUNT(*) FROM users;

# View user with hashed password
SELECT id, first_name, last_name, email, username, created_at FROM users;

# Delete a user
DELETE FROM users WHERE email = 'user@example.com';

# Exit
EXIT;
```

### Option 3: Database Credentials

Default credentials (found in `db.php`):
```
Host: localhost
Username: root
Password: (usually blank)
Database: portal_db
```

To change credentials, edit `db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Change here
define('DB_PASS', '');            // Change here
define('DB_NAME', 'portal_db');   // Change here
```

---

## 📊 **Database Schema**

### Users Table Structure
```sql
CREATE TABLE `users` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `first_name`   VARCHAR(80)  NOT NULL,
  `last_name`    VARCHAR(80)  NOT NULL,
  `email`        VARCHAR(180) NOT NULL UNIQUE,
  `username`     VARCHAR(80)  NOT NULL UNIQUE,
  `password`     VARCHAR(255) NOT NULL,
  `phone`        VARCHAR(30)  DEFAULT NULL,
  `role`         VARCHAR(60)  DEFAULT 'member',
  `ip_address`   VARCHAR(45)  DEFAULT NULL,
  `created_at`   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 🔐 **Form Validation Rules**

**Client-side + Server-side validation:**

| Field | Rule |
|-------|------|
| First Name | Minimum 2 characters |
| Last Name | Minimum 2 characters |
| Email | Valid email format, must be unique |
| Username | 3-20 characters, letters/numbers/underscore only, must be unique |
| Password | Min 8 chars, at least 1 uppercase, at least 1 number |
| Phone | Optional |
| Role | Defaults to "member" |

**Password Requirements:**
- ✓ At least 8 characters
- ✓ At least 1 uppercase letter (A-Z)
- ✓ At least 1 number (0-9)
- Password is hashed using BCrypt (cost: 12)

---

## 🎨 **Cosmic UI Features**

### Visual Effects
- **Parallax Starfield**: 120 twinkling stars that move with your cursor
- **Nebula Blobs**: Animated gradient backgrounds with glow effects
- **3D Card Warp**: Registration card tilts and scales with mouse movement
- **Neon Glow**: Text and UI elements pulse with cyan/magenta glow
- **Input Focus Glow**: Fields glow cyan when focused
- **Cosmic Particles**: Confetti burst on successful registration

### Color Palette
```
Primary: #00D4FF (Cyan) - Glow & highlights
Secondary: #FF006E (Magenta) - Accents
Accent: #9D4EDD (Purple) - Depth
Background: #0A0E27 (Deep Space)
```

---

## 🐛 **Troubleshooting**

### Issue: "Not Found" Error
**Solution:** 
- Check if Apache is running in XAMPP Control Panel
- Verify folder is in correct location: `C:\xampp\htdocs\registration_page\`
- Try: `http://localhost/registration_page/register.php`

### Issue: "Unknown Database 'portal_db'"
**Solution:**
1. Start MySQL in XAMPP Control Panel
2. Go to `http://localhost/phpmyadmin/`
3. Create database named `portal_db`
4. Reload the registration page - table will auto-create

### Issue: "Connection Refused"
**Solution:**
- MySQL is not running - start it in server control panel
- Check MySQL port is 3306 (default)

### Issue: Form doesn't submit
**Solution:**
- Check browser console (F12) for JavaScript errors
- Ensure MySQL is running
- Check firewall isn't blocking MySQL

### Issue: Can't access phpMyAdmin
**Solution:**
- Verify Apache is running
- Try: `http://localhost/phpmyadmin/`
- If using port 8080: `http://localhost:8080/phpmyadmin/`

---

## 📚 **Useful Commands**

### Start everything (PowerShell)
```powershell
# Navigate to XAMPP
cd C:\xampp

# Start Apache and MySQL
.\apache_start.bat
.\mysql_start.bat
```

### Reset Database
```bash
mysql -u root
DROP DATABASE portal_db;
CREATE DATABASE portal_db;
EXIT;
```

### Backup User Data
```bash
mysqldump -u root portal_db users > backup.sql
```

### Restore User Data
```bash
mysql -u root portal_db < backup.sql
```

---

## 🚀 **Quick Start Checklist**

- [ ] Install XAMPP/WAMP/Laragon
- [ ] Copy files to web root directory
- [ ] Start Apache & MySQL
- [ ] Create `portal_db` database
- [ ] Open `http://localhost/registration_page/register.php`
- [ ] Fill out registration form
- [ ] View data in phpMyAdmin at `http://localhost/phpmyadmin/`
- [ ] Explore cosmic UI effects! 🌌

---

## 📞 **Support**

For issues or questions:
1. Check the **Troubleshooting** section above
2. Verify all services are running
3. Clear browser cache (Ctrl+Shift+Delete)
4. Restart Apache & MySQL
5. Check `db.php` for correct database credentials

---

## 📝 **Notes**

- Passwords are hashed with BCrypt and cannot be recovered
- All emails and usernames must be unique
- User IP addresses are logged for security
- Created timestamps are in server timezone
- Data persists in MySQL even if you restart Apache

---

**Enjoy your cosmic registration experience! 🌠✨**
