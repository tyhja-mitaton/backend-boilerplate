#!/bin/bash

mkdir -p /app/runtime/logs
chmod -R 777 /app/runtime/logs

service cron start

#tail -F /app/runtime/logs/app.log &

if [ -e /var/run/supervisor.sock ]; then
    rm /var/run/supervisor.sock
fi

exec supervisord -c /etc/supervisor/supervisord.conf

service supervisor start