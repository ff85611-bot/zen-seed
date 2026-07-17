FROM php:8.2-apache

# 新增這一行：安裝並啟用 MySQL 資料庫驅動（解決 could not find driver 關鍵）
RUN docker-php-ext-install pdo pdo_mysql mysqli

RUN a2enmod rewrite

# 1. 將專案內的所有檔案複製進去
COPY . /var/www/html/

# 2. 強制將所有網頁檔案設為「所有人皆可讀取」
RUN chmod -R 755 /var/www/html/

# 3. 確保 Apache 的執行者擁有這些檔案
RUN chown -R www-data:www-data /var/www/html/

EXPOSE 80
