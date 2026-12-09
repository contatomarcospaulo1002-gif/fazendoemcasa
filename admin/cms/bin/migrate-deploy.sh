#!/usr/bin/env bash
# Corre as migrations do CMS durante o deploy.
# O `php` do servidor é CGI (não CLI), por isso procura um binário PHP CLI
# (php-cli ou um binário versionado) e só corre o migrate.php com ele.
# Se nenhum binário CLI existir, avisa e sai com 0: o deploy publica o
# código na mesma e a migração fica para o painel (Admin → Migrations),
# em /admin/cms-migrations.php. Sem isto, todos os deploys falhavam por
# falta de CLI mesmo sem nada pendente.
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

echo "AVISO: sem PHP CLI no servidor — migração NÃO aplicada; aplica-a no painel Admin → Migrations (/admin/cms-migrations.php)." >&2
exit 0
