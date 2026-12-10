#!/bin/sh
# 容器啟動：快取設定、更新資料庫結構，再交給 supervisor 執行所有程序。
set -e

cd /var/www/html

# nginx 不讀環境變數，啟動時把 Render 指定的埠寫進設定檔。
sed "s/__PORT__/${PORT:-10000}/" /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

# 設定快取必須在執行期做，才會帶入 Render 提供的環境變數。
php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force
# demo 模式：每次啟動都重建資料庫並載入種子資料（ADR 0003）。這是刻意的行為，不是 bug。
# 是否為 demo 模式只由 config/demo.php 判斷；未啟用時這個指令不動到任何資料。
php artisan demo:reset

exec supervisord -c /etc/supervisord.conf
