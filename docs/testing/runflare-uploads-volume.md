# Runflare uploads volume

Mount the persistent disk on `/var/www/storage/app/public` (the existing
Runflare mount). The imported files live one level below it, in
`/var/www/storage/app/public/uploads`.

Configure the post-start hook to invoke the repository script:

```sh
sh /var/www/scripts/post-start.sh
```

The script verifies the mount, preserves packaged defaults without overwriting
existing uploads, and sets `public/uploads` to the nested uploads directory.
Laravel's `storage:link` configuration uses the same target. The public disk
continues to use `public/uploads` and URLs remain unchanged.

No flat files on the mounted disk are moved or deleted. If an installation has
older flat uploads at the mount root, reconcile them separately before using
this layout; do not overwrite nonempty files with placeholders. A panel hook
that contains the old inline script must be replaced with the invocation above.

After deployment, verify `readlink -f public/uploads` and download a known
nonempty public image. Purge any stale zero-byte cached image URLs from the CDN.
Do not expose private chat attachments or identity documents as public uploads;
their migration and persistent private storage are separate tasks.
