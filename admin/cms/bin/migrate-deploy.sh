#!/usr/bin/env bash
# Corre as migrations do CMS durante o deploy.
# O `php` do servidor é CGI (não CLI), por isso procura um binário PHP CLI
# (php-cli ou um binário versionado) e só corre o migrate.php com ele.
# Se nenhum binário CLI existir, falha em voz alta em vez de fingir que correu.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"

for bin in php-cli php8.4 php8.3 php8.2 php8.1 php8.0 php7.4 php; do
  if command -v "$bin" >/dev/null 2>&1; then
    if "$bin" -r 'exit(PHP_SAPI === "cli" ? 0 : 1);' >/dev/null 2>&1; then
      echo "Migrations com $bin (CLI)."
      "$bin" "$ROOT/admin/cms/bin/migrate.php"
      exit 0
    fi
  fi
done

echo "ERRO: nenhum binário PHP CLI encontrado no servidor (php-cli, php8.4, php8.3, php8.2, php8.1, php8.0, php7.4, php)." >&2
exit 1
