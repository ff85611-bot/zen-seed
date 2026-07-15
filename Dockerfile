# 1. 使用官方的 PHP + Apache 映像檔作為基礎
FROM php:8.2-apache

# 2. 啟用 Apache 的 Rewrite 模組（如果妳的 PHP 有用到 .htaccess 路由）
RUN a2enmod rewrite

# 3. 安裝 MySQL 相關擴充功能（因為妳的專案有連線資料庫）
RUN docker-php-ext-install mysqli pdo pdo_mysql

# 4. 將妳專案資料夾內的所有檔案，複製到容器中的網頁伺服器根目錄
COPY . /var/www/html/

# 5. 確保 Apache 有權限讀取這些檔案
RUN chown -R www-data:www-data /var/www/html/

# 6. 開放 80 埠口供外網連線
EXPOSE 80
