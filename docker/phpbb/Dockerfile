# phpBB extensions test environment - phpBB test image
#
# PHP 8.1 + Apache.
# The official phpBB archive is downloaded from download.phpbb.com and
# verified with SHA-256. For an offline build, put phpBB-<version>.zip
# (and its .sha256) in docker/phpbb/archives/.

ARG PHP_VERSION=8.1

FROM php:${PHP_VERSION}-apache

ARG PHPBB_VERSION=3.3.20

LABEL org.opencontainers.image.title="phpbb-test" \
	org.opencontainers.image.description="phpBB ${PHPBB_VERSION} to test the bryxfr phpBB extensions"

# PHP extensions required or recommended by phpBB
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

# Apache like a shared host: mod_rewrite enabled and .htaccess files read
# (phpBB protections, URL rewriting of the extensions)
RUN set -eux; \
	a2enmod rewrite; \
	sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Download and verification of phpBB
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
		echo "Warning: no SHA-256 checksum provided for ${archive}"; \
	fi; \
	unzip -q "${archive}" -d /tmp/archives; \
	mkdir -p /usr/src; \
	mv /tmp/archives/phpBB3 /usr/src/phpbb; \
	rm -rf /tmp/archives; \
	echo "${PHPBB_VERSION}" > /usr/src/phpbb/.phpbb-test-version

# Configuration of the "development" environment, missing from the official archive
COPY conf/development/ /usr/src/phpbb/config/development/

COPY conf/php.ini /usr/local/etc/php/conf.d/zz-phpbb-test.ini
COPY conf/forwarded.php /usr/local/etc/php/phpbb-test-forwarded.php
COPY docker-entrypoint.sh /usr/local/bin/phpbb-test-entrypoint

RUN chmod +x /usr/local/bin/phpbb-test-entrypoint

ENTRYPOINT ["phpbb-test-entrypoint"]
CMD ["apache2-foreground"]
