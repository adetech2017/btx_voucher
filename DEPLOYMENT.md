# BTX Voucher - Employee Expense Reimbursement System
## Deployment and Configuration Guide

### Overview
This Laravel application integrates with Bitrix24 to provide a comprehensive employee expense reimbursement system that follows your organization's actual hierarchy structure.

---

## 📋 Prerequisites

### System Requirements
- **PHP 8.2+**
- **MySQL 8.0+ / PostgreSQL 13+**
- **Composer 2.0+**
- **Node.js 18+ & NPM**
- **Web Server** (Apache/Nginx)
- **SSL Certificate** (required for Bitrix24 webhooks)

### Bitrix24 Requirements
- **Bitrix24 account** with admin access
- **Developer access** to create applications
- **Organizational hierarchy** properly set up in Bitrix24:
  - Employee reporting structure (`UF_HEAD` fields)
  - Department structure
  - Finance team members identified

---

## 🚀 Installation Steps

### 1. Clone and Setup Laravel Application

```bash
# Clone the repository
cd /var/www/html  # or your web directory
git clone <repository-url> btx_voucher
cd btx_voucher

# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Create storage link
php artisan storage:link
```

### 2. Environment Configuration

Edit `.env` file with your settings:

```env
# Application Settings
APP_NAME="BTX Voucher System"
APP_ENV=production
APP_KEY=base64:YOUR_GENERATED_KEY
APP_DEBUG=false
APP_TIMEZONE=Africa/Lagos
APP_URL=https://your-domain.com

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=btx_voucher
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

# Bitrix24 Configuration
BITRIX24_CLIENT_ID=your_bitrix24_client_id
BITRIX24_CLIENT_SECRET=your_bitrix24_client_secret

# Mail Configuration (for notifications)
MAIL_MAILER=smtp
MAIL_HOST=your_smtp_host
MAIL_PORT=587
MAIL_USERNAME=your_email@company.com
MAIL_PASSWORD=your_email_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@your-company.com
MAIL_FROM_NAME="BTX Voucher System"

# File Storage (for receipts)
FILESYSTEM_DISK=public

# Session Configuration
SESSION_DRIVER=database
SESSION_LIFETIME=120

# Cache Configuration
CACHE_DRIVER=file
QUEUE_CONNECTION=database
```

### 3. Database Setup

```bash
# Create database
mysql -u root -p
CREATE DATABASE btx_voucher CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'btx_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON btx_voucher.* TO 'btx_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Run migrations
php artisan migrate

# Seed expense types and categories
php artisan db:seed --class=ExpenseTypesAndCategoriesSeeder
```

### 4. File Permissions

```bash
# Set proper permissions
sudo chown -R www-data:www-data /var/www/html/btx_voucher
sudo chmod -R 755 /var/www/html/btx_voucher
sudo chmod -R 775 /var/www/html/btx_voucher/storage
sudo chmod -R 775 /var/www/html/btx_voucher/bootstrap/cache
```

---

## 🔧 Bitrix24 Configuration

### 1. Create Bitrix24 Application

1. **Login to Bitrix24** as administrator
2. **Go to Applications** → **Developer resources**
3. **Create new application** with these settings:

```
Application Name: BTX Voucher System
Application Code: btx_voucher
Handler URL: https://your-domain.com/bitrix24/install
Initial Installation: https://your-domain.com/bitrix24/install
Application Scopes:
- crm (for integration with deals/leads)
- catalog (for product integration)
- lists (for custom data)
- task (for approval tasks)
- user (for employee hierarchy)
- sonet_group (for team management)
```

### 2. Configure Application Handlers

In your Bitrix24 app settings, set these URLs:

```
Installation Handler: https://your-domain.com/bitrix24/install
Uninstall Handler: https://your-domain.com/bitrix24/uninstall
Placement Handler: https://your-domain.com/bitrix24/placement

OAuth Redirect URI: https://your-domain.com/bitrix24/oauth/callback
```

### 3. Application Placements

Configure where the app appears in Bitrix24:

```json
{
  "CRM_LEAD_LIST_TOOLBAR": {
    "title": "Expense Management",
    "handler": "https://your-domain.com/bitrix24/crm/lead/toolbar"
  },
  "CRM_DEAL_LIST_TOOLBAR": {
    "title": "Expense Management",
    "handler": "https://your-domain.com/bitrix24/crm/deal/toolbar"
  },
  "CALL_CARD": {
    "title": "Quick Expense",
    "handler": "https://your-domain.com/bitrix24/call/card"
  }
}
```

### 4. Update Manifest File

Edit `manifest.json` with your actual details:

```json
{
    "client_id": "local.your_app_id.your_domain",
    "version": "1.0.0",
    "scope": [
        "crm", "catalog", "lists", "task", "user", "sonet_group"
    ],
    "install_handler": "https://your-domain.com/bitrix24/install",
    "uninstall_handler": "https://your-domain.com/bitrix24/uninstall",
    "placement_handler": "https://your-domain.com/bitrix24/placement",
    "placements": {
        "CRM_LEAD_LIST_TOOLBAR": "https://your-domain.com/bitrix24/crm/lead/toolbar",
        "CRM_DEAL_LIST_TOOLBAR": "https://your-domain.com/bitrix24/crm/deal/toolbar"
    },
    "settings": {
        "name": "BTX Voucher System",
        "description": "Employee expense reimbursement system with dynamic approval workflow",
        "icon": "https://your-domain.com/icon.png"
    }
}
```

---

## 👥 Organizational Structure Setup

### 1. Employee Hierarchy Configuration

Ensure your Bitrix24 has proper hierarchy:

```
1. Set Manager for each employee:
   - Go to Company → Employees
   - Edit each employee
   - Set "Manager" field (UF_HEAD)

2. Department Structure:
   - Go to Company → Departments
   - Create departments
   - Set Department Heads
   - Assign employees to departments

3. Finance Team Setup:
   - Create "Finance" department
   - Add finance team members
   - Set positions with "Finance" in the title
```

### 2. Custom Fields (Optional)

Add these custom fields to enhance functionality:

```
User Fields:
- UF_APPROVAL_LIMIT (Employee's approval limit)
- UF_EXPENSE_BUDGET (Monthly expense budget)

Deal/Lead Fields:
- UF_VOUCHER_CODE (Associated voucher)
- UF_VOUCHER_STATUS (Voucher status)
- UF_VOUCHER_VALUE (Voucher value)
```

---

## 🌐 Web Server Configuration

### Apache Configuration

Create virtual host `/etc/apache2/sites-available/btx-voucher.conf`:

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/html/btx_voucher/public

    Redirect permanent / https://your-domain.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName your-domain.com
    DocumentRoot /var/www/html/btx_voucher/public

    SSLEngine on
    SSLCertificateFile /path/to/ssl/certificate.crt
    SSLCertificateKeyFile /path/to/ssl/private.key

    <Directory /var/www/html/btx_voucher/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/btx-voucher_error.log
    CustomLog ${APACHE_LOG_DIR}/btx-voucher_access.log combined
</VirtualHost>
```

Enable the site:
```bash
sudo a2ensite btx-voucher.conf
sudo a2enmod rewrite ssl
sudo systemctl restart apache2
```

### Nginx Configuration

Create `/etc/nginx/sites-available/btx-voucher`:

```nginx
server {
    listen 80;
    server_name your-domain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name your-domain.com;
    root /var/www/html/btx_voucher/public;

    ssl_certificate /path/to/ssl/certificate.crt;
    ssl_certificate_key /path/to/ssl/private.key;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the site:
```bash
sudo ln -s /etc/nginx/sites-available/btx-voucher /etc/nginx/sites-enabled/
sudo systemctl restart nginx
```

---

## 🔒 Security Configuration

### 1. Application Security

```bash
# Set secure permissions
find /var/www/html/btx_voucher -type f -exec chmod 644 {} \;
find /var/www/html/btx_voucher -type d -exec chmod 755 {} \;
chmod -R 775 /var/www/html/btx_voucher/storage
chmod -R 775 /var/www/html/btx_voucher/bootstrap/cache

# Protect sensitive files
echo "deny from all" > /var/www/html/btx_voucher/.env.htaccess
```

### 2. Database Security

```sql
-- Create dedicated database user
CREATE USER 'btx_voucher'@'localhost' IDENTIFIED BY 'complex_secure_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON btx_voucher.* TO 'btx_voucher'@'localhost';
FLUSH PRIVILEGES;
```

### 3. SSL/HTTPS Setup

```bash
# Install Let's Encrypt SSL (recommended)
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d your-domain.com
```

---

## 📊 Queue and Background Jobs

### 1. Setup Queue Worker

```bash
# Install supervisor
sudo apt install supervisor

# Create supervisor configuration
sudo nano /etc/supervisor/conf.d/btx-voucher-worker.conf
```

Add this configuration:

```ini
[program:btx-voucher-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/btx_voucher/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/html/btx_voucher/storage/logs/worker.log
stopwaitsecs=3600
```

Start the worker:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start btx-voucher-worker:*
```

### 2. Setup Cron Jobs

```bash
# Edit crontab
sudo crontab -e

# Add Laravel scheduler
* * * * * cd /var/www/html/btx_voucher && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🧪 Testing and Validation

### 1. Application Testing

```bash
# Run feature tests
php artisan test

# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();

# Test file permissions
php artisan storage:link
```

### 2. Bitrix24 Integration Testing

1. **Install app in Bitrix24**
2. **Test OAuth flow**
3. **Verify user hierarchy detection**
4. **Test expense submission**
5. **Validate approval workflow**

### 3. Performance Testing

```bash
# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Optimize autoloader
composer install --optimize-autoloader --no-dev
```

---

## 📈 Monitoring and Maintenance

### 1. Log Monitoring

```bash
# Application logs
tail -f /var/www/html/btx_voucher/storage/logs/laravel.log

# Web server logs
tail -f /var/log/nginx/access.log
tail -f /var/log/nginx/error.log
```

### 2. Backup Strategy

```bash
#!/bin/bash
# Create backup script /home/backups/btx-voucher-backup.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/home/backups/btx-voucher"

# Database backup
mysqldump -u btx_voucher -p btx_voucher > $BACKUP_DIR/db_backup_$DATE.sql

# File backup
tar -czf $BACKUP_DIR/files_backup_$DATE.tar.gz /var/www/html/btx_voucher/storage/app/public

# Keep only last 30 days
find $BACKUP_DIR -name "*.sql" -mtime +30 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +30 -delete
```

Add to crontab:
```bash
0 2 * * * /home/backups/btx-voucher-backup.sh
```

### 3. Updates and Maintenance

```bash
# Regular maintenance commands
php artisan queue:restart
php artisan config:clear
php artisan view:clear
php artisan route:clear

# Update dependencies
composer update
npm update
```

---

## 🎯 Bitrix24 Marketplace Deployment

### 1. Prepare for Marketplace

```bash
# Create deployment package
zip -r btx-voucher-marketplace.zip . -x "*.git*" "node_modules/*" "vendor/*" "*.env*"
```

### 2. Marketplace Submission

1. **Login to Bitrix24 Partner Portal**
2. **Upload application package**
3. **Fill application details**:
   - Name: BTX Voucher - Expense Management
   - Category: Business Processes
   - Description: Employee expense reimbursement system
   - Price: Set according to your business model
   - Supported languages: English, Others as needed

### 3. Documentation for Users

Create user documentation including:
- Installation guide
- User manual
- Admin configuration guide
- Troubleshooting guide

---

## 🛠️ Troubleshooting

### Common Issues

**1. SSL Certificate Issues**
```bash
# Verify SSL
curl -I https://your-domain.com
# Should return 200 OK
```

**2. Database Connection Issues**
```bash
# Test database connection
php artisan tinker
>>> DB::select('SELECT 1');
```

**3. File Permission Issues**
```bash
# Fix permissions
sudo chown -R www-data:www-data /var/www/html/btx_voucher
sudo chmod -R 755 /var/www/html/btx_voucher
sudo chmod -R 775 /var/www/html/btx_voucher/storage
```

**4. Bitrix24 Webhook Issues**
- Ensure HTTPS is working
- Check firewall settings
- Verify webhook URLs are accessible

### Support and Documentation

- **Laravel Documentation**: https://laravel.com/docs
- **Bitrix24 API Documentation**: https://apidocs.bitrix24.com/
- **Application Logs**: `/storage/logs/laravel.log`

---

## 📞 Support Information

For technical support:
- Email: support@your-company.com
- Documentation: https://your-domain.com/docs
- Issue Tracker: https://github.com/your-repo/issues

---

**Deployment Checklist:**
- [ ] PHP 8.2+ installed
- [ ] Database created and configured
- [ ] SSL certificate installed
- [ ] Bitrix24 app created
- [ ] Environment variables set
- [ ] File permissions configured
- [ ] Queue workers running
- [ ] Cron jobs scheduled
- [ ] Backups configured
- [ ] Testing completed
- [ ] Monitoring set up

**🎉 Your BTX Voucher System is now ready for production!**