# Gunakan image resmi FrankenPHP (PHP 8.3)
FROM dunglas/frankenphp:1-php8.3

# Install ekstensi PHP yang dibutuhkan Laravel, Filament, dan Export Excel/PDF
RUN install-php-extensions \
    pdo_mysql \
    pdo_pgsql \
    gd \
    intl \
    zip \
    bcmath \
    opcache \
    pcntl

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set direktori kerja di dalam container
WORKDIR /app

# Salin seluruh kode aplikasi
COPY . /app

# Install dependensi PHP khusus produksi (tanpa dev)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Atur izin kepemilikan folder storage & cache untuk FrankenPHP
RUN chown -R www-data:www-data /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# Variabel lingkungan default FrankenPHP (Mode Classic untuk kompatibilitas penuh Filament)
ENV SERVER_NAME=:80
ENV FRANKENPHP_CONFIG=""

EXPOSE 80
