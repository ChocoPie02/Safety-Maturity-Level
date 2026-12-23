#!/bin/bash
# Dijalankan sekali oleh MySQL: membuat database terpisah untuk uji otomatis.
mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "CREATE DATABASE hse_uji; GRANT ALL ON hse_uji.* TO 'hse'@'%';"
