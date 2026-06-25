🏆 ANII Gold Scheme Admin Dashboard
<img width="1472" height="1960" alt="image" src="https://github.com/user-attachments/assets/cf8fd076-5ead-4fc6-bd6a-82232ba96901" />


A premium, highly secure, and feature-rich Web Administration Dashboard for managing gold savings schemes, customer portfolios, payment tracking, KYC verification, and notifications. 

Built with a native PHP & MySQL backend and styled using vanilla CSS with glassmorphism, responsive grids, and clean visual typography.

---

## 🌟 Key Features

### 1. 📊 Interactive Dashboard
- Real-time key performance indicators (KPIs) showing:
  - **Total Collections (INR/₹)**
  - **Active Subscriptions**
  - **Pending & Overdue Installments**
  - **New Signups & Customer Growth**
- Quick action shortcuts and dynamic data visualization tables.

### 2. 👥 Customer & KYC Management
- Full portfolio viewer with personal info, subscription history, and payment details.
- Document-based KYC verification supporting:
  - **Aadhaar**, **PAN Card**, **Passport**, and **Voter ID**.
  - Document image viewer and status toggling (`Pending`, `Verified`, `Rejected`).
- Profile photo upload and document storage.

### 3. 📜 Gold Schemes Configuration
- Define custom gold savings schemes with:
  - Custom durations (e.g., 11 months, 22 months).
  - Monthly subscription amounts.
  - Flexible bonus month maturity configurations (e.g., receive 12 months value for 11 months of saving).
- Toggle active/inactive states for new enrollments.

### 4. 💳 Subscription & Payment Processing
- Enroll customers in active gold schemes.
- Track monthly installment due dates automatically.
- Multi-method payment collection: **Cash**, **UPI**, **Bank Transfer**, **Card**, or **Mobile Wallet**.
- Receipt generation and tracking of transaction reference numbers.
- Filter overdue payments list to send quick collection alerts.

### 5. 📢 Notifications Dispatch Engine
- Compose message broadcasts.
- Target groups: `All Customers`, `Individual Customers`, or `System Administrators`.
- Omnichannel delivery channels: **Push Notifications**, **SMS**, **WhatsApp**, and **Email**.
- Scheduled transmission and execution tracking.

### 6. 🛡️ System Audit Trail
- Automated logging of all administrative actions.
- Tracks target module, specific record ID, action type, IP address, and timestamp.
- Stores old values vs. new values in JSON format for easy diff checking and revision history.

### 7. ⚙️ Settings & Access Control
- General system configurations (App Title, Currency Symbol, Timezone, Lockout Thresholds).
- Administrator management supporting role-based access control (RBAC):
  - 👑 **Superadmin**: Full system access, administrator management, and configurations.
  - 💼 **Manager**: Customer approvals, scheme modifications, and payment collections.
  - 🎧 **Support**: View-only and basic payment collecting privileges.

---

## 🛠️ Technology Stack
- **Backend Core**: PHP 8.x+ (Object-Oriented & Modular architecture, PDO driver)
- **Database**: MySQL 8.0+ / MariaDB (InnoDB engine, foreign keys, indexes, transaction support)
- **Frontend Logic**: Native ES6+ Javascript (AJAX-driven modules, state handling)
- **Styling & UX**: Premium Vanilla CSS (custom HSL variables, glassmorphic panels, dark theme, micro-animations)
- **Typography & Icons**: Cinzel & Inter Google Fonts, Tabler Icons library

---

## 📂 Directory Structure

```text
c:\xampp\htdocs\anii-admin\
│
├── api/                        # RESTful API Endpoints (AJAX Operations)
│   ├── auth.php                # Authentication check and operations
│   ├── customers.php           # Customer data retrieval and edits
│   ├── dashboard_stats.php     # Statistics for dashboard chart loaders
│   ├── export.php              # Export reports data (CSV/Excel)
│   ├── notifications.php       # Notification dispatcher trigger
│   ├── payments.php            # Log payments and fetch outstanding balances
│   ├── reports.php             # Analytical queries
│   ├── schemes.php             # Manage scheme options
│   ├── subscriptions.php       # Handle scheme subscriptions
│   └── toggle_update.php       # Generic controller for inline settings
│
├── assets/                     # Frontend Assets
│   ├── css/
│   │   └── main.css            # Primary style definitions and color systems
│   ├── js/                     # Component scripts & charts integration
│   └── img/
│       └── brandasset.png      # Application branding logo
│
├── database/                   # Database scripts
│   └── schema.sql              # Clean SQL script to bootstrap the DB structure
│
├── includes/                   # Core PHP Bootstrapping Files
│   ├── auth_check.php          # Session check logic (inject on protected screens)
│   ├── config.php              # App Settings, Constants, and Credentials
│   ├── db.php                  # PDO DB connection handler (Singleton pattern)
│   └── functions.php           # Utility functions (XSS filtering, CSRF, Audit log, etc.)
│
├── modules/                    # Application Features Pages
│   ├── customers/              # Customer listing, view profile, edit info
│   ├── notifications/          # Compose and history tracking of alerts
│   ├── payments/               # Payment collectors, list, overdue list, and receipt view
│   ├── reports/                # Analytics on growth & collections
│   ├── schemes/                # Gold scheme templates setup
│   ├── settings/               # General system settings & admin settings
│   └── subscriptions/          # Active customer subscriptions & records
│
├── uploads/                    # File server endpoints
│   └── serve.php               # Securely streams files outside web root (prevents raw access)
│
├── .gitignore                  # Git untracked pattern file
├── .htaccess                   # Rewrite rules & server security policies
├── dashboard.php               # Admin Dashboard Central Page
├── index.php                   # Secure Login Page
├── forgot_password.php         # Request password reset links
├── reset_password.php          # Reset password form (uses timed reset tokens)
├── 403.php                     # Access Forbidden page
└── 404.php                     # Page Not Found handler
```

---

## ⚙️ Installation & Setup

### Prerequisites
1. **Local Server Stack**: [XAMPP](https://www.apachefriends.org/) or [Laragon](https://laragon.org/) (equipped with PHP 8.0+ and MySQL).
2. **Git**: Installed locally.

### Step-by-Step Configuration

1. **Clone or Download the Repository**
   Place the project directory in your web server's root folder:
   - XAMPP: `C:\xampp\htdocs\anii-admin\`
   - Laragon: `C:\laragon\www\anii-admin\`

2. **Configure Database Schema**
   - Start Apache and MySQL through your server control panel.
   - Open your web browser and navigate to `http://localhost/phpmyadmin`.
   - Create a new database named `anii_admin` with collation `utf8mb4_unicode_ci`.
   - Select the database, click the **Import** tab, and select the file located at:
     `c:\xampp\htdocs\anii-admin\database\schema.sql`
   - Click **Import** (or **Go**) to run the script. This creates all tables and inserts seed data.

3. **Establish Application Configuration**
   Open [includes/config.php](file:///c:/xampp/htdocs/anii-admin/includes/config.php) in your editor and adjust settings:
   ```php
   // Base URL configuration (adjust to matching port/host)
   define('BASE_URL',  'http://localhost/anii-admin');

   // Database Connection Details
   define('DB_HOST',    'localhost');
   define('DB_NAME',    'anii_admin');
   define('DB_USER',    'root');
   define('DB_PASS',    ''); // Leave empty on default XAMPP, or write root password
   ```

4. **Verify Upload Directory Setup**
   For security, uploads are stored **one level above** the project directory by default:
   - Path configured in `config.php`: `dirname(ROOT_PATH) . DIRECTORY_SEPARATOR . 'anii-uploads'`
   - Create a folder named `anii-uploads` next to the `anii-admin` folder in your server structure.
     - Target path example: `C:\xampp\htdocs\anii-uploads\`
   - Ensure the server has Write permissions on this directory.

---

## 🔑 Seeding / Demo Credentials
To log in immediately, navigate to `http://localhost/anii-admin` (or your local URL) and use the default seeded account:

- **Superadmin User**
  - **Email**: `admin@anii.com`
  - **Password**: `Admin@1234`

- **Manager User**
  - **Email**: `manager@anii.com`
  - **Password**: `Admin@1234`

- **Support User**
  - **Email**: `support@anii.com`
  - **Password**: `Admin@1234`

---

## 🔒 Security Best Practices Implemented
1. **Parameterized Queries**: All database operations use PHP PDO with native prepare statement bindings to protect against SQL Injection (SQLi).
2. **CSRF Tokens**: Form submissions validate an anti-CSRF token stored in session to prevent Cross-Site Request Forgery.
3. **Password Hashing**: Passwords are saved using `bcrypt` algorithms (`PASSWORD_BCRYPT` with cost factor `12`).
4. **Brute Force Defense**: Account lockout policies trigger after 5 consecutive failed login attempts, blocking the email for 15 minutes.
5. **Secure Upload Storage**: Files (KYC documents and profile photos) are stored outside the public web root (`/anii-uploads/`). The application serves them securely via `uploads/serve.php`, checking for valid session authentication beforehand.
6. **XSS Protection**: Data is sanitized using safe escaping hooks before being outputted in HTML templates.
