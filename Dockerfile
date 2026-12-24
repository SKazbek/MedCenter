FROM php:8.3-cli
COPY site /app/site
CMD php -S 0.0.0.0:${PORT:-10000} -t /app/site
