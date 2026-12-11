#!/bin/sh
set -e

# MySQL の起動を待つ
until php artisan db:show >/dev/null 2>&1; do
    echo "waiting for mysql..."
    sleep 2
done

# サーバー起動時だけ、デモデータで初期化する（起動のたびに同じ状態から試せるようにする）
if [ "$1" = "php" ] && [ "$2" = "artisan" ] && [ "$3" = "serve" ]; then
    php artisan migrate:fresh --seed --force
fi

exec "$@"
