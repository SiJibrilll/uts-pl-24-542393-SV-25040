# =========================================================================
# STAGE 1: BUILD STAGE (Node.js Pinned Alpine Build Environment)
# =========================================================================
FROM node:22.21.1-alpine3.23 AS build-stage

WORKDIR /app

# Salin package manifest dan install dependencies secara deterministik
COPY package.json package-lock.json ./
RUN npm ci

# Salin seluruh source code frontend
COPY . .

# Gunakan relative path /api agar trafik API melewati Nginx reverse proxy internal
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL

# Build aplikasi Vue 3 untuk produksi
RUN npm run build

# =========================================================================
# STAGE 2: PRODUCTION STAGE (Pinned Slim Alpine Nginx Non-Root)
# =========================================================================
FROM nginx:1.29.8-alpine3.23-slim AS production-stage

# Terapkan security patch OS Alpine terbaru dan konfigurasi Nginx non-root (port 8080)
RUN apk upgrade --no-cache && \
    sed -i 's|/run/nginx.pid|/tmp/nginx.pid|g' /etc/nginx/nginx.conf && \
    sed -i '/^user /d' /etc/nginx/nginx.conf && \
    chown -R nginx:nginx /var/cache/nginx /var/log/nginx /etc/nginx/conf.d /usr/share/nginx/html

# Salin hasil build dari stage 1 dengan kepemilikan langsung ke user nginx
COPY --from=build-stage --chown=nginx:nginx /app/dist /usr/share/nginx/html

# Salin konfigurasi kustom Nginx dengan kepemilikan ke user nginx
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

# Jalankan proses Nginx sebagai user non-root
USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
