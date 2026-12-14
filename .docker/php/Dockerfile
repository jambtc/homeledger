FROM php:8.3.36-fpm-bookworm@sha256:a1a4f6f48c2e27f4974ea21459ca6c483bd3d4fbe18579ae61571a78bbe59fff

RUN apt-get update && apt-get install -y \
    git unzip curl ca-certificates \
    libicu-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    libzip-dev libgmp-dev libmagickwand-dev \
    libc-client2007e-dev libkrb5-dev \
    cron \
    default-mysql-client \
    poppler-utils \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-configure imap --with-kerberos --with-imap-ssl \
    && docker-php-ext-install -j$(nproc) intl pdo_mysql gd zip bcmath gmp sockets opcache imap \
    && pecl install imagick-3.8.1 \
    && docker-php-ext-enable imagick \
    && rm -rf /var/lib/apt/lists/*

RUN apt-get update && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install -j$(nproc) mbstring \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.10.3@sha256:2cf275428757e5435a667bfc0d038b14520ca02be2b1b70d44a05c8c19e2de48 /usr/bin/composer /usr/bin/composer

RUN { \
    echo 'file_uploads=On'; \
    echo 'memory_limit=1024M'; \
    echo 'upload_max_filesize=256M'; \
    echo 'post_max_size=256M'; \
    echo 'max_execution_time=60'; \
    echo 'log_errors=On'; \
    echo 'error_reporting=E_ALL'; \
    echo 'display_errors=Off'; \
    echo 'error_log=/var/log/php_errors.log'; \
    } > /usr/local/etc/php/conf.d/99-homeledger.ini

WORKDIR /var/www
