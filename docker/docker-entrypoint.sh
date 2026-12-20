#!/bin/sh
#
# phpBB extensions test environment - phpBB container initialisation
#
# On first start: copy phpBB to /var/www/html, wait for MariaDB, install
# phpBB automatically with its command line installer, then remove the
# install/ folder.
#
# On every start: work out the public URL of the board (PHPBB_PUBLIC_URL,
# else the GitHub Codespaces forwarded URL, else http://localhost:<port>/)
# and write it into the server settings of the board.
#

set -eu

WEB_ROOT=/var/www/html
SRC_ROOT=/usr/src/phpbb
EXT_MOUNT="${WEB_ROOT}/ext/bryxfr"
INSTALL_CONFIG=/tmp/phpbb-test-install.yml

log()
{
	echo "[phpbb-test] $*"
}

is_installed()
{
	[ -f "${WEB_ROOT}/config.php" ] && grep -q "PHPBB_INSTALLED" "${WEB_ROOT}/config.php"
}

copy_sources()
{
	log "Copying phpBB $(cat "${SRC_ROOT}/.phpbb-test-version") to ${WEB_ROOT}"
	# Do not overwrite existing files (mounted extensions, etc.)
	cp -a -n "${SRC_ROOT}/." "${WEB_ROOT}/"
}

resolve_public_url()
{
	# Explicit URL first, then GitHub Codespaces, then the local computer
	if [ -n "${PHPBB_PUBLIC_URL:-}" ]
	then
		public_url="${PHPBB_PUBLIC_URL}"
	elif [ -n "${CODESPACE_NAME:-}" ] && [ -n "${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-}" ]
	then
		public_url="https://${CODESPACE_NAME}-${PHPBB_SERVER_PORT}.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}/"
	else
		public_url="http://localhost:${PHPBB_SERVER_PORT}/"
	fi

	case "${public_url}" in
		http://*)
			PUBLIC_PROTOCOL='http://'
			PUBLIC_COOKIE_SECURE=0
			default_port=80
		;;

		https://*)
			PUBLIC_PROTOCOL='https://'
			PUBLIC_COOKIE_SECURE=1
			default_port=443
		;;

		*)
			log "Invalid public URL '${public_url}': it must start with http:// or https://"
			exit 1
		;;
	esac

	# Split "host[:port][/path]"
	url_rest="${public_url#*://}"
	host_port="${url_rest%%/*}"

	case "${url_rest}" in
		*/*)
			url_path="/${url_rest#*/}"
		;;

		*)
			url_path='/'
		;;
	esac

	PUBLIC_HOST="$(echo "${host_port%%:*}" | tr '[:upper:]' '[:lower:]')"

	case "${host_port}" in
		*:*)
			PUBLIC_PORT="${host_port##*:}"
		;;

		*)
			PUBLIC_PORT="${default_port}"
		;;
	esac

	# phpBB stores the script path without trailing slash, except for the root
	PUBLIC_PATH="${url_path%/}"
	PUBLIC_PATH="${PUBLIC_PATH:-/}"

	# Only plain host names, ports and paths: the values end up in the
	# installer YAML file and in shell commands
	if ! echo "${PUBLIC_HOST}" | grep -Eq '^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$' \
		|| ! echo "${PUBLIC_PORT}" | grep -Eq '^[0-9]{1,5}$' \
		|| ! echo "${PUBLIC_PATH}" | grep -Eq '^/[A-Za-z0-9._~/-]*$'
	then
		log "Invalid public URL '${public_url}'"
		exit 1
	fi

	PUBLIC_URL="${PUBLIC_PROTOCOL}${PUBLIC_HOST}"
	if [ "${PUBLIC_PORT}" != "${default_port}" ]
	then
		PUBLIC_URL="${PUBLIC_URL}:${PUBLIC_PORT}"
	fi
	PUBLIC_URL="${PUBLIC_URL}${PUBLIC_PATH%/}/"
}

wait_for_database()
{
	log "Waiting for MariaDB on ${PHPBB_DB_HOST}:${PHPBB_DB_PORT}"
	tries=0
	until php -r 'mysqli_report(MYSQLI_REPORT_OFF); exit(@mysqli_connect(getenv("PHPBB_DB_HOST"), getenv("PHPBB_DB_USER"), getenv("PHPBB_DB_PASSWORD"), getenv("PHPBB_DB_NAME"), (int) getenv("PHPBB_DB_PORT")) ? 0 : 1);'
	do
		tries=$((tries + 1))
		if [ "${tries}" -ge 60 ]
		then
			log "MariaDB unreachable, giving up"
			exit 1
		fi
		sleep 2
	done
}

write_install_config()
{
	# The installer expects a boolean, the board stores 0 or 1
	cookie_secure=false
	if [ "${PUBLIC_COOKIE_SECURE}" -eq 1 ]
	then
		cookie_secure=true
	fi

	cat > "${INSTALL_CONFIG}" <<YAML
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
        cookie_secure: ${cookie_secure}
        server_protocol: '${PUBLIC_PROTOCOL}'
        force_server_vars: false
        server_name: '${PUBLIC_HOST}'
        server_port: ${PUBLIC_PORT}
        script_path: '${PUBLIC_PATH}'

    extensions: ['phpbb/viglink']
YAML
}

install_phpbb()
{
	log "Installing phpBB"
	write_install_config

	# Give the board to www-data, except the extensions mounted from the
	# repository: their files must keep the owner of the host user.
	find "${WEB_ROOT}" -path "${EXT_MOUNT}" -prune -o -exec chown www-data:www-data {} +

	su -s /bin/sh www-data -c "php ${WEB_ROOT}/install/phpbbcli.php install ${INSTALL_CONFIG}"
	rm -f "${INSTALL_CONFIG}"
	rm -rf "${WEB_ROOT}/install"
	log "phpBB installed (administrator: ${PHPBB_ADMIN_NAME})"
}

set_board_config()
{
	su -s /bin/sh www-data -c "php ${WEB_ROOT}/bin/phpbbcli.php config:set '$1' '$2'" > /dev/null
}

sync_server_settings()
{
	# phpBB builds its absolute URLs (redirections, e-mails, feeds) from the
	# server name stored in the board, never from the request: keep it in
	# line with the address in use, even for a board installed elsewhere.
	set_board_config server_protocol "${PUBLIC_PROTOCOL}"
	set_board_config server_name "${PUBLIC_HOST}"
	set_board_config server_port "${PUBLIC_PORT}"
	set_board_config script_path "${PUBLIC_PATH}"
	set_board_config cookie_domain "${PUBLIC_HOST}"
	set_board_config cookie_secure "${PUBLIC_COOKIE_SECURE}"
	log "Board URL: ${PUBLIC_URL}"
}

set_environment()
{
	# The official archive only ships the "production" configuration
	if [ ! -d "${WEB_ROOT}/config/${PHPBB_ENVIRONMENT}" ] && [ -d "${SRC_ROOT}/config/${PHPBB_ENVIRONMENT}" ]
	then
		cp -a "${SRC_ROOT}/config/${PHPBB_ENVIRONMENT}" "${WEB_ROOT}/config/"
	fi

	if [ ! -d "${WEB_ROOT}/config/${PHPBB_ENVIRONMENT}" ]
	then
		log "Configuration config/${PHPBB_ENVIRONMENT} not found, falling back to production"
		PHPBB_ENVIRONMENT=production
	fi

	sed -i "s/@define('PHPBB_ENVIRONMENT', '[a-z]*');/@define('PHPBB_ENVIRONMENT', '${PHPBB_ENVIRONMENT}');/" "${WEB_ROOT}/config.php"
	log "phpBB environment: ${PHPBB_ENVIRONMENT}"
}

if [ "${1:-}" = "apache2-foreground" ]
then
	resolve_public_url
	wait_for_database

	if ! is_installed
	then
		copy_sources
		install_phpbb
	fi

	set_environment
	sync_server_settings
	chown -R www-data:www-data "${WEB_ROOT}/cache" "${WEB_ROOT}/store" "${WEB_ROOT}/files" "${WEB_ROOT}/images/avatars/upload"
fi

exec docker-php-entrypoint "$@"
