# CreativeStudio — Portfolio Website
## Graphic Designer Portfolio with Admin Panel

---

## 📁 Project Structure

```
portfolio/
├── index.html              ← Public portfolio (homepage)
├── config.php              ← Database config (edit this first!)
├── schema.sql              ← Database setup SQL
├── .htaccess               ← Apache security rules
├── assets/
│   ├── css/style.css       ← Main stylesheet
│   └── js/main.js          ← Main JavaScript
├── api/
│   ├── projects.php        ← Public: fetch projects JSON
│   └── contact.php         ← Public: submit contact form
├── admin/
│   ├── login.php           ← Admin login
│   ├── dashboard.php       ← Admin dashboard
│   ├── save_project.php    ← Save new project + media
│   ├── delete_project.php  ← Delete project
│   └── logout.php          ← Logout
└── uploads/
    ├── images/             ← Uploaded images (auto-created)
    └── videos/             ← Uploaded videos (auto-created)
```

---

## ⚡ Quick Setup

### 1. Requirements
- PHP 8.0+ with PDO MySQL extension
- MySQL 8.0+ (or MariaDB 10.5+)
- Apache with mod_rewrite enabled
- (or Nginx with equivalent config)

### 2. Database Setup
1. Open MySQL (phpMyAdmin or CLI)
2. Run `schema.sql`:
   ```sql
   SOURCE /path/to/portfolio/schema.sql;
   ```

### 3. Configure
Edit `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'portfolio_db');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('SITE_URL', 'https://yourdomain.com');
```

### 4. File Permissions
```bash
chmod 755 uploads/
chmod 755 uploads/images/
chmod 755 uploads/videos/
```

### 5. Admin Login
- **URL**: `yourdomain.com/admin/login.php`
- **Username**: `admin`
- **Password**: `Admin@2024!`

> ⚠️ Change the password immediately after first login via your database!

---

## 🎨 Features

### Public Portfolio
- Stunning hero with animated background, counters, orb effects
- Dynamic project grid with category filtering
- Full-screen lightbox with image/video gallery
- About section with animated skill bars
- 6 service cards with hover effects
- Auto-scrolling testimonials carousel
- Contact form with validation
- Custom animated cursor
- Page load animation
- 3D tilt effect on cards

### Admin Panel
- Secure login with CSRF protection
- Dashboard with stats (projects, messages, views, media)
- Add projects with bulk file upload (images + videos)
- Drag & drop file upload with preview
- Featured / draft / published toggles
- Delete projects (removes files from disk)
- View all contact messages

### Security
- Password hashed with bcrypt
- CSRF tokens on all forms
- PDO prepared statements (no SQL injection)
- Session validation against database
- Uploads directory protected from PHP execution
- Security headers via .htaccess
- Rate limiting on contact form

---

## 🌐 Customisation

### Change Designer Info
Edit `index.html`:
- Designer name, location, email, phone
- Social media links
- About section text and skills

### Change Colors
Edit `assets/css/style.css`, `:root` variables:
```css
--orange: #ff6b00;      ← Primary accent
--black:  #0a0a0a;      ← Background
--white:  #ffffff;      ← Text
```

### Change Admin Password
In MySQL:
```sql
USE portfolio_db;
UPDATE admins SET password_hash = '$2y$12$...' WHERE username = 'admin';
```
Generate hash in PHP: `echo password_hash('NewPassword!', PASSWORD_BCRYPT, ['cost'=>12]);`

---

## 📧 Support
Built with ❤️ and orange. Powered by PHP + MySQL.
