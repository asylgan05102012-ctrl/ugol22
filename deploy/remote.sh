#!/bin/bash
# Выполняется на хостинге. Распаковывает сайт в папку домена, данные админки не трогает.
set -eu
ARCHIVE="$1"; WANT="${2:-}"; ROOT="${3:-$HOME}"; DOMAIN="${4:-ugolsnab22}"
fail() { echo "::error::$1"; rm -f "$ARCHIVE"; exit 1; }
if [ -n "$WANT" ]; then
  case "$WANT" in *..*) fail "В DEPLOY_PATH не должно быть «..»";; /*) SITE="${WANT%/}";; *) SITE="$ROOT/${WANT%/}";; esac
  SITE="${SITE%/public_html}"
else
  FOUND=()
  for d in "$ROOT"/*"$DOMAIN"*/; do [ -d "${d}public_html" ] && FOUND+=("${d%/}"); done
  [ "${#FOUND[@]}" -eq 0 ] && fail "На хостинге нет папки сайта $DOMAIN с public_html внутри. Создайте сайт в панели Timeweb и привяжите к нему домен."
  [ "${#FOUND[@]}" -gt 1 ] && fail "Папок с именем $DOMAIN несколько. Укажите нужную в переменной DEPLOY_PATH."
  SITE="${FOUND[0]}"
fi
[ -d "$SITE/public_html" ] || fail "В указанной папке нет public_html."
WEB="$(cd "$SITE/public_html" && pwd -P)"
# защита от записи поверх чужого сайта
for x in bitrix local wp-admin administrator; do [ -e "$WEB/$x" ] && fail "В папке уже стоит другой сайт (найдена папка $x). Ничего не изменено."; done
[ -L "$SITE/public_html" ] && fail "public_html — это ссылка на другую папку. Ничего не изменено."
# первая установка: всё, что лежало раньше, сохраняем
if [ ! -f "$SITE/app/core.php" ] && [ -n "$(ls -A "$WEB")" ]; then
  B="$SITE/backup-$(date +%Y%m%d-%H%M%S)"; mkdir "$B"
  find "$WEB" -mindepth 1 -maxdepth 1 ! -name .well-known ! -name cgi-bin -exec mv -t "$B" {} +
  echo "Прежние файлы сохранены в $(basename "$B")"
fi
tar -xzf "$ARCHIVE" -C "$SITE" --no-same-owner
rm -f "$ARCHIVE"
chmod 755 "$WEB" "$WEB/uploads" "$SITE/app"
echo "Сайт обновлён"
