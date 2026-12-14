FROM php:8.3-cli-bookworm

RUN apt-get update && apt-get install -y libaio1 unzip && rm -rf /var/lib/apt/lists/*

# Oracle Instant Client (needed by the PHP Oracle driver)
ADD https://download.oracle.com/otn_software/linux/instantclient/instantclient-basiclite-linuxx64.zip /tmp/
ADD https://download.oracle.com/otn_software/linux/instantclient/instantclient-sdk-linuxx64.zip /tmp/
RUN unzip -qo '/tmp/instantclient-basiclite-linuxx64.zip' -d /opt/oracle \
    && unzip -qo '/tmp/instantclient-sdk-linuxx64.zip' -d /opt/oracle \
    && mv /opt/oracle/instantclient_* /opt/oracle/instantclient
ENV LD_LIBRARY_PATH=/opt/oracle/instantclient

RUN docker-php-ext-configure pdo_oci --with-pdo-oci=instantclient,/opt/oracle/instantclient \
    && docker-php-ext-install pdo_oci

# Composer, so packages and tests are managed inside the container
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app
