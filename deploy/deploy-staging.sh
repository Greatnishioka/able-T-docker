#!/usr/bin/env sh

set -eu

deployment_directory="${DEPLOYMENT_DIRECTORY:-/opt/ablet}"
environment_file="${deployment_directory}/.env"
compose_file="${deployment_directory}/compose.production.yaml"

cd "${deployment_directory}"

if [ ! -f "${environment_file}" ]; then
    echo "Missing ${environment_file}. Copy .env.production.example and configure it first." >&2
    exit 1
fi

# shellcheck disable=SC1090
. "${environment_file}"

: "${IMAGE_REPOSITORY:?IMAGE_REPOSITORY must be set}"
: "${IMAGE_TAG:?IMAGE_TAG must be set}"
: "${GHCR_USERNAME:?GHCR_USERNAME must be set}"
: "${GHCR_READ_TOKEN:?GHCR_READ_TOKEN must be set}"
: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD must be set}"

printf '%s' "${GHCR_READ_TOKEN}" | docker login ghcr.io --username "${GHCR_USERNAME}" --password-stdin

export IMAGE_TAG

docker compose --env-file "${environment_file}" --file "${compose_file}" pull
docker compose --env-file "${environment_file}" --file "${compose_file}" up --detach mysql

attempt=0
until docker compose --env-file "${environment_file}" --file "${compose_file}" exec --no-TTY mysql \
    mysqladmin ping --host=localhost --user=root --password="${MYSQL_ROOT_PASSWORD}" --silent; do
    attempt=$((attempt + 1))
    if [ "${attempt}" -ge 30 ]; then
        echo "MySQL did not become ready in time." >&2
        exit 1
    fi

    sleep 2
done

docker compose --env-file "${environment_file}" --file "${compose_file}" run --rm api php artisan migrate --force
docker compose --env-file "${environment_file}" --file "${compose_file}" up --detach --remove-orphans
docker image prune --force
