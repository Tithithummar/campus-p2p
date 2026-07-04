# CampusP2P — Setup Guide

## Prerequisites
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.3+
- Apache or Nginx with mod_rewrite
- A web server like XAMPP, WAMP, or Laragon

---

## Installation

### 1. Place Files
Copy the `campusp2p/` folder into your web root:
- XAMPP: `C:/xampp/htdocs/campusp2p/`
- Linux: `/var/www/html/campusp2p/`

### 2. Create Database
Open phpMyAdmin or MySQL CLI and run:
```sql
source /path/to/campusp2p/config/schema.sql
```
Or paste the contents of `config/schema.sql` into phpMyAdmin's SQL tab.

### 3. Configure Database
Edit `config/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'campusp2p');
define('DB_USER', 'root');        // your MySQL user
define('DB_PASS', '');            // your MySQL password
define('SITE_URL', 'http://localhost/campusp2p');
```

### 4. Create Uploads Folder
```bash
mkdir campusp2p/uploads
chmod 755 campusp2p/uploads
```

### 5. Open in Browser
Visit: `http://localhost/campusp2p/`

---

## Demo Accounts
| Role    | Email              | Password    |
|---------|--------------------|-------------|
| Junior  | junior@demo.com    | password123 |
| Senior  | senior@demo.com    | password123 |
| Faculty | faculty@demo.com   | password123 |

---

## File Structure
```
campusp2p/
├── index.php              ← Landing page
├── dashboard.php          ← Role-based dashboard
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   ├── config.php         ← DB + helpers
│   └── schema.sql         ← Database schema
├── includes/
│   ├── sidebar.php        ← Sidebar component
│   └── topbar.php         ← Top bar component
├── faculty/
│   └── analytics.php      ← Faculty analytics
├── assets/
│   ├── css/
│   │   ├── style.css      ← Global styles
│   │   ├── landing.css    ← Landing page styles
│   │   └── dashboard.css  ← Dashboard layout
│   └── js/
│       ├── landing.js     ← Landing animations
│       └── app.js         ← Dashboard JS
└── uploads/               ← User uploaded files (create manually)
```

---

## Role Capabilities

### Junior
- Browse approved materials & projects
- Ask doubts, view answers
- Earn points for engagement

### Senior
- Upload study materials (pending faculty approval)
- Upload projects (pending approval)
- Solve junior doubts → earn points
- Earn certificates based on milestones

### Faculty
- Approve/reject materials and projects
- Resolve escalated doubts
- View department analytics
- Manage users

---

## Extending the Platform
All pages follow the same pattern:
```php
<?php
session_start();
require_once __DIR__ . '/config/config.php';
requireLogin();
// requireRole('faculty'); // optional role guard

$currentPage = 'mypage';
$pageTitle   = 'My Page';
?>
<!DOCTYPE html>
...
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/topbar.php'; ?>
```
