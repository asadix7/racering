#!/bin/sh
set -eu

cd /var/www

# Do not write uploads to the ephemeral container filesystem.
grep -q ' /var/www/storage/app/public ' /proc/self/mountinfo || {
    echo 'Uploads disk is not mounted.' >&2
    exit 1
}

# The mounted volume contains the legacy uploads directory, not just its contents.
uploads_dir=/var/www/storage/app/public/uploads

mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private "$uploads_dir"

# Preserve packaged defaults without overwriting existing uploads.
if [ -d public/uploads ] && [ ! -L public/uploads ]; then
    cp -an public/uploads/. "$uploads_dir/"
    mv public/uploads "$(mktemp -d storage/app/uploads-backup.XXXXXX)/uploads"
elif [ -e public/uploads ] && [ ! -L public/uploads ]; then
    echo 'public/uploads is not a directory or symbolic link.' >&2
    exit 1
fi

ln -sfn "$uploads_dir" public/uploads

chown -R www-data:www-data bootstrap/cache storage/framework storage/logs storage/app/public storage/app/private
chmod -R ug+rwX bootstrap/cache storage/framework storage/logs storage/app/public storage/app/private

# Database-backed config must remain dynamic; duplicate route names block route caching.
su -s /bin/sh www-data -c 'php artisan optimize:clear && php artisan optimize --except=config,routes'

# Build and validate modern frontend assets.
echo 'Building modern frontend assets...'
/bin/sh /var/www/bin/build-modern-ui
