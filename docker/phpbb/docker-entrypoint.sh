#!/bin/sh
#
# Code Ami - initialisation du conteneur phpBB
#
# Au premier démarrage : copie de phpBB dans /var/www/html, attente de
# MariaDB, installation automatique via l'installeur en ligne de commande
# de phpBB, puis suppression du dossier install/.
#

set -eu

WEB_ROOT=/var/www/html
SRC_ROOT=/usr/src/phpbb

log()
{
	echo "[codeami] $*"
}

is_installed()
{
	[ -f "${WEB_ROOT}/config.php" ] && grep -q "PHPBB_INSTALLED" "${WEB_ROOT}/config.php"
}

copy_sources()
{
	log "Copie de phpBB $(cat "${SRC_ROOT}/.codeami-phpbb-version") dans ${WEB_ROOT}"
	# Ne pas écraser les fichiers existants (extensions montées, etc.)
	cp -a -n "${SRC_ROOT}/." "${WEB_ROOT}/"
}

wait_for_database()
{
	log "Attente de MariaDB sur ${PHPBB_DB_HOST}:${PHPBB_DB_PORT}"
	tries=0
	until php -r 'mysqli_report(MYSQLI_REPORT_OFF); exit(@mysqli_connect(getenv("PHPBB_DB_HOST"), getenv("PHPBB_DB_USER"), getenv("PHPBB_DB_PASSWORD"), getenv("PHPBB_DB_NAME"), (int) getenv("PHPBB_DB_PORT")) ? 0 : 1);'
	do
		tries=$((tries + 1))
		if [ "${tries}" -ge 60 ]
		then
			log "MariaDB injoignable, abandon"
			exit 1
		fi
		sleep 2
	done
}

write_install_config()
{
	cat > /tmp/codeami-install.yml <<YAML
installer:
    admin:
        name: '${PHPBB_ADMIN_NAME}'
        password: '${PHPBB_ADMIN_PASSWORD}'
        email: '${PHPBB_ADMIN_EMAIL}'

    board:
        lang: en
        name: '${PHPBB_BOARD_NAME}'
        description: '${PHPBB_BOARD_DESCRIPTION}'

    database:
        dbms: mysqli
        dbhost: '${PHPBB_DB_HOST}'
        dbport: ${PHPBB_DB_PORT}
        dbuser: '${PHPBB_DB_USER}'
        dbpasswd: '${PHPBB_DB_PASSWORD}'
        dbname: '${PHPBB_DB_NAME}'
        table_prefix: '${PHPBB_TABLE_PREFIX}'

    email:
        enabled: true
        smtp_delivery: true
        smtp_host: '${PHPBB_SMTP_HOST}'
        smtp_port: ${PHPBB_SMTP_PORT}
        smtp_auth: ~
        smtp_user: ~
        smtp_pass: ~

    server:
        cookie_secure: false
        server_protocol: http://
        force_server_vars: false
        server_name: localhost
        server_port: ${PHPBB_SERVER_PORT}
        script_path: /

    extensions: ['phpbb/viglink']
YAML
}

install_phpbb()
{
	log "Installation de phpBB"
	write_install_config
	chown -R www-data:www-data "${WEB_ROOT}"
	su -s /bin/sh www-data -c "php ${WEB_ROOT}/install/phpbbcli.php install /tmp/codeami-install.yml"
	rm -f /tmp/codeami-install.yml
	rm -rf "${WEB_ROOT}/install"
	log "phpBB installé (administrateur : ${PHPBB_ADMIN_NAME})"
}

set_environment()
{
	# L'archive officielle ne livre que la configuration « production »
	if [ ! -d "${WEB_ROOT}/config/${PHPBB_ENVIRONMENT}" ] && [ -d "${SRC_ROOT}/config/${PHPBB_ENVIRONMENT}" ]
	then
		cp -a "${SRC_ROOT}/config/${PHPBB_ENVIRONMENT}" "${WEB_ROOT}/config/"
	fi

	if [ ! -d "${WEB_ROOT}/config/${PHPBB_ENVIRONMENT}" ]
	then
		log "Configuration config/${PHPBB_ENVIRONMENT} introuvable, retour à production"
		PHPBB_ENVIRONMENT=production
	fi

	sed -i "s/@define('PHPBB_ENVIRONMENT', '[a-z]*');/@define('PHPBB_ENVIRONMENT', '${PHPBB_ENVIRONMENT}');/" "${WEB_ROOT}/config.php"
	log "Environnement phpBB : ${PHPBB_ENVIRONMENT}"
}

if [ "${1:-}" = "apache2-foreground" ]
then
	if ! is_installed
	then
		copy_sources
		wait_for_database
		install_phpbb
	fi

	set_environment
	chown -R www-data:www-data "${WEB_ROOT}/cache" "${WEB_ROOT}/store" "${WEB_ROOT}/files" "${WEB_ROOT}/images/avatars/upload"
fi

exec docker-php-entrypoint "$@"
