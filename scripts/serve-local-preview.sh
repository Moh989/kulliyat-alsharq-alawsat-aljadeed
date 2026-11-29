#!/bin/sh
set -eu
meuc_preview_root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
meuc_preview_address=${1:-127.0.0.1:8000}
cd "$meuc_preview_root/public"
exec php -d error_reporting=22527 -d display_errors=0 -d upload_max_filesize=32M -d post_max_size=48M -S "$meuc_preview_address" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
