#!/bin/sh
set -e

if [ -n "${MYSQLHOST:-}" ] && [ -n "${MYSQLDATABASE:-}" ] && [ -n "${MYSQLUSER:-}" ] && [ -n "${MYSQLPASSWORD:-}" ]; then
  TABLE_COUNT=$(mysql -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "$MYSQLUSER" -p"$MYSQLPASSWORD" \
    -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$MYSQLDATABASE';" 2>/dev/null || true)

  if [ "${TABLE_COUNT:-0}" = "0" ]; then
    mysql -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "$MYSQLUSER" -p"$MYSQLPASSWORD" "$MYSQLDATABASE" \
      < /var/www/html/database/schema.sql
  fi
fi

exec "$@"
