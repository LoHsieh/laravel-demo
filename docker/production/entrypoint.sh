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

# demo 模式：每次啟動都重建資料庫並載入種子資料（ADR 0003）。這是刻意的行為，不是 bug。
# 其他環境只更新資料庫結構，不動到資料。demo:reset 本身也會檢查 demo 模式，不會在其他環境清掉資料。
if [ "$DEMO_MODE" = "true" ]; then
    php artisan demo:reset
else
    php artisan migrate --force
fi

exec supervisord -c /etc/supervisord.conf
