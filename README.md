# 🎮 Internet Cafe System

A web-based Internet Cafe Management System built with **PHP** and **MySQL**. It supports two roles — **Admin** and **Customer** — with features for managing computer stations, user sessions, and payments.

---

## 📸 Features

### 👤 Customer
- Register & log in
- View available stations
- Start / end internet sessions
- View session history & billing

### 🛠️ Admin
- Manage all computer stations (add, edit, status)
- Manage users (view, edit, delete)
- Monitor active sessions
- View payment records & reports

---

## 🗂️ Project Structure

```
internet-cafe/
├── admin/                  # Admin panel pages
│   ├── dashboard.php
│   ├── manage_sessions.php
│   ├── manage_stations.php
│   └── manage_users.php
├── config/
│   └── database.php        # DB connection (reads from .env)
├── css/                    # Stylesheets
├── customer/               # Customer panel pages
│   ├── dashboard.php
│   ├── start_session.php
│   ├── end_session.php
│   └── my_sessions.php
├── database/
│   └── schema.sql          # Database schema & seed data
├── includes/
│   ├── functions.php       # Shared helper functions
│   └── session_check.php   # Auth guard
├── js/                     # JavaScript files
├── index.php               # Login page
├── logout.php
├── register.php
├── .env.example            # Environment variable template
└── .gitignore
```

---

## ⚙️ Requirements

| Tool | Version |
|------|---------|
| PHP  | 8.0+    |
| MySQL / MariaDB | 10.4+ |
| Apache (or any PHP-compatible server) | — |

---

## 🚀 Getting Started

### 1. Clone the Repository

```bash
git clone https://github.com/YOUR_USERNAME/internet-cafe.git
cd internet-cafe
```

### 2. Set Up the Database

```bash
# Log in to MySQL
mysql -u root -p

# Import the schema (creates DB, tables, and default admin)
mysql -u root -p < database/schema.sql
```

> The default admin credentials are set in `database/schema.sql`. **Change the password immediately after first login.**

### 3. Configure Environment Variables

Copy the example env file and fill in your database credentials:

```bash
cp .env.example .env
```

Edit `.env`:

```env
DB_HOST=localhost
DB_USER=root
DB_PASS=your_password_here
DB_NAME=internet_cafe_data
DB_PORT=3306
```

### 4. Run the Application

#### 🐧 Ubuntu / Linux (with Apache)

```bash
# Install required packages if not already installed
sudo apt update
sudo apt install apache2 php libapache2-mod-php php-mysqli mysql-server -y

# Start services
sudo systemctl start apache2
sudo systemctl start mysql

# Symlink or copy project to Apache web root
sudo ln -s "$(pwd)" /var/www/html/internet-cafe

# Open in browser
# http://localhost/internet-cafe
```

#### 🐧 Ubuntu / Linux (with PHP built-in server — quick dev mode)

```bash
# From the project root directory
php -S localhost:8000

# Open in browser
# http://localhost:8000
```

> **Note:** The built-in PHP server is for development only. Use Apache for a more realistic environment.

#### 🪟 Windows (XAMPP)

1. Place the project folder in `C:\xampp\htdocs\internet-cafe`
2. Start **Apache** and **MySQL** from the XAMPP Control Panel
3. Import `database/schema.sql` via **phpMyAdmin** (`http://localhost/phpmyadmin`)
4. Visit `http://localhost/internet-cafe`

---

## 🔐 Default Login

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `password` |

> ⚠️ **Change the default admin password immediately after setup!**

---

## 🛢️ Database Overview

| Table | Description |
|-------|-------------|
| `users` | Admin and customer accounts |
| `stations` | Computer stations in the cafe |
| `sessions` | Active and completed usage sessions |
| `payments` | Top-ups and session charges |

---

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature-name`
3. Commit your changes: `git commit -m 'feat: add your feature'`
4. Push to the branch: `git push origin feature/your-feature-name`
5. Open a Pull Request

---

## 📄 License

This project is open-source and available under the [MIT License](LICENSE).
