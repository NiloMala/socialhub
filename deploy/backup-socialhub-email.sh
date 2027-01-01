#!/bin/bash
# Envia o backup do dia, CRIPTOGRAFADO (GPG, AES-256), para o e-mail do responsavel.
# Roda como root pelo cron, depois do backup-socialhub.sh. Instalado em /opt/backups/.
#   /opt/backups/email.destino  -> endereco que recebe (fora do Git)
#   /opt/backups/email.senha    -> senha da criptografia, permissao 600 (fora do Git)
set -euo pipefail
DIR=/opt/backups
DEST=$DIR/socialhub
FROM=contato@socialhub.teatende.online
LIMIT=$((($(postconf -h message_size_limit) - 65536) * 70 / 100)) # base64 e cabecalhos aumentam o anexo
TO=$(tr -d ' \r\n' < "$DIR/email.destino")
PASS=$DIR/email.senha
umask 077
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

DB=$(ls -t "$DEST"/db_*.sql.gz | head -1)
FILES=$(ls -t "$DEST"/arquivos_*.tar.gz | head -1)
# Backup velho nao pode passar por novo.
[ -n "$(find "$DB" -mmin -1500)" ] || { echo "ERRO: ultimo backup tem mais de um dia"; exit 1; }

seal() { tar cf - -C "$DEST" "$@" | gpg --batch --quiet --symmetric --cipher-algo AES256 --pinentry-mode loopback --passphrase-file "$PASS" -o "$OUT"; }

OUT=$TMP/socialhub_$(date +%Y-%m-%d).tar.gpg
NOTE="Banco de dados, configuracao e arquivos enviados."
seal "$(basename "$DB")" "$(basename "$FILES")"
if [ "$(stat -c %s "$OUT")" -gt "$LIMIT" ]; then
  # Arquivos grandes demais para e-mail: vai o banco e a configuracao; a midia fica so no servidor.
  rm "$OUT"
  tar czf "$TMP/env.tar.gz" -C /home/socialhub.teatende.online/laravel .env
  cp "$DB" "$TMP/"
  tar cf - -C "$TMP" "$(basename "$DB")" env.tar.gz | gpg --batch --quiet --symmetric --cipher-algo AES256 --pinentry-mode loopback --passphrase-file "$PASS" -o "$OUT"
  NOTE="ATENCAO: os arquivos enviados passaram do limite do e-mail. Vao so o banco e a configuracao."
fi

# Confere que o anexo abre antes de enviar.
gpg --batch --quiet --decrypt --pinentry-mode loopback --passphrase-file "$PASS" "$OUT" | tar tf - >/dev/null

B="sh-$(date +%s)"
{
  printf 'From: SocialHub <%s>\nTo: %s\nSubject: Backup SocialHub %s\nMIME-Version: 1.0\n' "$FROM" "$TO" "$(date +%d/%m/%Y)"
  printf 'Content-Type: multipart/mixed; boundary="%s"\n\n--%s\nContent-Type: text/plain; charset=us-ascii\n\n' "$B" "$B"
  printf '%s\nO anexo esta criptografado. Para abrir: gpg -d ARQUIVO.tar.gpg > backup.tar (pede a senha do backup).\n\n' "$NOTE"
  printf -- '--%s\nContent-Type: application/octet-stream\nContent-Transfer-Encoding: base64\nContent-Disposition: attachment; filename="%s"\n\n' "$B" "$(basename "$OUT")"
  base64 "$OUT"
  printf -- '--%s--\n' "$B"
} | /usr/sbin/sendmail -t -f "$FROM"
echo "[$(date)] Backup por e-mail: enviado ($(du -h "$OUT" | cut -f1)). $NOTE"
