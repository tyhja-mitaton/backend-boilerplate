#!/bin/bash

composer install
php yii migrate --interactive=0

chmod -R 777 /app/runtime && \
chmod -R 777 /app/html/ && \
chmod -R 777 /app/data && \
chmod -R 777 /app/yii

service cron start

#tail -F /app/runtime/logs/app.log &

if [ -e /var/run/supervisor.sock ]; then
    rm /var/run/supervisor.sock
fi     

exec supervisord -c /etc/supervisor/supervisord.conf