#!/bin/sh
set -e

if [ "$1" = 'frankenphp' ] || [ "$1" = 'php' ] || [ "$1" = 'bin/console' ]; then

	if [ -z "$(ls -A 'vendor/' 2>/dev/null)" ]; then
		composer install --prefer-dist --no-progress --no-interaction
	fi

	# Display information about the current project
	# Or about an error in project initialization
	php bin/console -V

	if [ "$1" = 'frankenphp' ] && { [ -n "$DATABASE_URL" ] || grep -q ^DATABASE_URL= .env .env.local 2>/dev/null; }; then
		echo 'Waiting for database to be ready...'
		ATTEMPTS_LEFT_TO_REACH_DATABASE=60
		until [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ] || DATABASE_ERROR=$(php bin/console dbal:run-sql -q "SELECT 1" 2>&1); do
			if [ $? -eq 255 ]; then
				# If the Doctrine command exits with 255, an unrecoverable error occurred
				ATTEMPTS_LEFT_TO_REACH_DATABASE=0
				break
			fi
			sleep 1
			ATTEMPTS_LEFT_TO_REACH_DATABASE=$((ATTEMPTS_LEFT_TO_REACH_DATABASE - 1))
			echo "Still waiting for database to be ready... Or maybe the database is not reachable. $ATTEMPTS_LEFT_TO_REACH_DATABASE attempts left."
		done

		if [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ]; then
			echo 'The database is not up or not reachable:'
			echo "$DATABASE_ERROR"
			exit 1
		else
			echo 'The database is now ready and reachable'
		fi

		if find ./migrations -iname '*.php' -print -quit | grep --quiet .; then
			php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
		fi

		if php bin/console list --raw 2>/dev/null | grep -q '^doctrine:fixtures:load'; then
			USER_COUNT=$(php bin/console dbal:run-sql "SELECT COUNT(*) AS cnt FROM user" --no-interaction 2>/dev/null | grep -oE '[0-9]+' | tail -n 1 || echo "")
			COMPONENT_COUNT=$(php bin/console dbal:run-sql "SELECT COUNT(*) AS cnt FROM component" --no-interaction 2>/dev/null | grep -oE '[0-9]+' | tail -n 1 || echo "")
			if [ "$USER_COUNT" = "0" ] && [ "$COMPONENT_COUNT" = "0" ]; then
				echo 'Database is empty, loading fixtures...'
				php bin/console doctrine:fixtures:load --no-interaction --append
			fi
		fi
	fi

	echo 'PHP app ready!'
fi

exec docker-php-entrypoint "$@"
