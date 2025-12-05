# 🚀 Quick Setup Guide

## For Your Friend to Clone and Run

### 1️⃣ Clone the Repository
```bash
git clone https://github.com/YOUR_USERNAME/ProjetCovoiturage.git
cd ProjetCovoiturage
```

### 2️⃣ Setup Database Configuration
```bash
# Copy the example config file
cp config/database.example.php config/database.php
```

Edit `config/database.php` and update the credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');           // Your MySQL username
define('DB_PASS', '');               // Your MySQL password
define('DB_NAME', 'covoiturage');
```

### 3️⃣ Create Database
1. Open PHPMyAdmin: `http://localhost/phpmyadmin`
2. Create a new database named: `covoiturage`
3. Select encoding: `utf8mb4_general_ci`
4. Import the SQL file: `sql/create_database.sql`

**OR** via command line:
```bash
mysql -u root -p
CREATE DATABASE covoiturage CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE covoiturage;
SOURCE sql/create_database.sql;
EXIT;
```

### 4️⃣ Start Your Web Server

**XAMPP (Windows):**
1. Copy project to: `C:\xampp\htdocs\ProjetCovoiturage`
2. Start Apache and MySQL in XAMPP Control Panel
3. Access: `http://localhost/ProjetCovoiturage`

**MAMP (Mac):**
1. Copy project to: `/Applications/MAMP/htdocs/ProjetCovoiturage`
2. Start MAMP
3. Access: `http://localhost:8888/ProjetCovoiturage`

**Linux:**
```bash
sudo cp -r ProjetCovoiturage /var/www/html/
sudo chown -R www-data:www-data /var/www/html/ProjetCovoiturage
sudo systemctl start apache2
sudo systemctl start mysql
```
Access: `http://localhost/ProjetCovoiturage`

### 5️⃣ Login with Test Account
```
Email: marie.dupont@example.com
Password: test123
```

## ✅ That's It!

Your rideshare platform is now running! 🎉

## 🐛 Troubleshooting

### Database connection error
- Check `config/database.php` credentials
- Make sure MySQL is running
- Verify database name is `covoiturage`

### Page not found (404)
- Check your server document root
- Verify project is in correct folder
- Check file permissions (Linux: `chmod -R 755`)

### Blank page
- Check PHP error logs
- Enable error display in development:
  ```php
  // Add to top of index.php temporarily
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
  ```

## 📞 Need Help?

Open an issue on GitHub with:
- Error message
- Browser console output
- PHP/Apache error logs
