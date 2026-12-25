# 1. Aşama: Vue.js Frontend Derlemesi
FROM node:20-alpine AS frontend-builder
WORKDIR /app/frontend
COPY frontend/package*.json ./
RUN npm ci || npm install
COPY frontend/ ./
RUN npm run build

# 2. Aşama: PHP 8.2 Sunucusu (SQLite & MySQL destekli)
FROM php:8.2-cli-alpine
WORKDIR /app

# SQLite, MySQL ve PostgreSQL (Supabase / Render Postgres) PDO sürücülerini etkinleştir
RUN apk add --no-cache sqlite-dev postgresql-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql pdo_pgsql

# PHP dosya yükleme limitleri
RUN { \
    echo "upload_max_filesize=10M"; \
    echo "post_max_size=32M"; \
    echo "memory_limit=256M"; \
    } > /usr/local/etc/php/conf.d/emlakport.ini

# Backend dosyalarını ve derlenmiş Frontend'i kopyala
COPY backend/ ./backend/
COPY --from=frontend-builder /app/frontend/dist ./frontend/dist

# Depolama klasörlerini oluştur
RUN mkdir -p /app/backend/database /app/backend/storage/app/public/ilanlar /app/backend/storage/app/public/emlakci

ENV PORT=10000
EXPOSE 10000

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-10000} -t /app/backend/public /app/backend/public/router.php"]
