#!/usr/bin/env bash
# tests/run.sh <container>: puts the extension into a local Paymenter in a container and runs the tests there. Never on a shop with customers.
set -e; cd "$(dirname "$0")/.."; export MSYS_NO_PATHCONV=1; c=${1:?container}
docker cp BloxentZrzur "$c:/app/extensions/Others/" >/dev/null; docker cp tests/assert.php "$c:/tmp/bx-assert.php" >/dev/null; docker cp tests/run.php "$c:/tmp/zrzur-tests.php" >/dev/null; docker exec -u nginx -e QUEUE_CONNECTION=null "$c" php /tmp/zrzur-tests.php
