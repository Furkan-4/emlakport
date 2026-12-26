# 1. Aşama: Vue.js Frontend Derlemesi
FROM node:20-alpine AS frontend-builder
WORKDIR /app/frontend
COPY frontend/package*.json ./
RUN npm ci || npm install
COPY frontend/ ./
RUN npm run build

# 2. Aşama: Üretim PHP 8.2 + Apache (Çoklu işlemci/istek, Gzip, OPcache, PostgreSQL/MySQL/SQLite)
FROM php:8.2-apache

# Sistem bağımlılıkları ve PHP PDO + OPcache sürücüleri
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libsqlite3-dev \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql pdo_sqlite opcache \
    && a2enmod rewrite headers deflate expires \
    && rm -rf /var/lib/apt/lists/*

# PHP üretim ayarları ve OPcache
RUN { \
    echo "upload_max_filesize=10M"; \
    echo "post_max_size=32M"; \
    echo "memory_limit=256M"; \
    echo "max_execution_time=60"; \
    echo "expose_php=Off"; \
    echo "opcache.enable=1"; \
    echo "opcache.memory_consumption=64"; \
    echo "opcache.max_accelerated_files=4000"; \
    echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/emlakport.ini

# Apache DocumentRoot -> /var/www/html/backend/public
ENV APACHE_DOCUMENT_ROOT=/app/backend/public
WORKDIR /app

COPY backend/ ./backend/
COPY --from=frontend-builder /app/frontend/dist ./frontend/dist

RUN mkdir -p /app/backend/database /app/backend/storage/app/public/ilanlar /app/backend/storage/app/public/emlakci \
    && chown -R www-data:www-data /app/backend/database /app/backend/storage \
    && chmod -R 775 /app/backend/database /app/backend/storage

# Apache VirtualHost & Prefork ayarları
RUN printf '<VirtualHost *:${PORT}>\n\
    ServerAdmin webmaster@localhost\n\
    DocumentRoot /app/backend/public\n\
    <Directory /app/backend/public>\n\
        AllowOverride All\n\
        Require all granted\n\
        DirectoryIndex router.php\n\
    </Directory>\n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>\n' > /etc/apache2/sites-available/000-default.conf \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/security-custom.conf \
    && a2enconf security-custom \
    && sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf

ENV PORT=10000
EXPOSE 10000

CMD ["sh", "-c", "apache2-foreground"]
