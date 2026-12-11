FROM mysql:8.4
# テスト用 DB を作る初期化 SQL（bind mount を使わずイメージに含める）
COPY init.sql /docker-entrypoint-initdb.d/init.sql
