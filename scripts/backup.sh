#!/bin/bash
# Sauvegarde : base (sur le serveur DB) et documents (sur le serveur applicatif).
# Usage : ./scripts/backup.sh db   |   ./scripts/backup.sh files
set -e
D=$(date +%F_%H%M); mkdir -p backups
case "$1" in
  db)    docker compose -f docker-compose.db.yml exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' | gzip > backups/db_$D.sql.gz ;;
  files) docker compose -f docker-compose.app.yml exec -T app tar czf - -C /var/www/html/storage/app private > backups/documents_$D.tar.gz ;;
  *) echo "Usage: $0 db|files"; exit 1 ;;
esac
echo "Sauvegarde créée dans backups/"
