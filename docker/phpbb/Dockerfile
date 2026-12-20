# Code Ami - image phpBB de test
#
# PHP 8.1 + Apache.
# L'archive officielle de phpBB est téléchargée depuis download.phpbb.com
# et vérifiée par SHA-256. Pour une construction hors ligne, déposer
# phpBB-<version>.zip (et son .sha256) dans docker/phpbb/archives/.

ARG PHP_VERSION=8.1

FROM php:${PHP_VERSION}-apache

ARG PHPBB_VERSION=3.3.20

LABEL org.opencontainers.image.title="codeami-phpbb" \
	org.opencontainers.image.description="phpBB ${PHPBB_VERSION} pour les tests Code Ami"

# Extensions PHP requises ou recommandées par phpBB
RUN set -eux; \
	apt-get update; \
	apt-get install -y --no-install-recommends \
		curl \
		unzip \
		libfreetype6-dev \
		libicu-dev \
		libjpeg62-turbo-dev \
		libpng-dev \
		libwebp-dev \
		libzip-dev \
	; \
	docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
	docker-php-ext-install -j"$(nproc)" gd intl mysqli opcache zip; \
	rm -rf /var/lib/apt/lists/*

# Apache comme chez un hébergeur : mod_rewrite actif et fichiers .htaccess lus
# (protections de phpBB, réécriture d'adresses des extensions)
RUN set -eux; \
	a2enmod rewrite; \
	sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Récupération et vérification de phpBB
COPY archives/ /tmp/archives/

RUN set -eux; \
	archive="phpBB-${PHPBB_VERSION}.zip"; \
	branch="$(echo "${PHPBB_VERSION}" | cut -d. -f1,2)"; \
	cd /tmp/archives; \
	if [ ! -f "${archive}" ]; then \
		curl -fsSLO "https://download.phpbb.com/pub/release/${branch}/${PHPBB_VERSION}/${archive}"; \
		curl -fsSLO "https://download.phpbb.com/pub/release/${branch}/${PHPBB_VERSION}/${archive}.sha256"; \
	fi; \
	if [ -f "${archive}.sha256" ]; then \
		sha256sum -c "${archive}.sha256"; \
	else \
		echo "Attention : aucune somme SHA-256 fournie pour ${archive}"; \
	fi; \
	unzip -q "${archive}" -d /tmp/archives; \
	mkdir -p /usr/src; \
	mv /tmp/archives/phpBB3 /usr/src/phpbb; \
	rm -rf /tmp/archives; \
	echo "${PHPBB_VERSION}" > /usr/src/phpbb/.codeami-phpbb-version

# Configuration de l'environnement « development », absente de l'archive officielle
COPY conf/development/ /usr/src/phpbb/config/development/

COPY conf/php.ini /usr/local/etc/php/conf.d/zz-codeami.ini
COPY conf/forwarded.php /usr/local/etc/php/codeami-forwarded.php
COPY docker-entrypoint.sh /usr/local/bin/codeami-entrypoint

RUN chmod +x /usr/local/bin/codeami-entrypoint

ENTRYPOINT ["codeami-entrypoint"]
CMD ["apache2-foreground"]
