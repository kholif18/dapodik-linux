FROM php:7.2-apache

# Fix EOL Debian Buster repositories (move to archive.debian.org)
RUN echo "deb http://archive.debian.org/debian/ buster main" > /etc/apt/sources.list && \
    echo "deb http://archive.debian.org/debian-security buster/updates main" >> /etc/apt/sources.list && \
    echo 'Acquire::Check-Valid-Until "false";' > /etc/apt/apt.conf.d/99no-check-valid-until

# Install required system packages and PHP extensions for Dapodik
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libxml2-dev \
    unzip \
    postgresql-client \
    socat \
    && docker-php-ext-configure gd --with-freetype-dir=/usr/include/ --with-jpeg-dir=/usr/include/ \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pgsql \
        gd \
        zip \
        bcmath \
        xml \
        mbstring \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Download and install ionCube Loader 7.2 for Linux x86_64
RUN curl -sL http://downloads.ioncube.com/loader_downloads/ioncube_loaders_lin_x86-64.tar.gz -o /tmp/ioncube.tar.gz \
    && tar -xzf /tmp/ioncube.tar.gz -C /tmp \
    && EXT_DIR=$(php -r "echo ini_get('extension_dir');") \
    && cp /tmp/ioncube/ioncube_loader_lin_7.2.so ${EXT_DIR}/ \
    && echo "zend_extension = ${EXT_DIR}/ioncube_loader_lin_7.2.so" > /usr/local/etc/php/conf.d/00-ioncube.ini \
    && rm -rf /tmp/ioncube*

# Enable Apache modules
RUN a2enmod rewrite headers proxy proxy_http

# Create Apache virtual host configuration for Dapodik.
#
# The sync application (synch_dikdas) computes its install.ini location from
# DOCUMENT_ROOT. It only works when it has its own DocumentRoot, so we serve it
# on an internal loopback port and expose it to the browser through the main
# port as /synch_dikdas (same origin, works behind Cloudflare HTTPS).
RUN echo '<VirtualHost *:80>\n\
    ServerAdmin webmaster@localhost\n\
    ServerName localhost\n\
    DocumentRoot /var/www/html/dataweb/apps/web\n\
    \n\
    ProxyPass /synch_dikdas http://127.0.0.1:8081/\n\
    ProxyPassReverse /synch_dikdas http://127.0.0.1:8081/\n\
    \n\
    <Directory /var/www/html/dataweb/apps/web>\n\
        Options -Indexes +FollowSymLinks +MultiViews\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    \n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>\n\
\n\
Listen 127.0.0.1:8081\n\
<VirtualHost 127.0.0.1:8081>\n\
    ServerAdmin webmaster@localhost\n\
    ServerName localhost\n\
    DocumentRoot /var/www/html/dataweb/synch_dikdas\n\
    \n\
    <Directory /var/www/html/dataweb/synch_dikdas>\n\
        Options -Indexes +FollowSymLinks +MultiViews\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    \n\
    ErrorLog ${APACHE_LOG_DIR}/sync-internal-error.log\n\
    CustomLog ${APACHE_LOG_DIR}/sync-internal-access.log combined\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf

COPY docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/docker-entrypoint.sh"]
