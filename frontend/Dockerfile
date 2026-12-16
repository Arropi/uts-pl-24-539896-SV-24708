# Stage 1: Build Vue SPA with pinned Node Alpine
FROM node:22.24.0-alpine3.25 AS builder

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# Stage 2: Minimal non-root Nginx Alpine Slim runtime (pinned patch & Alpine versions)
FROM nginx:1.30.9-alpine3.24-slim AS production

# Apply available Alpine security patches and configure Nginx for non-root execution
RUN apk upgrade --no-cache \
    && sed -i 's|pid[[:space:]]\+[^;]*;|pid /tmp/nginx.pid;|g' /etc/nginx/nginx.conf \
    && sed -i '/^[[:space:]]*user[[:space:]]/d' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx /var/log/nginx /etc/nginx/conf.d /usr/share/nginx/html

COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
