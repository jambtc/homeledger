#!/usr/bin/env bash
# Run HomeLedger unit tests in one shot.
#
# Default behavior:
# - If the configured Docker container is running, execute tests there.
# - Otherwise, run tests locally from the repository root.
#
# Optional env overrides:
#   RUN_IN_DOCKER=1  force Docker execution
#   RUN_IN_DOCKER=0  force local execution
#   DOCKER_BIN=docker
#   WEB_CONTAINER=homeledger-web-ui
#   CONTAINER_WORKDIR=/var/www
#   LOCAL_TEST_CMD="php composer.phar test:unit"
#   DOCKER_TEST_CMD="php composer.phar test:unit"

set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"

cd "$PROJECT_DIR"

DOCKER_BIN="${DOCKER_BIN:-docker}"
WEB_CONTAINER="${WEB_CONTAINER:-homeledger-web-ui}"
CONTAINER_WORKDIR="${CONTAINER_WORKDIR:-/var/www}"
LOCAL_TEST_CMD="${LOCAL_TEST_CMD:-php composer.phar test:unit}"
DOCKER_TEST_CMD="${DOCKER_TEST_CMD:-php composer.phar test:unit}"
RUN_IN_DOCKER="${RUN_IN_DOCKER:-auto}"

run_local() {
    echo "==> Running HomeLedger unit tests locally"
    echo "    $LOCAL_TEST_CMD"
    bash -lc "$LOCAL_TEST_CMD"
}

run_docker() {
    echo "==> Running HomeLedger unit tests in Docker"
    echo "    $DOCKER_BIN exec -w $CONTAINER_WORKDIR $WEB_CONTAINER $DOCKER_TEST_CMD"
    "$DOCKER_BIN" exec -w "$CONTAINER_WORKDIR" "$WEB_CONTAINER" bash -lc "$DOCKER_TEST_CMD"
}

docker_available() {
    command -v "$DOCKER_BIN" >/dev/null 2>&1 &&
    "$DOCKER_BIN" ps --format '{{.Names}}' 2>/dev/null | grep -qx "$WEB_CONTAINER"
}

status=0

case "$RUN_IN_DOCKER" in
    1)
        if docker_available; then
            run_docker || status=$?
        else
            echo "ERROR: Docker requested but container '$WEB_CONTAINER' is not running."
            status=1
        fi
        ;;
    0)
        run_local || status=$?
        ;;
    auto)
        if docker_available; then
            run_docker || status=$?
        else
            run_local || status=$?
        fi
        ;;
    *)
        echo "ERROR: RUN_IN_DOCKER must be one of: auto, 0, 1"
        status=2
        ;;
esac

echo ""
echo "==> Summary"
if [[ $status -eq 0 ]]; then
    echo "    Unit tests: OK"
else
    echo "    Unit tests: FAIL (exit $status)"
fi

exit "$status"
