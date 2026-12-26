# Image PHP du site, en trois étages :
# - prod   : ce qui sert le site en ligne (compose.prod.yaml), sans aucun outil ;
# - outils : la même, plus Composer et Git, lancée le temps d'une mise en ligne ;
# - dev    : la même, plus Chromium pour les tests navigateur (compose.yaml et CI en mode secours).
FROM php:8.5-fpm AS prod
# OPcache est intégré d'office depuis PHP 8.5
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev \
    && docker-php-ext-install intl pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
COPY php.ini /usr/local/etc/php/conf.d/app.ini
COPY fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
WORKDIR /var/www/html
# Le volume monté ici en production naît avec ces droits : www-data (33) écrit son cache et ses sessions, rien d'autre
RUN mkdir -p var && chown www-data:www-data var

FROM prod AS outils
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Lancé avec le numéro du compte du serveur, qui n'a pas de dossier personnel dans l'image
ENV COMPOSER_HOME=/tmp/composer

FROM outils AS dev
RUN apt-get update \
    && apt-get install -y --no-install-recommends chromium chromium-driver \
    && rm -rf /var/lib/apt/lists/*
# Demandée par le pilote de Chrome
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev \
    && docker-php-ext-install zip \
    && rm -rf /var/lib/apt/lists/*
ENV PANTHER_NO_SANDBOX=1 \
    PANTHER_CHROME_DRIVER_BINARY=/usr/bin/chromedriver \
    PANTHER_CHROME_ARGUMENTS="--disable-dev-shm-usage"
# www-data prend le numéro de l'utilisateur du PC : les fichiers créés restent les siens
ARG UID=1000
ARG GID=1000
RUN groupmod -o -g ${GID} www-data \
    && usermod -o -u ${UID} -g ${GID} www-data \
    && chown -R www-data:www-data /var/www
