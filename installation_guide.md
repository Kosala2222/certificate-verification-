# Installation & Deployment Guide

This guide describes how to deploy the **CPSTL Certificate Verification System** on an Apache web server with MySQL (such as XAMPP, WAMP, or MAMP).

---

## 📋 System Prerequisites
- **Web Server:** Apache (via XAMPP, WAMP, MAMP, or standalone Apache2)
- **PHP Version:** PHP 8.0 or higher
- **PHP Extensions Required:** `PDO`, `PDO_MySQL`, `gd` (required by QR library to draw PNGs)
- **Database:** MySQL 5.7+ or MariaDB 10.3+

---

## 🛠️ Step-by-Step Deployment Instructions

### Step 1: Copy Project Files to Web Root
1. Locate your web server's document root directory:
   - **XAMPP:** `C:\xampp\htdocs\`
   - **WAMP:** `C:\wamp64\www\`
   - **Linux Standalone:** `/var/www/html/`
2. Copy the entire `CPSTL` project folder into this root directory. 
   - The path should look like: `C:\xampp\htdocs\CPSTL\`

### Step 2: Database Setup & Configuration
1. Start your Apache and MySQL modules in XAMPP/WAMP Control Panel.
2. Open your web browser and navigate to **phpMyAdmin** (`http://localhost/phpmyadmin/`).
3. Click on the **SQL** tab.
4. Open the file `database/schema.sql` located inside the project directory, copy its entire contents, paste it into the phpMyAdmin SQL command box, and click **Go**.
   - This script creates a database named `cpstl_certs` and populates the schema tables with essential sample records.

### Step 3: Configure Database Connection
If you are using default local MySQL credentials (host: `localhost`, username: `root`, password: ``), the database is already configured. 

If your environment uses custom database credentials:
1. Open the file `config/database.php` in a text editor.
2. Update the constants with your environment details:
   ```php
   define('DB_HOST', 'your_host');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'cpstl_certs');
   ```

### Step 4: Verify Folder Permissions
1. The system automatically saves generated certificate QR codes on disk under the directory:
   - `public/uploads/qrcodes/`
2. Ensure this directory exists and has **Write/Read permissions** enabled.
   - **Windows:** Automatically configured.
   - **Linux/Mac:** Run command inside project root:
     ```bash
     chmod -R 755 public/uploads/
     ```

### Step 5: Test the Portals

#### 1. Public Verification Portal
Open your browser and visit:
`http://localhost/CPSTL/public/index.php`
- Try searching for one of the pre-loaded sample certificates:
  - Valid: **`CPSTL-2026-0001`** (Verifies and displays full trainee details)
  - Expired: **`CPSTL-2023-0012`** (Displays certificate expired alert)
  - Revoked: **`CPSTL-2025-0045`** (Displays revoked status warning)
  - Invalid: Try searching a fake certificate (e.g. `CPSTL-9999-9999`) to verify the custom fail message:
    *"This certificate could not be verified through the CPSTL Certificate Verification System."*

#### 2. Administrative Control Panel
Open your browser and visit:
`http://localhost/CPSTL/admin/login.php`
- Sign in with the default credentials:
  - **Username:** `admin`
  - **Password:** `admin123`
- Inspect the interactive statistics dashboard cards, chart visualizations, Trainees CRUD panel, Certificates CRUD panel, Logs, and Administrative account manager.

---

## 🔒 Security Best Practices for Production
- Change the default passwords immediately for `admin` and `manager` in the **Manage Admins** panel.
- Ensure `config/database.php` database connection strings are secured and not exposed to the public.
- If utilizing SSL/HTTPS in production, sessions will automatically run with the secure cookie flag enabled.
