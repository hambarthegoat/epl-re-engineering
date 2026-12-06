#!/bin/bash
# Runs the host test suite inside the dev container. The compose file exports
# runtime variables (APP_ENV, DB_DATABASE, ...) that would otherwise override
# the testing values declared in phpunit.xml, so they are cleared first.
cd /var/www/html
exec env -u APP_ENV -u APP_DEBUG -u DB_CONNECTION -u DB_DATABASE \
    -u SESSION_DRIVER -u CACHE_STORE -u QUEUE_CONNECTION \
    -u BROADCAST_CONNECTION -u MAIL_MAILER \
    vendor/bin/pest "$@"
