# Sử dụng image PHP có sẵn Apache
FROM php:8.2-apache

# Cài đặt extension cần cho PDO MySQL
RUN docker-php-ext-install pdo pdo_mysql

# Copy toàn bộ mã nguồn vào thư mục web của Apache
COPY . /var/www/html/

# Thiết lập thư mục làm việc
WORKDIR /var/www/html/

# Bật mod_rewrite (nếu em dùng rewrite URL)
RUN a2enmod rewrite

# Set quyền cho thư mục uploads/logs
RUN chmod -R 755 /var/www/html/uploads /var/www/html/logs || true

# Expose cổng 80 cho web
EXPOSE 80

# Khởi động Apache khi container chạy
CMD ["apache2-foreground"]
