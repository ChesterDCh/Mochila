# Build stage
FROM node:20-alpine AS builder

WORKDIR /app

COPY frontend/package*.json ./

# Node intenta IPv6 e IPv4 a la vez ("happy eyeballs", 250 ms). Detrás de
# una VPN sin IPv6 (WireGuard) las primeras descargas de npm se quedan
# colgadas hasta ETIMEDOUT y npm aborta con "Exit handler never called!".
# Se fuerza IPv4 solo para los pasos de npm.
ARG NPM_NODE_OPTIONS="--dns-result-order=ipv4first --no-network-family-autoselection"
RUN NODE_OPTIONS="$NPM_NODE_OPTIONS" npm ci

COPY frontend/ .

RUN npm run build

# Production stage
FROM nginx:alpine

COPY --from=builder /app/dist /usr/share/nginx/html

COPY docker/nginx/frontend.conf /etc/nginx/conf.d/default.conf

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]
