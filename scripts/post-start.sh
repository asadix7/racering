#!/bin/sh
set -eu

cd /var/www

# Do not write uploads to the ephemeral container filesystem.
grep -q ' /var/www/storage/app/public ' /proc/self/mountinfo || {
    echo 'Uploads disk is not mounted.' >&2
    exit 1
}

mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private

# Preserve packaged defaults without overwriting existing uploads.
if [ -d public/uploads ] && [ ! -L public/uploads ]; then
    cp -an public/uploads/. storage/app/public/
    mv public/uploads "$(mktemp -d storage/app/uploads-backup.XXXXXX)/uploads"
fi

ln -sfn /var/www/storage/app/public public/uploads

chown -R www-data:www-data bootstrap/cache storage/framework storage/logs storage/app/public storage/app/private
chmod -R ug+rwX bootstrap/cache storage/framework storage/logs storage/app/public storage/app/private

# Database-backed config must remain dynamic; duplicate route names block route caching.
su -s /bin/sh www-data -c 'php artisan optimize:clear && php artisan optimize --except=config,routes'
