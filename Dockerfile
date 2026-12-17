FROM composer:2 AS dependencies

WORKDIR /build
COPY composer.json composer.lock ./
# Keep the dependency layer tied to the reviewed Core revision. Nova may reuse
# remote Docker layers between deploys; changing this value forces a fresh
# Composer install when the root lockfile moves.
ARG DEPENDENCY_CACHE_BUSTER=core-v0.1.0
RUN echo "MathPHP dependency layer ${DEPENDENCY_CACHE_BUSTER}" \
    && composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader

FROM composer:2

WORKDIR /app
ARG BUILD_ID=units-refresh
RUN echo "MathPHP website build ${BUILD_ID}"
COPY --from=dependencies /build/vendor /app/vendor
COPY public /app/public
COPY pages.php /app/pages.php
COPY tools/sitemap.php /app/tools/sitemap.php
RUN php tools/sitemap.php > public/sitemap.xml
COPY docker-entrypoint.sh /app/docker-entrypoint.sh
RUN chmod 0755 /app/docker-entrypoint.sh

EXPOSE 8080
ENTRYPOINT ["/app/docker-entrypoint.sh"]
