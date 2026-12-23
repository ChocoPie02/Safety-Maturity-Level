#!/bin/bash
# Menyalakan aplikasi tiap kali Codespaces dibuka.
cd "$(dirname "$0")/.."
export PHP_CLI_SERVER_WORKERS=4
nohup setsid php artisan serve --host=0.0.0.0 --port=8000 --no-reload > /tmp/aplikasi.log 2>&1 < /dev/null &
