#!/bin/bash
# Backup diario do SocialHub: banco MariaDB, .env (APP_KEY) e arquivos enviados.
# Roda como root pelo cron. Retencao de 7 dias. Instalado em /opt/backups/.
set -euo pipefail
APP=/home/socialhub.teatende.online/laravel
DEST=/opt/backups/socialhub
DATE=$(date +%Y-%m-%d_%H-%M-%S)
umask 077
mkdir -p "$DEST"
chmod 700 "$DEST"

get() { grep -E "^$1=" "$APP/.env" | tail -1 | cut -d= -f2- | tr -d '\r' | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"; }
DB_NAME=$(get DB_DATABASE); DB_USER=$(get DB_USERNAME); DB_PASS=$(get DB_PASSWORD); DB_HOST=$(get DB_HOST)

echo "[$(date)] Backup SocialHub: iniciando..."
# Credenciais por arquivo de opcoes temporario: nao aparecem no ps.
mysqldump --defaults-extra-file=<(printf '[client]\nuser=%s\npassword="%s"\nhost=%s\n' "$DB_USER" "$DB_PASS" "${DB_HOST:-127.0.0.1}") \
  --single-transaction --quick --routines --triggers --no-tablespaces "$DB_NAME" | gzip > "$DEST/db_$DATE.sql.gz"
# Um dump vazio ou truncado nao conta como backup.
gzip -dc "$DEST/db_$DATE.sql.gz" | tail -1 | grep -q "Dump completed" || { echo "ERRO: dump incompleto"; rm -f "$DEST/db_$DATE.sql.gz"; exit 1; }
tar czf "$DEST/arquivos_$DATE.tar.gz" -C "$APP" .env storage/app
# So apaga os antigos depois de um backup novo bem-sucedido.
find "$DEST" -type f -mtime +7 -delete
echo "[$(date)] Backup SocialHub: ok (banco $(du -h "$DEST/db_$DATE.sql.gz" | cut -f1), arquivos $(du -h "$DEST/arquivos_$DATE.tar.gz" | cut -f1))."
