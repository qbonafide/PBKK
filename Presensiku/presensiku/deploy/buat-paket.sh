#!/usr/bin/env bash
# Membuat paket aplikasi untuk di-upload ke server (dijalankan di laptop, dari folder presensiku/).
# Aset di-build di sini supaya server tidak perlu Node.js.
set -euo pipefail
cd "$(dirname "$0")/.."

npm run build
tar -czf ../presensiku.tar.gz \
  --exclude=./vendor --exclude=./node_modules --exclude=./.env --exclude=./tests \
  --exclude=./docs --exclude=./storage/logs/*.log --exclude=./storage/framework/sessions/* \
  --exclude=./storage/framework/views/*.php --exclude=./storage/framework/cache/data/* \
  --exclude=./storage/app/private/lampiran-izin --exclude=./bootstrap/cache/*.php \
  --exclude=./.phpunit.cache --exclude=./public/hot \
  .
echo "Paket: $(cd .. && pwd)/presensiku.tar.gz ($(du -h ../presensiku.tar.gz | cut -f1))"
