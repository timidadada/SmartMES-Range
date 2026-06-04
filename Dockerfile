FROM php:7.4-apache

# 安装 mysqli 和 Redis 扩展
RUN docker-php-ext-install mysqli \
    && pecl install redis-5.3.7 \
    && docker-php-ext-enable redis

# 启用 Apache mod_rewrite
RUN a2enmod rewrite

# 设置 DocumentRoot 为 project/public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/project/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 复制项目源代码（保留目录结构）
COPY project/ /var/www/html/project/

# 设置 uploads 目录权限（允许写入）
RUN chown -R www-data:www-data /var/www/html/project/public/uploads \
    && chmod 755 /var/www/html/project/public/uploads

# VULN (V-03): uploads 目录允许 PHP 执行（故意不禁用 php_flag engine off）

# 开放 80 端口
EXPOSE 80
