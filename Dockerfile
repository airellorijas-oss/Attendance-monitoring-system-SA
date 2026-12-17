FROM php:8.2-cli

# PDO MySQL driver for the database connection
RUN docker-php-ext-install pdo_mysql

WORKDIR /app
COPY . /app

EXPOSE 8080

# Railway gives the PORT variable. Use 8080 when PORT is not set.
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8080} -t /app"]
