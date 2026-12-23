FROM php:8.4-cli-bookworm
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN install-php-extensions bcmath gd intl opcache pcntl pdo_mysql zip \
    && apt-get update && apt-get install -y --no-install-recommends curl git procps unzip default-mysql-client openssh-client \
    && rm -rf /var/lib/apt/lists/*
RUN useradd -m -s /bin/bash vscode
USER vscode
