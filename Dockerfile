FROM php:8.2-apache

# 安裝 mysqli 擴展
RUN docker-php-ext-install mysqli && \
    docker-php-ext-enable mysqli

# 啟用 Apache mod_rewrite（如果需要）
RUN a2enmod rewrite



