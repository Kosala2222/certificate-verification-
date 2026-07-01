# CPSTL Certificate Verification System

A secure, professional, web-based certificate verification registry developed for **Ceylon Petroleum Storage Terminals Limited (CPSTL)**. This system enables employers, regulatory bodies, and authorized personnel to instantly verify the authenticity of training certificates issued by CPSTL for Bowser Crew Members (specifically the *"Fire and Safety Training Program for Flammable Liquid Transport"*).

---

## 🚀 Key Features

### 1. Public Verification Module
- **Instant Search:** Verification registry lookup accessible to the public without login.
- **Visual Validation Cards:** Beautiful color-coded cards indicating certificate status:
  - 🟢 **Valid:** Green gradient card with verified badge.
  - 🟡 **Expired:** Amber card indicating training validity has elapsed.
  - 🔴 **Revoked:** Crimson card warning that the certificate has been cancelled.
- **Privacy Masking:** Automatically masks trainee's sensitive details (NIC/Passport) on the public portal (e.g. `1992XXXX1234`) while showing training credentials in full.
- **Verification QR Codes:** Dynamically generated QR codes on certificates containing the direct digital verification URL.
- **Printable Layout:** Seamlessly prints certificate credentials directly via browser print styled for A4 paper.

### 2. Administrative Control Center
- **Interactive Dashboard:** Complete metrics showing Total, Active, Expired, and Lookup counts with beautiful visual charts powered by Chart.js.
- **Proactive Expiring:** Automatically identifies and transitions certificates to "Expired" status on-the-fly when their valid dates elapse.
- **Trainee Directory:** Full AJAX CRUD management of course participants, including duplicates prevention for NICs/Passports.
- **Certificate Registry:** Full CRUD control over issued certificates with dynamic QR code creation and A4 print sheet layout previews.
- **Verification Audit Logs:** Complete records tracking public lookup history (IPs, dates, lookups, results).
- **Administrative Audit Trail:** Real-time log tracing every administrator action (adds, updates, deletes, logins) for compliance.
- **Super-Admin Permissions:** Restricts administrative account additions/updates/deletions strictly to Super Administrators.
- **Data Export Utilities:**
  - **Excel (CSV):** Quick download of the complete certificate database records using PHP streams.
  - **PDF:** Professional Landscape A4 report of issued training credentials drawn using FPDF.

---

## 🔒 Security Architecture
- **Prepared Statements (PDO):** Strict sql injection prevention across all data actions.
- **XSS Escaping:** Custom `escape()` wrapper utilizing `htmlspecialchars` on all dynamic HTML outputs.
- **CSRF Protection:** Generates cryptographically secure session-bound CSRF tokens required on all data-writing form submissions (including asynchronous AJAX actions).
- **Session Protections:** Configured session cookie controls (`httponly`, `samesite=Strict`) and session ID regenerations during logins to counter session hijackings.
- **Inactivity Timeout:** Administrative sessions automatically expire and log out users after 15 minutes of inactivity.

---

## 📁 Directory Structure Overview

```
CPSTL/
├── config/
│   └── database.php             # PDO database connection settings
├── database/
│   └── schema.sql               # MySQL database tables schema & sample data
├── includes/
│   ├── auth.php                 # Admin authentication and session timeout controls
│   ├── functions.php            # CSRF, XSS escaping, logging, and audit handlers
│   └── libs/
│       ├── fpdf/
│       │   └── fpdf.php         # FPDF Landscape PDF generator library
│       └── phpqrcode/
│           └── phpqrcode.php    # Merged phpqrcode generator library
├── public/
│   ├── index.php                # Public homepage with lookup form
│   ├── verify.php               # Public verification processor & details
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css        # Main stylesheet
│   │   ├── js/
│   │   │   └── main.js          # Client-side validation
│   │   └── images/
│   └── uploads/
│       └── qrcodes/             # Destination for generated QR codes
└── admin/
    ├── index.php                # Admin dashboard & stats
    ├── login.php                # Secure admin login form
    ├── logout.php               # Secure admin session destruction
    ├── trainees.php             # Trainees management console
    ├── certificates.php         # Certificates management console
    ├── verifications.php        # Lookup history viewer
    ├── audit_logs.php           # Admin action history viewer
    ├── admins.php               # Admin users editor (Super Admin only)
    ├── export.php               # CSV excel report generator
    ├── export_pdf.php           # Registry summary PDF report drawer
    ├── print_cert.php           # Certificate details print sheet
    ├── includes/
    │   ├── header.php           # Admin HTML header template
    │   ├── footer.php           # Admin HTML footer template
    │   └── sidebar.php          # Admin sidebar template
    └── ajax/
        ├── trainee_handler.php   # Trainees AJAX controller
        └── certificate_handler.php # Certificates AJAX controller
```

---

## ⚙️ Quick Installation Settings
1. Extract or copy the `CPSTL` folder into your local web server root directory (e.g. `C:\xampp\htdocs\CPSTL\`).
2. Run SQL import of `database/schema.sql` inside phpMyAdmin to initialize the `cpstl_certs` database.
3. Access the portals:
   - **Public Portal:** `http://localhost/CPSTL/public/index.php`
   - **Admin Panel:** `http://localhost/CPSTL/admin/login.php`
4. **Default Administrative Credentials:**
   - **Username:** `admin`
   - **Password:** `admin123`
