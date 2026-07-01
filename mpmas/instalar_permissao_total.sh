#!/bin/bash
# Script opcional para protótipo local. Não usar em produção.
BASE="$(cd "$(dirname "$0")" && pwd)"
echo "Aplicando permissão total em: $BASE"
sudo chmod -R 777 "$BASE"
echo "OK. Acesse: http://localhost/app/mpmas/"
