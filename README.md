# SwatantraPost - Professional News Portal (PHP Edition)

SwatantraPost is a full-stack, enterprise-grade news website built with a **Pure PHP** architecture. This version removes all Node.js/React dependencies for easier deployment on standard Apache/XAMPP hosting.

## 🚀 Features
- **Monolithic PHP Architecture**: No Node.js required.
- **Frontend**: PHP Templates + Tailwind CSS (via CDN).
- **Backend**: PHP (PDO for secure database interactions).
- **Database**: MySQL with UUID-based identifiers.
- **Design**: Fully Responsive, Dark Mode, Premium Aesthetics.
- **SEO**: Optimized with server-side rendered meta tags.

## 📁 Project Structure
- `/admin`: Management panel (News, Users, Ads).
- `/includes`: Reusable PHP templates (Header, Navbar, Footer, Ticker).
- `/backend`: Logic for database connection and security.
- `/sql`: Database schema and sample data.
- `index.php`: Main landing page.
- `news-detail.php`: Article viewing page.
- `category.php`: News by category.

## 🛠️ Installation

### 1. Database Setup
1. Open XAMPP Control Panel and start **Apache** and **MySQL**.
2. Go to `phpMyAdmin` (http://localhost/phpmyadmin).
3. Create a new database named `swatantrapost`.
4. Import the SQL file: `C:\xampp\htdocs\Newss channel\sql\database.sql`.

### 2. Access the Website
Once the database is imported, you can access the site directly at:
[**http://localhost/Newss channel/index.php**](http://localhost/Newss%20channel/index.php)

## 🔐 Admin Access
- Default Admin Email: `admin@swatantrapost.com`
- Default Admin Password: `password` (Requires implementation of admin/login.php)

---
Developed by Antigravity
"#SwatantraPost" 
