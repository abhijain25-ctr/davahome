# DAVAHOME — PRODUCTION DEPLOYMENT & INFRASTRUCTURE RUNBOOK

> [!IMPORTANT]
> This document specifies the official Production Deployment Sequence and Infrastructure Specifications for **DAVAHOME Pharmacy Management Software** (Release Candidate `v1.0.0-RC1`, Git Commit `8733c5f406fd5ff730751467a2f82626811ea364`).

---

## 1. Target Infrastructure Topology

| Component | Target Specification | Configuration Detail |
| :--- | :--- | :--- |
| **Cloud Provider** | AWS / DigitalOcean / Linode | Dedicated Production VPS / EC2 Compute |
| **OS** | Ubuntu 22.04 LTS (x86_64) | Production Hardened Kernel |
| **Web Server** | Nginx 1.24+ | Reverse Proxy + FastCGI to PHP-FPM 8.3 |
| **PHP Version** | PHP 8.3-FPM | Extensions: `pdo_sqlite`, `pdo_mysql`, `mbstring`, `gd`, `bcmath`, `xml`, `zip` |
| **Database** | SQLite 3.40+ / MySQL 8.0 | Isolated database file / private VPC subnet (`127.0.0.1`) |
| **Cache & Session** | Redis 7.0 / Laravel File Driver | Local loopback `127.0.0.1:6379` |
| **Queue Worker** | Supervisor / Systemd | Non-root daemon user (`www-data`) |
| **Public Ports** | `80` (HTTP -> HTTPS Redirect), `443` (HTTPS) | All database, cache, and SSH ports restricted via `ufw` |

---

## 2. Nginx Web Server Configuration (`/etc/nginx/sites-available/davahome`)

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name app.davahome.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name app.davahome.com;

    root /var/www/davahome/public;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/app.davahome.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/app.davahome.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # Security Response Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Block PHP execution inside public storage uploads
    location ~ ^/storage/.*\.php$ {
        deny all;
        return 404;
    }

    # Restrict dotfiles (.env, .git, .htaccess)
    location ~ /\. {
        deny all;
        access_log off;
        log_not_found off;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## 3. Production Deployment Command Sequence

```bash
# 1. Clone Release Candidate into versioned releases folder
cd /var/www/releases
git clone https://github.com/davahome/davahome-app.git release-v1.0.0-RC1
cd release-v1.0.0-RC1
git checkout 8733c5f406fd5ff730751467a2f82626811ea364

# 2. Install production dependencies (no dev packages)
composer install --no-dev --optimize-autoloader

# 3. Copy production environment file & generate key
cp /var/www/shared/.env .env

# 4. Execute safe schema migrations
php artisan migrate --force

# 5. Build production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 6. Set directory permissions
chown -R www-data:www-data /var/www/releases/release-v1.0.0-RC1
chmod -R 755 storage bootstrap/cache

# 7. Symlink release to active deployment
ln -sfn /var/www/releases/release-v1.0.0-RC1 /var/www/davahome

# 8. Reload PHP-FPM and Nginx
sudo systemctl reload php8.3-fpm
sudo systemctl reload nginx
```

---

## 4. Rollback Workflow

In case of deployment anomaly:
```bash
# Point web server symlink back to previous stable release
ln -sfn /var/www/releases/release-v1.0.0-RC0 /var/www/davahome

# Reload services
sudo systemctl reload php8.3-fpm
sudo systemctl reload nginx
```
*(Do NOT run `migrate:fresh` or `db:wipe` during rollback).*
