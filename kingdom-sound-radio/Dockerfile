# Production image for The Kingdom Sound Radio (Next.js, Node 22).
FROM node:22-slim AS build
WORKDIR /app
ENV NEXT_TELEMETRY_DISABLED=1
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY . .
# robots.txt and the manifest are generated at build time, so they need these.
# Render passes service env vars as build args when they are declared here.
ARG APP_URL=https://thekingdomsoundradio.com
ARG ALLOW_INDEXING=false
# No database is reachable during the build; the real DATABASE_URL is a runtime secret.
RUN APP_URL="$APP_URL" ALLOW_INDEXING="$ALLOW_INDEXING" DATABASE_URL=postgres://build:build@127.0.0.1:1/build \
    npm run build && npm prune --omit=dev --ignore-scripts

FROM node:22-slim
WORKDIR /app
ENV NODE_ENV=production NEXT_TELEMETRY_DISABLED=1 PORT=3000 HOSTNAME=0.0.0.0
COPY --from=build --chown=node:node /app/package.json /app/next.config.mjs ./
COPY --from=build --chown=node:node /app/node_modules ./node_modules
COPY --from=build --chown=node:node /app/.next ./.next
COPY --from=build --chown=node:node /app/public ./public
COPY --from=build --chown=node:node /app/db ./db
COPY --from=build --chown=node:node /app/scripts ./scripts
# Media disk is mounted at /app/data; the entrypoint fixes ownership then drops to the node user.
RUN apt-get update && apt-get install -y --no-install-recommends gosu && rm -rf /var/lib/apt/lists/*
EXPOSE 3000
CMD ["sh", "-c", "mkdir -p \"${MEDIA_DIR:-/app/data/media}\" && chown -R node:node \"$(dirname \"${MEDIA_DIR:-/app/data/media}\")\" && exec gosu node node_modules/.bin/next start -p \"$PORT\" -H \"$HOSTNAME\""]
