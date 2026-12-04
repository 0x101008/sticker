FROM php:8.3-apache

# 需要的扩展与模块：rewrite 用于 .htaccess，headers 用于安全头
RUN a2enmod rewrite headers \
 && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && sed -i 's/^ServerTokens .*/ServerTokens Prod/;s/^ServerSignature .*/ServerSignature Off/' /etc/apache2/apache2.conf

# 站点根目录即代码目录
WORKDIR /var/www/html
COPY . /var/www/html

# 运行时目录（纸条数据不随镜像分发）
RUN mkdir -p /var/www/html/notes/img \
 && chown -R www-data:www-data /var/www/html/notes \
 && rm -rf /var/www/html/.git

EXPOSE 80
