#!/bin/bash

service cron start

#tail -F /app/runtime/logs/app.log &

if [ -e /var/run/supervisor.sock ]; then
    rm /var/run/supervisor.sock
fi     

exec supervisord -c /etc/supervisor/supervisord.conf