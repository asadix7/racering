# Runflare: self-hosted realtime transport

Phase 1 retains the existing Laravel Pusher broadcaster and browser Pusher JS protocol, using Reverb as the server. No notification/channel contracts change. PHP publishes directly to loopback; browsers connect to the existing HTTPS site via WSS. Single replica only: Redis scaling is explicitly off. Do not enable multiple web replicas with loopback publishing until a shared realtime topology is designed.

## Dependency gate

Install Reverb 1.15 or later within major version 1 (Laravel 13 compatible). Both composer.json and composer.lock must be committed together. The temporary dependency resolution workflow generates these files for review; do not merge until the generated files have been committed and normal CI passes. Never run composer update during a production deployment.

## Deployment (staging first)

1. Save current Runflare environment, Supervisor and Nginx configurations securely. Do not copy real secrets into Git. Generate a fresh app ID, public key and secret (for example independently with openssl rand -hex 32); replace the placeholders in deploy/runflare/reverb.env.example in the panel. Keep the old credential set securely for rollback. Use the actual public hostname, without scheme or path, and explicitly list additional permitted browser hostnames separated by commas if needed.
2. Build from the reviewed lockfile. Verify php artisan list includes reverb:start. Keep the existing PHP-FPM, Nginx, scheduler and queue worker definitions. If QUEUE_CONNECTION is asynchronous, verify the existing worker consumes the default queue; chat events are queued. Do not add a duplicate worker.
3. Add deploy/runflare/reverb-supervisor.conf to the existing Supervisor config. Verify loopback port 8080 is free. Start Reverb and verify supervisorctl status (if configured). Add the Nginx snippet inside the existing server block and run nginx -t before reload. Do not proxy /broadcasting/auth to Reverb; Laravel owns it. The signed /apps endpoint is used internally only.
4. Enable WebSocket support for the domain in Runflare (project management > Socket.io), per https://runflare.com/docs/how-to-setup-websocket/. The panel setting alone is not a Socket.IO/Pusher server. Verify it forwards the /app/ path, Upgrade headers and long-lived connections; the docs do not guarantee this specific topology. TLS is terminated upstream. Do not expose port 8080 publicly.
5. Clear stale Laravel configuration and restart relevant long-running workers using the normal deployment procedure. The existing post-start script excludes config caching; do not change that policy here. Restart Reverb after configuration changes.

## Acceptance checks

- Browser Network > WS: /app/<public-key> upgrades to 101 and receives pusher:connection_established.
- Private channel auth through /broadcasting/auth succeeds for its owner and denies another user's ID and unauthenticated callers. A second browser receives chat messages and seen events; presence changes on connection and disconnection.
- A tournament update is received without full-page reload. Verify no requests to hosted Pusher, no 5xx errors and no growing failed-job count.
- An unlisted Origin is rejected. No public access to port 8080 or to the Reverb publishing API. Reconnect after Reverb restart and verify fresh data can be loaded.
- Ordinary database notifications still work; realtime header alerts are a separate phase.

## Rollback

Restore the prior working environment and credentials (including unset PUSHER_API_HOST, PUSHER_API_PORT, PUSHER_API_SCHEME for hosted Pusher), remove only the added Nginx and Supervisor snippets, validate and reload Nginx, restart workers and clear Laravel config. If no hosted service is available use BROADCAST_DRIVER=null temporarily and remove the public client key; realtime is unavailable but database notifications remain. No database migration is introduced here.

References: https://laravel.com/docs/13.x/reverb and the Runflare documentation above.
