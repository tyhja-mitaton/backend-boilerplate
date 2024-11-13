FROM --platform=linux/amd64 yiisoftware/yii2-php:8.2-fpm-nginx

# Install system dependencies and PHP extensions
RUN apt-get update && \
    apt-get -y install \
        cron \
        supervisor \
        nano \
        htop \
        rsyslog \
        libzip-dev \
        zlib1g-dev \
        libpng-dev && \
    apt-get clean && \
    rm -rf /var/lib/apt/lists/* && \
    # docker-php-ext-install gd mysqli pdo pdo_mysql zip && \
    # docker-php-ext-enable gd mysqli pdo pdo_mysql zip
    docker-php-ext-configure gd --enable-gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-configure zip; \
    docker-php-ext-install -j "$(nproc)" \
      gd \
      mysqli \
      pdo \
      pdo_mysql \
      zip \
      ftp


WORKDIR /app
COPY . /app
COPY ./docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY ./docker/nginx/.htpasswd /usr/share/nginx/.htpasswd
COPY ./docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY ./docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

RUN composer install
RUN chmod -R 777 /app/runtime && \
    chmod -R 777 /app/html/ && \
    chmod -R 777 /app/data && \
    chmod -R 777 /app/yii

COPY ./crontab /etc/cron.d/crontab
RUN chown root:root /etc/cron.d/crontab
RUN chmod 644 /etc/cron.d/crontab
RUN /usr/bin/crontab /etc/cron.d/crontab

COPY ./supervisor.conf /etc/supervisor/conf.d/project.conf
RUN chown root:root /etc/supervisor/conf.d/project.conf
RUN chmod 644 /etc/supervisor/conf.d/project.conf

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]